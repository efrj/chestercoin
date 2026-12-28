<?php

require_once __DIR__ . '/../core/Crypto.php';

class Transaction
{
    public string $id;
    public string $type; // 'transfer' | 'coinbase'
    public string $from;
    public string $to;
    public float $amount;
    public float $fee;
    public int $nonce;
    public int $timestamp;
    public ?string $publicKey;
    public ?string $signature;

    public function __construct(
        string $type,
        string $from,
        string $to,
        float $amount,
        float $fee,
        int $nonce,
        int $timestamp,
        ?string $publicKey = null,
        ?string $signature = null,
        ?string $id = null
    ) {
        $this->type      = $type;
        $this->from      = $from;
        $this->to        = $to;
        $this->amount    = round($amount, 8);
        $this->fee       = round($fee, 8);
        $this->nonce     = $nonce;
        $this->timestamp = $timestamp;
        $this->publicKey = $publicKey;
        $this->signature = $signature;
        $this->id        = $id ?? $this->calculateId();
    }

    /**
     * Create and cryptographically sign a transfer transaction with Ed25519.
     */
    public static function createTransfer(
        string $privateKeyHex,
        string $toAddress,
        float $amount,
        float $fee,
        int $nonce,
        ?int $timestamp = null
    ): self {
        $keys = Crypto::deriveFromPrivateKey($privateKeyHex);
        $tx   = new self(
            'transfer',
            $keys['address'],
            trim($toAddress),
            round($amount, 8),
            round($fee, 8),
            $nonce,
            $timestamp ?? time(),
            $keys['publicKey'],
            null
        );

        $tx->signature = Crypto::sign($tx->getSigningPayload(), $privateKeyHex);
        $tx->id        = $tx->calculateId();

        return $tx;
    }

    /**
     * Create a coinbase (mining reward) transaction for a given block height.
     */
    public static function createCoinbase(
        string $minerAddress,
        float $rewardAmount,
        int $blockHeight,
        ?int $timestamp = null
    ): self {
        return new self(
            'coinbase',
            'COINBASE',
            trim($minerAddress),
            round($rewardAmount, 8),
            0.0,
            $blockHeight,
            $timestamp ?? time(),
            null,
            null
        );
    }

    /**
     * Canonical deterministic payload string that is hashed and signed.
     */
    public function getSigningPayload(): string
    {
        return implode('|', [
            $this->type,
            $this->from,
            $this->to,
            (string) Crypto::toAtomic($this->amount),
            (string) Crypto::toAtomic($this->fee),
            (string) $this->nonce,
            (string) $this->timestamp,
        ]);
    }

    /**
     * Compute the deterministic transaction ID (double SHA-256).
     */
    public function calculateId(): string
    {
        return Crypto::doubleSha256($this->getSigningPayload());
    }

    /**
     * Verify transaction structure, hash integrity, address checksums, and Ed25519 signature.
     *
     * @return array{valid: bool, error: ?string}
     */
    public function verify(): array
    {
        if (! hash_equals($this->calculateId(), $this->id)) {
            return ['valid' => false, 'error' => 'ID da transação não corresponde ao hash do conteúdo.'];
        }

        if (Crypto::toAtomic($this->amount) <= 0) {
            return ['valid' => false, 'error' => 'O valor da transação deve ser maior que zero.'];
        }

        if (! Crypto::isValidAddress($this->to)) {
            return ['valid' => false, 'error' => 'Endereço de destino CHC inválido.'];
        }

        if ($this->type === 'coinbase') {
            if ($this->from !== 'COINBASE') {
                return ['valid' => false, 'error' => 'Transação coinbase deve ter origem COINBASE.'];
            }
            if (Crypto::toAtomic($this->fee) !== 0) {
                return ['valid' => false, 'error' => 'Transação coinbase não pode possuir taxa.'];
            }
            if ($this->publicKey !== null || $this->signature !== null) {
                return ['valid' => false, 'error' => 'Transação coinbase não deve conter assinatura de usuário.'];
            }
            return ['valid' => true, 'error' => null];
        }

        if ($this->type !== 'transfer') {
            return ['valid' => false, 'error' => 'Tipo de transação desconhecido.'];
        }

        if (! Crypto::isValidAddress($this->from)) {
            return ['valid' => false, 'error' => 'Endereço de origem CHC inválido.'];
        }

        if ($this->from === $this->to) {
            return ['valid' => false, 'error' => 'Não é possível transferir para o mesmo endereço.'];
        }

        if (Crypto::toAtomic($this->fee) < Crypto::toAtomic(CHC_MIN_TX_FEE)) {
            return ['valid' => false, 'error' => 'Taxa mínima de transação é ' . CHC_MIN_TX_FEE . ' CHC.'];
        }

        if ($this->nonce < 0) {
            return ['valid' => false, 'error' => 'Nonce da transação inválido.'];
        }

        if (! $this->publicKey || ! $this->signature) {
            return ['valid' => false, 'error' => 'Transação sem chave pública ou assinatura digital.'];
        }

        if (! Crypto::isValidPublicKey($this->publicKey)) {
            return ['valid' => false, 'error' => 'Formato da chave pública Ed25519 inválido.'];
        }

        if (Crypto::addressFromPublicKey($this->publicKey) !== $this->from) {
            return ['valid' => false, 'error' => 'Chave pública não corresponde ao endereço de origem.'];
        }

        if (! Crypto::verify($this->getSigningPayload(), $this->signature, $this->publicKey)) {
            return ['valid' => false, 'error' => 'Assinatura digital Ed25519 inválida.'];
        }

        return ['valid' => true, 'error' => null];
    }

    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'type'      => $this->type,
            'from'      => $this->from,
            'to'        => $this->to,
            'amount'    => $this->amount,
            'fee'       => $this->fee,
            'nonce'     => $this->nonce,
            'timestamp' => $this->timestamp,
            'publicKey' => $this->publicKey,
            'signature' => $this->signature,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['type'] ?? 'transfer'),
            (string) ($data['from'] ?? ''),
            (string) ($data['to'] ?? ''),
            (float) ($data['amount'] ?? 0),
            (float) ($data['fee'] ?? 0),
            (int) ($data['nonce'] ?? 0),
            (int) ($data['timestamp'] ?? 0),
            isset($data['publicKey']) ? (string) $data['publicKey'] : null,
            isset($data['signature']) ? (string) $data['signature'] : null,
            isset($data['id']) ? (string) $data['id'] : null
        );
    }

    // ---- Explorer & Analytics Helpers ----

    public static function filterTransactions(array $transactions, ?string $hashFilter = null, ?string $dateFilter = null): array
    {
        if ($hashFilter) {
            $needle       = strtolower(trim($hashFilter));
            $transactions = array_filter($transactions, function ($tx) use ($needle) {
                return str_contains(strtolower((string) ($tx['from'] ?? '')), $needle)
                    || str_contains(strtolower((string) ($tx['to'] ?? '')), $needle)
                    || str_contains(strtolower((string) ($tx['id'] ?? '')), $needle);
            });
        }
        if ($dateFilter) {
            $transactions = array_filter($transactions, function ($tx) use ($dateFilter) {
                $txDate = date('Y-m-d', (int) ($tx['timestamp'] ?? 0));
                return $txDate === $dateFilter;
            });
        }
        return array_values($transactions);
    }

    public static function paginateArray(array $array, int $page, int $perPage): array
    {
        $total      = count($array);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;
        $data       = array_slice($array, $offset, $perPage);

        return [
            'data'       => $data,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public static function getDailyCoinFlow(array $transactions): array
    {
        $dailyFlow = [];
        foreach ($transactions as $tx) {
            $date = date('Y-m-d', (int) ($tx['timestamp'] ?? 0));
            if (! isset($dailyFlow[$date])) {
                $dailyFlow[$date] = 0.0;
            }
            $dailyFlow[$date] = round($dailyFlow[$date] + (float) ($tx['amount'] ?? 0), 8);
        }
        ksort($dailyFlow);
        return $dailyFlow;
    }
}
