<?php

require_once __DIR__ . '/../models/Blockchain.php';
require_once __DIR__ . '/../models/Transaction.php';

class P2PNode
{
    private Blockchain $blockchain;
    private string $peersFile;

    public function __construct(Blockchain $blockchain)
    {
        $this->blockchain = $blockchain;
        $this->peersFile  = $blockchain->getDataDir() . '/peers.json';
        $this->bootstrapEnvPeers();
    }

    private function bootstrapEnvPeers(): void
    {
        $envPeers = getenv('CHC_PEERS');
        if (! $envPeers) {
            return;
        }
        foreach (explode(',', $envPeers) as $rawUrl) {
            $url = trim($rawUrl);
            if ($url !== '') {
                $this->addPeer($url);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    public function getPeers(): array
    {
        if (! file_exists($this->peersFile)) {
            return [];
        }
        $decoded = json_decode(file_get_contents($this->peersFile) ?: '[]', true);
        if (! is_array($decoded)) {
            return [];
        }
        return array_values(array_unique(array_filter($decoded, 'is_string')));
    }

    /**
     * @return array{ok: bool, error: ?string, peers: array<int, string>}
     */
    public function addPeer(string $peerUrl): array
    {
        $peerUrl = rtrim(trim($peerUrl), '/');
        if (! preg_match('#^https?://[a-zA-Z0-9.\-:]+(/.*)?$#', $peerUrl)) {
            return ['ok' => false, 'error' => 'URL de peer inválida. Use http://host:porta', 'peers' => $this->getPeers()];
        }

        $peers = $this->getPeers();
        if (! in_array($peerUrl, $peers, true)) {
            $peers[] = $peerUrl;
            file_put_contents($this->peersFile, json_encode($peers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }

        return ['ok' => true, 'error' => null, 'peers' => $peers];
    }

    public function removePeer(string $peerUrl): array
    {
        $peerUrl = rtrim(trim($peerUrl), '/');
        $peers   = array_values(array_filter($this->getPeers(), static fn (string $p): bool => $p !== $peerUrl));
        file_put_contents($this->peersFile, json_encode($peers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return $peers;
    }

    /**
     * Broadcast a newly mined block to all connected peers.
     *
     * @return array<string, array{ok: bool, httpCode: int, error: ?string}>
     */
    public function broadcastBlock(array $block): array
    {
        $results = [];
        foreach ($this->getPeers() as $peer) {
            $results[$peer] = $this->httpPostJson($peer . '/api/blocks?propagate=0', ['block' => $block]);
        }
        return $results;
    }

    /**
     * Broadcast a signed transaction to all connected peers.
     *
     * @return array<string, array{ok: bool, httpCode: int, error: ?string}>
     */
    public function broadcastTransaction(array $transaction): array
    {
        $results = [];
        foreach ($this->getPeers() as $peer) {
            $results[$peer] = $this->httpPostJson($peer . '/api/transactions?propagate=0', ['transaction' => $transaction]);
        }
        return $results;
    }

    /**
     * Nakamoto Consensus: fetch chains and mempools from all peers, adopting the longest valid chain.
     *
     * @return array{
     *   peersChecked: int,
     *   chainReplaced: bool,
     *   newHeight: int,
     *   mempoolAdded: int,
     *   peerResults: array<string, string>
     * }
     */
    public function syncWithPeers(): array
    {
        $peers         = $this->getPeers();
        $chainReplaced = false;
        $mempoolAdded  = 0;
        $peerResults   = [];

        foreach ($peers as $peer) {
            $resp = $this->httpGetJson($peer . '/api/blocks');
            if (! $resp['ok'] || ! is_array($resp['data']['chain'] ?? null)) {
                $peerResults[$peer] = 'Falha ao consultar blocos: ' . ($resp['error'] ?? 'resposta inválida');
                continue;
            }

            $replace = $this->blockchain->replaceChain($resp['data']['chain']);
            if ($replace['replaced']) {
                $chainReplaced      = true;
                $peerResults[$peer] = 'Cadeia sincronizada (nova altura #' . $this->blockchain->getHeight() . ')';
            } elseif ($replace['error']) {
                $peerResults[$peer] = 'Cadeia rejeitada: ' . $replace['error'];
            } else {
                $peerResults[$peer] = 'Já atualizado (altura #' . $this->blockchain->getHeight() . ')';
            }

            // Also sync pending mempool transactions
            $mpResp = $this->httpGetJson($peer . '/api/mempool');
            if ($mpResp['ok'] && is_array($mpResp['data']['mempool'] ?? null)) {
                foreach ($mpResp['data']['mempool'] as $txData) {
                    if (! is_array($txData)) {
                        continue;
                    }
                    $res = $this->blockchain->addTransaction(Transaction::fromArray($txData));
                    if ($res['ok']) {
                        $mempoolAdded++;
                    }
                }
            }
        }

        return [
            'peersChecked'  => count($peers),
            'chainReplaced' => $chainReplaced,
            'newHeight'     => $this->blockchain->getHeight(),
            'mempoolAdded'  => $mempoolAdded,
            'peerResults'   => $peerResults,
        ];
    }

    /**
     * @return array{ok: bool, httpCode: int, data: ?array, error: ?string}
     */
    private function httpGetJson(string $url): array
    {
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'httpCode' => 0, 'data' => null, 'error' => 'Extensão cURL não disponível.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);

        $raw      = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $curlErr !== '') {
            return ['ok' => false, 'httpCode' => $httpCode, 'data' => null, 'error' => $curlErr ?: 'Erro de rede'];
        }

        $decoded = json_decode($raw, true);
        return [
            'ok'       => $httpCode >= 200 && $httpCode < 300 && is_array($decoded),
            'httpCode' => $httpCode,
            'data'     => is_array($decoded) ? $decoded : null,
            'error'    => $httpCode >= 400 ? "HTTP {$httpCode}" : null,
        ];
    }

    /**
     * @return array{ok: bool, httpCode: int, error: ?string}
     */
    private function httpPostJson(string $url, array $payload): array
    {
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'httpCode' => 0, 'error' => 'Extensão cURL não disponível.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        $raw      = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $curlErr !== '') {
            return ['ok' => false, 'httpCode' => $httpCode, 'error' => $curlErr ?: 'Erro de rede'];
        }

        return [
            'ok'       => $httpCode >= 200 && $httpCode < 300,
            'httpCode' => $httpCode,
            'error'    => $httpCode >= 400 ? "HTTP {$httpCode}" : null,
        ];
    }
}
