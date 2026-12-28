<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../core/Crypto.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/Transaction.php';
require_once __DIR__ . '/Block.php';

class Blockchain
{
    private string $dataDir;
    private Database $db;

    public function __construct(?string $dataDir = null)
    {
        $this->dataDir = rtrim($dataDir ?? DATA_PATH, '/');
        $this->db      = new Database($this->dataDir);
        $this->ensureInitialized();
    }

    public function getDataDir(): string
    {
        return $this->dataDir;
    }

    public function getDatabase(): Database
    {
        return $this->db;
    }

    private function ensureInitialized(): void
    {
        $pdo   = $this->db->pdo();
        $count = (int) $pdo->query('SELECT COUNT(*) FROM blocks')->fetchColumn();
        if ($count > 0) {
            return;
        }

        // Auto-migrate legacy blockchain.json if present and valid
        $legacyChainFile = $this->dataDir . '/blockchain.json';
        if (file_exists($legacyChainFile)) {
            $legacyChain = json_decode(file_get_contents($legacyChainFile) ?: '[]', true);
            if (is_array($legacyChain) && ! empty($legacyChain) && self::validateChain($legacyChain)['valid']) {
                $this->persistFullChain($legacyChain);
                $this->migrateLegacyMempool();
                return;
            }
        }

        $genesis = Block::createGenesis()->toArray();
        $this->persistFullChain([$genesis]);
    }

    private function migrateLegacyMempool(): void
    {
        $legacyMempoolFile = $this->dataDir . '/mempool.json';
        if (! file_exists($legacyMempoolFile)) {
            return;
        }
        $legacyMempool = json_decode(file_get_contents($legacyMempoolFile) ?: '[]', true);
        if (! is_array($legacyMempool)) {
            return;
        }
        foreach ($legacyMempool as $txData) {
            if (is_array($txData)) {
                $this->addTransaction(Transaction::fromArray($txData));
            }
        }
    }

    private function rowToTransactionArray(array $row): array
    {
        return [
            'id'        => (string) $row['id'],
            'type'      => (string) $row['type'],
            'from'      => (string) $row['sender'],
            'to'        => (string) $row['recipient'],
            'amount'    => Crypto::fromAtomic((int) $row['amount_atomic']),
            'fee'       => Crypto::fromAtomic((int) $row['fee_atomic']),
            'nonce'     => (int) $row['nonce'],
            'timestamp' => (int) $row['timestamp'],
            'publicKey' => $row['public_key'] !== null ? (string) $row['public_key'] : null,
            'signature' => $row['signature'] !== null ? (string) $row['signature'] : null,
        ];
    }

    private function insertBlockInOpenTx(PDO $pdo, array $block): void
    {
        $stmtBlock = $pdo->prepare(
            'INSERT INTO blocks (idx, timestamp, merkle_root, previous_hash, difficulty, nonce, hash)
             VALUES (:idx, :timestamp, :merkle_root, :previous_hash, :difficulty, :nonce, :hash)'
        );
        $stmtBlock->execute([
            ':idx'           => (int) $block['index'],
            ':timestamp'     => (int) $block['timestamp'],
            ':merkle_root'   => (string) $block['merkleRoot'],
            ':previous_hash' => (string) $block['previousHash'],
            ':difficulty'    => (int) $block['difficulty'],
            ':nonce'         => (int) $block['nonce'],
            ':hash'          => (string) $block['hash'],
        ]);

        $stmtTx = $pdo->prepare(
            'INSERT INTO transactions (id, block_idx, tx_order, type, sender, recipient, amount_atomic, fee_atomic, nonce, timestamp, public_key, signature)
             VALUES (:id, :block_idx, :tx_order, :type, :sender, :recipient, :amount_atomic, :fee_atomic, :nonce, :timestamp, :public_key, :signature)'
        );

        foreach ($block['transactions'] ?? [] as $order => $tx) {
            $stmtTx->execute([
                ':id'            => (string) $tx['id'],
                ':block_idx'     => (int) $block['index'],
                ':tx_order'      => (int) $order,
                ':type'          => (string) $tx['type'],
                ':sender'        => (string) $tx['from'],
                ':recipient'     => (string) $tx['to'],
                ':amount_atomic' => Crypto::toAtomic((float) $tx['amount']),
                ':fee_atomic'    => Crypto::toAtomic((float) ($tx['fee'] ?? 0)),
                ':nonce'         => (int) $tx['nonce'],
                ':timestamp'     => (int) $tx['timestamp'],
                ':public_key'    => $tx['publicKey'] ?? null,
                ':signature'     => $tx['signature'] ?? null,
            ]);
        }
    }

    private function persistFullChain(array $chain): void
    {
        $pdo = $this->db->pdo();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $pdo->exec('DELETE FROM transactions');
            $pdo->exec('DELETE FROM blocks');
            foreach ($chain as $block) {
                $this->insertBlockInOpenTx($pdo, $block);
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getChain(): array
    {
        $pdo    = $this->db->pdo();
        $blocks = $pdo->query('SELECT * FROM blocks ORDER BY idx ASC')->fetchAll();
        if (empty($blocks)) {
            $genesis = Block::createGenesis()->toArray();
            $this->persistFullChain([$genesis]);
            return [$genesis];
        }

        $txRows     = $pdo->query('SELECT * FROM transactions ORDER BY block_idx ASC, tx_order ASC')->fetchAll();
        $txsByBlock = [];
        foreach ($txRows as $row) {
            $txsByBlock[(int) $row['block_idx']][] = $this->rowToTransactionArray($row);
        }

        $chain = [];
        foreach ($blocks as $b) {
            $idx     = (int) $b['idx'];
            $chain[] = [
                'index'        => $idx,
                'timestamp'    => (int) $b['timestamp'],
                'transactions' => $txsByBlock[$idx] ?? [],
                'merkleRoot'   => (string) $b['merkle_root'],
                'previousHash' => (string) $b['previous_hash'],
                'difficulty'   => (int) $b['difficulty'],
                'nonce'        => (int) $b['nonce'],
                'hash'         => (string) $b['hash'],
            ];
        }

        return $chain;
    }

    public function getLatestBlock(): array
    {
        $pdo = $this->db->pdo();
        $b   = $pdo->query('SELECT * FROM blocks ORDER BY idx DESC LIMIT 1')->fetch();
        if (! $b) {
            $chain = $this->getChain();
            return $chain[count($chain) - 1];
        }

        $stmt = $pdo->prepare('SELECT * FROM transactions WHERE block_idx = :idx ORDER BY tx_order ASC');
        $stmt->execute([':idx' => (int) $b['idx']]);
        $txs = array_map([$this, 'rowToTransactionArray'], $stmt->fetchAll());

        return [
            'index'        => (int) $b['idx'],
            'timestamp'    => (int) $b['timestamp'],
            'transactions' => $txs,
            'merkleRoot'   => (string) $b['merkle_root'],
            'previousHash' => (string) $b['previous_hash'],
            'difficulty'   => (int) $b['difficulty'],
            'nonce'        => (int) $b['nonce'],
            'hash'         => (string) $b['hash'],
        ];
    }

    public function getHeight(): int
    {
        $maxIdx = $this->db->pdo()->query('SELECT MAX(idx) FROM blocks')->fetchColumn();
        return $maxIdx === false || $maxIdx === null ? 0 : (int) $maxIdx;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMempool(): array
    {
        $rows = $this->db->pdo()->query('SELECT * FROM mempool ORDER BY fee_atomic DESC, nonce ASC')->fetchAll();
        return array_map([$this, 'rowToTransactionArray'], $rows);
    }

    /**
     * Bitcoin-style halving block reward, capped by CHC_MAX_SUPPLY.
     */
    public static function calculateBlockRewardForHeight(int $height, int $alreadyMintedAtomic = 0): float
    {
        if ($height <= 0) {
            return 0.0;
        }

        $halvings = intdiv($height - 1, max(1, CHC_HALVING_INTERVAL));
        if ($halvings >= 33) {
            return 0.0;
        }

        $initialAtomic   = Crypto::toAtomic(CHC_INITIAL_REWARD);
        $rewardAtomic    = $initialAtomic >> $halvings;
        $maxSupplyAtomic = Crypto::toAtomic(CHC_MAX_SUPPLY);
        $remainingAtomic = max(0, $maxSupplyAtomic - $alreadyMintedAtomic);
        $finalAtomic     = min($rewardAtomic, $remainingAtomic);

        return Crypto::fromAtomic($finalAtomic);
    }

    public function getCurrentBlockReward(): float
    {
        $chain      = $this->getChain();
        $state      = $this->computeState($chain);
        $nextHeight = count($chain);
        return self::calculateBlockRewardForHeight($nextHeight, $state['circulatingSupplyAtomic']);
    }

    public function getBlocksUntilHalving(): int
    {
        $nextHeight = $this->getHeight() + 1;
        $interval   = max(1, CHC_HALVING_INTERVAL);
        $remainder  = ($nextHeight - 1) % $interval;
        return $interval - $remainder;
    }

    /**
     * Dynamic PoW difficulty adjustment every CHC_DIFFICULTY_ADJUSTMENT_INTERVAL blocks.
     */
    public static function calculateNextDifficulty(array $chain): int
    {
        $count = count($chain);
        if ($count <= 1) {
            return CHC_INITIAL_DIFFICULTY;
        }

        $latest            = $chain[$count - 1];
        $currentDifficulty = (int) ($latest['difficulty'] ?? CHC_INITIAL_DIFFICULTY);

        if ($count % CHC_DIFFICULTY_ADJUSTMENT_INTERVAL !== 0) {
            return max(CHC_MIN_DIFFICULTY, min(CHC_MAX_DIFFICULTY, $currentDifficulty));
        }

        $prevAdjustBlock = $chain[$count - CHC_DIFFICULTY_ADJUSTMENT_INTERVAL];
        $actualTime      = max(1, (int) $latest['timestamp'] - (int) $prevAdjustBlock['timestamp']);
        $expectedTime    = CHC_DIFFICULTY_ADJUSTMENT_INTERVAL * CHC_TARGET_BLOCK_TIME;

        if ($actualTime < $expectedTime / 2) {
            return min(CHC_MAX_DIFFICULTY, $currentDifficulty + 1);
        }
        if ($actualTime > $expectedTime * 2) {
            return max(CHC_MIN_DIFFICULTY, $currentDifficulty - 1);
        }

        return max(CHC_MIN_DIFFICULTY, min(CHC_MAX_DIFFICULTY, $currentDifficulty));
    }

    public function getNextDifficulty(): int
    {
        return self::calculateNextDifficulty($this->getChain());
    }

    /**
     * Derive complete ledger state (balances, nonces, supply, tx index) purely by replaying the blockchain.
     *
     * @return array{
     *   balancesAtomic: array<string, int>,
     *   nonces: array<string, int>,
     *   circulatingSupplyAtomic: int,
     *   txIds: array<string, bool>,
     *   totalTransactions: int
     * }
     */
    public function computeState(?array $chain = null): array
    {
        $chain = $chain ?? $this->getChain();

        $balancesAtomic          = [];
        $nonces                  = [];
        $circulatingSupplyAtomic = 0;
        $txIds                   = [];
        $totalTransactions       = 0;

        foreach ($chain as $block) {
            foreach ($block['transactions'] ?? [] as $tx) {
                $totalTransactions++;
                $txIds[(string) $tx['id']] = true;

                $amountAtomic = Crypto::toAtomic((float) $tx['amount']);
                $feeAtomic    = Crypto::toAtomic((float) ($tx['fee'] ?? 0));
                $to           = (string) $tx['to'];
                $from         = (string) $tx['from'];

                if (($tx['type'] ?? '') === 'coinbase') {
                    $balancesAtomic[$to]      = ($balancesAtomic[$to] ?? 0) + $amountAtomic;
                    $circulatingSupplyAtomic += $amountAtomic;
                } else {
                    $balancesAtomic[$from]    = ($balancesAtomic[$from] ?? 0) - ($amountAtomic + $feeAtomic);
                    $balancesAtomic[$to]      = ($balancesAtomic[$to] ?? 0) + $amountAtomic;
                    $nonces[$from]            = ($nonces[$from] ?? 0) + 1;
                    $circulatingSupplyAtomic -= $feeAtomic;
                }
            }
        }

        return [
            'balancesAtomic'          => $balancesAtomic,
            'nonces'                  => $nonces,
            'circulatingSupplyAtomic' => max(0, $circulatingSupplyAtomic),
            'txIds'                   => $txIds,
            'totalTransactions'       => $totalTransactions,
        ];
    }

    public function getCirculatingSupply(): float
    {
        $state = $this->computeState();
        return Crypto::fromAtomic($state['circulatingSupplyAtomic']);
    }

    public function getBalance(string $address): float
    {
        $state = $this->computeState();
        return Crypto::fromAtomic($state['balancesAtomic'][$address] ?? 0);
    }

    public function getPendingBalance(string $address): float
    {
        $state   = $this->computeState();
        $balance = $state['balancesAtomic'][$address] ?? 0;

        foreach ($this->getMempool() as $tx) {
            $amountAtomic = Crypto::toAtomic((float) $tx['amount']);
            $feeAtomic    = Crypto::toAtomic((float) ($tx['fee'] ?? 0));
            if ($tx['from'] === $address) {
                $balance -= ($amountAtomic + $feeAtomic);
            }
            if ($tx['to'] === $address) {
                $balance += $amountAtomic;
            }
        }

        return Crypto::fromAtomic($balance);
    }

    public function getSpendableBalance(string $address): float
    {
        $state   = $this->computeState();
        $balance = $state['balancesAtomic'][$address] ?? 0;

        foreach ($this->getMempool() as $tx) {
            if ($tx['from'] === $address) {
                $balance -= (Crypto::toAtomic((float) $tx['amount']) + Crypto::toAtomic((float) ($tx['fee'] ?? 0)));
            }
        }

        return Crypto::fromAtomic(max(0, $balance));
    }

    public function getNonce(string $address): int
    {
        $state = $this->computeState();
        return $state['nonces'][$address] ?? 0;
    }

    public function getPendingNonce(string $address): int
    {
        $nonce = $this->getNonce($address);
        foreach ($this->getMempool() as $tx) {
            if ($tx['from'] === $address) {
                $nonce++;
            }
        }
        return $nonce;
    }

    /**
     * @return array<string, float>
     */
    public function getAllBalances(): array
    {
        $state    = $this->computeState();
        $balances = [];
        foreach ($state['balancesAtomic'] as $address => $atomic) {
            if ($atomic > 0) {
                $balances[$address] = Crypto::fromAtomic($atomic);
            }
        }
        arsort($balances);
        return $balances;
    }

    public function getAllConfirmedTransactions(): array
    {
        $sql = 'SELECT t.*, b.hash AS block_hash
                FROM transactions t
                INNER JOIN blocks b ON b.idx = t.block_idx
                ORDER BY t.block_idx DESC, t.timestamp DESC, t.tx_order DESC';
        $rows = $this->db->pdo()->query($sql)->fetchAll();

        $all = [];
        foreach ($rows as $row) {
            $tx                = $this->rowToTransactionArray($row);
            $tx['blockHeight'] = (int) $row['block_idx'];
            $tx['blockHash']   = (string) $row['block_hash'];
            $tx['status']      = 'confirmed';
            $all[]             = $tx;
        }

        return $all;
    }

    public function getAddressTransactions(string $address): array
    {
        $pdo    = $this->db->pdo();
        $result = [];

        $mpStmt = $pdo->prepare('SELECT * FROM mempool WHERE sender = :addr OR recipient = :addr ORDER BY timestamp DESC');
        $mpStmt->execute([':addr' => $address]);
        foreach ($mpStmt->fetchAll() as $row) {
            $tx                = $this->rowToTransactionArray($row);
            $tx['blockHeight'] = null;
            $tx['blockHash']   = null;
            $tx['status']      = 'pending';
            $result[]          = $tx;
        }

        $txStmt = $pdo->prepare(
            'SELECT t.*, b.hash AS block_hash
             FROM transactions t
             INNER JOIN blocks b ON b.idx = t.block_idx
             WHERE t.sender = :addr OR t.recipient = :addr
             ORDER BY t.block_idx DESC, t.timestamp DESC'
        );
        $txStmt->execute([':addr' => $address]);
        foreach ($txStmt->fetchAll() as $row) {
            $tx                = $this->rowToTransactionArray($row);
            $tx['blockHeight'] = (int) $row['block_idx'];
            $tx['blockHash']   = (string) $row['block_hash'];
            $tx['status']      = 'confirmed';
            $result[]          = $tx;
        }

        return $result;
    }

    /**
     * Validate and add a signed transaction to the SQLite Mempool.
     *
     * @return array{ok: bool, error: ?string, transaction: ?array}
     */
    public function addTransaction(Transaction $tx): array
    {
        if ($tx->type !== 'transfer') {
            return ['ok' => false, 'error' => 'Apenas transações de transferência podem entrar na mempool.', 'transaction' => null];
        }

        $verification = $tx->verify();
        if (! $verification['valid']) {
            return ['ok' => false, 'error' => $verification['error'], 'transaction' => null];
        }

        $chain   = $this->getChain();
        $state   = $this->computeState($chain);
        $mempool = $this->getMempool();

        if (isset($state['txIds'][$tx->id])) {
            return ['ok' => false, 'error' => 'Transação já confirmada na blockchain.', 'transaction' => null];
        }

        foreach ($mempool as $pending) {
            if ($pending['id'] === $tx->id) {
                return ['ok' => false, 'error' => 'Transação já está na mempool.', 'transaction' => null];
            }
        }

        $expectedNonce   = $state['nonces'][$tx->from] ?? 0;
        $availableAtomic = $state['balancesAtomic'][$tx->from] ?? 0;

        foreach ($mempool as $pending) {
            if ($pending['from'] === $tx->from) {
                $expectedNonce++;
                $availableAtomic -= (Crypto::toAtomic((float) $pending['amount']) + Crypto::toAtomic((float) $pending['fee']));
            }
        }

        if ($tx->nonce !== $expectedNonce) {
            return [
                'ok'          => false,
                'error'       => "Nonce inválido. Esperado: {$expectedNonce}, recebido: {$tx->nonce}.",
                'transaction' => null,
            ];
        }

        $totalCostAtomic = Crypto::toAtomic($tx->amount) + Crypto::toAtomic($tx->fee);
        if ($availableAtomic < $totalCostAtomic) {
            $avail = Crypto::fromAtomic(max(0, $availableAtomic));
            $need  = Crypto::fromAtomic($totalCostAtomic);
            return [
                'ok'          => false,
                'error'       => "Saldo insuficiente. Disponível: {$avail} CHC, necessário: {$need} CHC (valor + taxa).",
                'transaction' => null,
            ];
        }

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO mempool (id, type, sender, recipient, amount_atomic, fee_atomic, nonce, timestamp, public_key, signature)
             VALUES (:id, :type, :sender, :recipient, :amount_atomic, :fee_atomic, :nonce, :timestamp, :public_key, :signature)'
        );
        $stmt->execute([
            ':id'            => $tx->id,
            ':type'          => $tx->type,
            ':sender'        => $tx->from,
            ':recipient'     => $tx->to,
            ':amount_atomic' => Crypto::toAtomic($tx->amount),
            ':fee_atomic'    => Crypto::toAtomic($tx->fee),
            ':nonce'         => $tx->nonce,
            ':timestamp'     => $tx->timestamp,
            ':public_key'    => $tx->publicKey,
            ':signature'     => $tx->signature,
        ]);

        return ['ok' => true, 'error' => null, 'transaction' => $tx->toArray()];
    }

    /**
     * Mine a new block via Proof-of-Work, committing atomically to SQLite.
     *
     * @return array{ok: bool, error: ?string, block: ?array, elapsed: float, reward: float, fees: float}
     */
    public function mineBlock(string $minerAddress): array
    {
        $minerAddress = trim($minerAddress);
        if (! Crypto::isValidAddress($minerAddress)) {
            return [
                'ok'      => false,
                'error'   => 'Endereço de minerador CHC inválido.',
                'block'   => null,
                'elapsed' => 0.0,
                'reward'  => 0.0,
                'fees'    => 0.0,
            ];
        }

        $chain      = $this->getChain();
        $state      = $this->computeState($chain);
        $mempool    = $this->getMempool();
        $latest     = $chain[count($chain) - 1];
        $nextHeight = count($chain);
        $difficulty = self::calculateNextDifficulty($chain);

        usort($mempool, static function (array $a, array $b): int {
            if ($a['from'] === $b['from']) {
                return ($a['nonce'] ?? 0) <=> ($b['nonce'] ?? 0);
            }
            return ($b['fee'] ?? 0) <=> ($a['fee'] ?? 0);
        });

        $runningBalances = $state['balancesAtomic'];
        $runningNonces   = $state['nonces'];
        $includedTxs     = [];
        $includedIds     = [];
        $totalFeesAtomic = 0;

        foreach ($mempool as $txData) {
            $tx = Transaction::fromArray($txData);
            if ($tx->type !== 'transfer' || ! $tx->verify()['valid']) {
                continue;
            }
            if (isset($state['txIds'][$tx->id]) || isset($includedIds[$tx->id])) {
                continue;
            }

            $expectedNonce = $runningNonces[$tx->from] ?? 0;
            if ($tx->nonce !== $expectedNonce) {
                continue;
            }

            $amountAtomic = Crypto::toAtomic($tx->amount);
            $feeAtomic    = Crypto::toAtomic($tx->fee);
            $costAtomic   = $amountAtomic + $feeAtomic;

            if (($runningBalances[$tx->from] ?? 0) < $costAtomic) {
                continue;
            }

            $runningBalances[$tx->from] -= $costAtomic;
            $runningBalances[$tx->to]    = ($runningBalances[$tx->to] ?? 0) + $amountAtomic;
            $runningNonces[$tx->from]    = $expectedNonce + 1;
            $totalFeesAtomic            += $feeAtomic;

            $includedTxs[]        = $tx->toArray();
            $includedIds[$tx->id] = true;
        }

        $subsidy     = self::calculateBlockRewardForHeight($nextHeight, $state['circulatingSupplyAtomic']);
        $totalFees   = Crypto::fromAtomic($totalFeesAtomic);
        $totalReward = Crypto::fromAtomic(Crypto::toAtomic($subsidy) + $totalFeesAtomic);

        $blockTxs = [];
        if (Crypto::toAtomic($totalReward) > 0) {
            $coinbase   = Transaction::createCoinbase($minerAddress, $totalReward, $nextHeight);
            $blockTxs[] = $coinbase->toArray();
        }
        $blockTxs = array_merge($blockTxs, $includedTxs);

        $block   = new Block($nextHeight, time(), $blockTxs, $latest['hash'], $difficulty);
        $elapsed = $block->mine();

        $candidateChain   = $chain;
        $candidateChain[] = $block->toArray();

        $validation = self::validateChain($candidateChain);
        if (! $validation['valid']) {
            return [
                'ok'      => false,
                'error'   => 'Bloco minerado falhou na validação: ' . $validation['error'],
                'block'   => null,
                'elapsed' => $elapsed,
                'reward'  => 0.0,
                'fees'    => 0.0,
            ];
        }

        $pdo = $this->db->pdo();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $this->insertBlockInOpenTx($pdo, $block->toArray());
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK');
            return [
                'ok'      => false,
                'error'   => 'Falha ao gravar bloco no SQLite: ' . $e->getMessage(),
                'block'   => null,
                'elapsed' => $elapsed,
                'reward'  => 0.0,
                'fees'    => 0.0,
            ];
        }

        $this->pruneMempool($candidateChain);

        return [
            'ok'      => true,
            'error'   => null,
            'block'   => $block->toArray(),
            'elapsed' => round($elapsed, 4),
            'reward'  => $totalReward,
            'fees'    => $totalFees,
        ];
    }

    /**
     * Validate an entire blockchain from Genesis to tip.
     *
     * @return array{valid: bool, error: ?string, cumulativeWork: int}
     */
    public static function validateChain(array $chain): array
    {
        if (empty($chain)) {
            return ['valid' => false, 'error' => 'Blockchain vazia.', 'cumulativeWork' => 0];
        }

        $expectedGenesis = Block::createGenesis()->toArray();
        $actualGenesis   = $chain[0];
        if (
            ($actualGenesis['index'] ?? -1) !== 0
            || ($actualGenesis['hash'] ?? '') !== $expectedGenesis['hash']
            || ($actualGenesis['previousHash'] ?? '') !== $expectedGenesis['previousHash']
        ) {
            return ['valid' => false, 'error' => 'Bloco Gênese inválido ou adulterado.', 'cumulativeWork' => 0];
        }

        $balancesAtomic          = [];
        $nonces                  = [];
        $seenTxIds               = [];
        $circulatingSupplyAtomic = 0;
        $maxSupplyAtomic         = Crypto::toAtomic(CHC_MAX_SUPPLY);
        $cumulativeWork          = 1 << ((int) $actualGenesis['difficulty'] * 4);

        for ($i = 1; $i < count($chain); $i++) {
            $prev  = $chain[$i - 1];
            $block = Block::fromArray($chain[$i]);

            if ($block->index !== $i) {
                return ['valid' => false, 'error' => "Índice inválido no bloco #{$i}.", 'cumulativeWork' => 0];
            }

            if ($block->previousHash !== $prev['hash']) {
                return ['valid' => false, 'error' => "PreviousHash quebrado no bloco #{$i}.", 'cumulativeWork' => 0];
            }

            $expectedDifficulty = self::calculateNextDifficulty(array_slice($chain, 0, $i));
            if ($block->difficulty !== $expectedDifficulty) {
                return ['valid' => false, 'error' => "Dificuldade inválida no bloco #{$i} (esperada {$expectedDifficulty}, obtida {$block->difficulty}).", 'cumulativeWork' => 0];
            }

            $expectedMerkle = Block::calculateMerkleRoot($block->transactions);
            if (! hash_equals($expectedMerkle, $block->merkleRoot)) {
                return ['valid' => false, 'error' => "Merkle Root inválido no bloco #{$i}.", 'cumulativeWork' => 0];
            }

            if (! hash_equals($block->calculateHash(), $block->hash)) {
                return ['valid' => false, 'error' => "Hash do bloco #{$i} não corresponde ao cabeçalho.", 'cumulativeWork' => 0];
            }

            if (! $block->hasValidProofOfWork()) {
                return ['valid' => false, 'error' => "Proof-of-Work inválido no bloco #{$i}.", 'cumulativeWork' => 0];
            }

            $coinbaseCount   = 0;
            $coinbaseAtomic  = 0;
            $blockFeesAtomic = 0;

            foreach ($block->transactions as $txIndex => $txData) {
                $tx  = Transaction::fromArray($txData);
                $ver = $tx->verify();
                if (! $ver['valid']) {
                    return ['valid' => false, 'error' => "Transação inválida no bloco #{$i}: " . $ver['error'], 'cumulativeWork' => 0];
                }

                if (isset($seenTxIds[$tx->id])) {
                    return ['valid' => false, 'error' => "Transação duplicada ({$tx->id}) no bloco #{$i}.", 'cumulativeWork' => 0];
                }
                $seenTxIds[$tx->id] = true;

                $amountAtomic = Crypto::toAtomic($tx->amount);
                $feeAtomic    = Crypto::toAtomic($tx->fee);

                if ($tx->type === 'coinbase') {
                    if ($txIndex !== 0) {
                        return ['valid' => false, 'error' => "Transação coinbase deve ser a primeira do bloco #{$i}.", 'cumulativeWork' => 0];
                    }
                    $coinbaseCount++;
                    $coinbaseAtomic         += $amountAtomic;
                    $balancesAtomic[$tx->to] = ($balancesAtomic[$tx->to] ?? 0) + $amountAtomic;
                } else {
                    $expectedNonce = $nonces[$tx->from] ?? 0;
                    if ($tx->nonce !== $expectedNonce) {
                        return ['valid' => false, 'error' => "Nonce inválido na transação {$tx->id} no bloco #{$i}.", 'cumulativeWork' => 0];
                    }

                    $costAtomic = $amountAtomic + $feeAtomic;
                    if (($balancesAtomic[$tx->from] ?? 0) < $costAtomic) {
                        return ['valid' => false, 'error' => "Saldo insuficiente (double-spend) na transação {$tx->id} no bloco #{$i}.", 'cumulativeWork' => 0];
                    }

                    $balancesAtomic[$tx->from] -= $costAtomic;
                    $balancesAtomic[$tx->to]    = ($balancesAtomic[$tx->to] ?? 0) + $amountAtomic;
                    $nonces[$tx->from]          = $expectedNonce + 1;
                    $blockFeesAtomic           += $feeAtomic;
                }
            }

            if ($coinbaseCount > 1) {
                return ['valid' => false, 'error' => "Múltiplas transações coinbase no bloco #{$i}.", 'cumulativeWork' => 0];
            }

            $maxSubsidy       = self::calculateBlockRewardForHeight($i, $circulatingSupplyAtomic);
            $maxAllowedReward = Crypto::toAtomic($maxSubsidy) + $blockFeesAtomic;
            if ($coinbaseAtomic > $maxAllowedReward) {
                return ['valid' => false, 'error' => "Recompensa coinbase excede o limite permitido no bloco #{$i}.", 'cumulativeWork' => 0];
            }

            $newlyMinted              = max(0, $coinbaseAtomic - $blockFeesAtomic);
            $circulatingSupplyAtomic += $newlyMinted;
            if ($circulatingSupplyAtomic > $maxSupplyAtomic) {
                return ['valid' => false, 'error' => 'Supply máximo de ' . CHC_MAX_SUPPLY . " CHC excedido no bloco #{$i}.", 'cumulativeWork' => 0];
            }

            $cumulativeWork += 1 << ($block->difficulty * 4);
        }

        return ['valid' => true, 'error' => null, 'cumulativeWork' => $cumulativeWork];
    }

    /**
     * Receive a single newly mined block from a peer.
     *
     * @return array{ok: bool, status: string, error: ?string}
     */
    public function receiveBlock(array $blockData): array
    {
        $chain  = $this->getChain();
        $latest = $chain[count($chain) - 1];
        $index  = (int) ($blockData['index'] ?? -1);

        if ($index <= $latest['index']) {
            return ['ok' => false, 'status' => 'stale', 'error' => 'Bloco já conhecido ou mais antigo que a cadeia local.'];
        }

        if ($index > $latest['index'] + 1) {
            return ['ok' => false, 'status' => 'needs_sync', 'error' => 'Nó atrasado; sincronização completa necessária.'];
        }

        $candidateChain   = $chain;
        $candidateChain[] = $blockData;
        $validation       = self::validateChain($candidateChain);

        if (! $validation['valid']) {
            return ['ok' => false, 'status' => 'invalid', 'error' => $validation['error']];
        }

        $pdo = $this->db->pdo();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $this->insertBlockInOpenTx($pdo, $blockData);
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK');
            return ['ok' => false, 'status' => 'error', 'error' => $e->getMessage()];
        }

        $this->pruneMempool($candidateChain);

        return ['ok' => true, 'status' => 'accepted', 'error' => null];
    }

    /**
     * Nakamoto Consensus: replace local chain if candidate chain is valid and has strictly greater cumulative work.
     *
     * @return array{replaced: bool, error: ?string}
     */
    public function replaceChain(array $candidateChain): array
    {
        $localChain = $this->getChain();
        $localVal   = self::validateChain($localChain);
        $candVal    = self::validateChain($candidateChain);

        if (! $candVal['valid']) {
            return ['replaced' => false, 'error' => 'Cadeia candidata inválida: ' . $candVal['error']];
        }

        $hasMoreWork = $candVal['cumulativeWork'] > $localVal['cumulativeWork']
            || ($candVal['cumulativeWork'] === $localVal['cumulativeWork'] && count($candidateChain) > count($localChain));

        if (! $hasMoreWork) {
            return ['replaced' => false, 'error' => null];
        }

        $this->persistFullChain($candidateChain);
        $this->pruneMempool($candidateChain);

        return ['replaced' => true, 'error' => null];
    }

    public function pruneMempool(?array $chain = null): void
    {
        $chain   = $chain ?? $this->getChain();
        $state   = $this->computeState($chain);
        $mempool = $this->getMempool();
        $pdo     = $this->db->pdo();

        $delStmt = $pdo->prepare('DELETE FROM mempool WHERE id = :id');
        foreach ($mempool as $txData) {
            $txId = (string) ($txData['id'] ?? '');
            if (isset($state['txIds'][$txId])) {
                $delStmt->execute([':id' => $txId]);
                continue;
            }
            $tx = Transaction::fromArray($txData);
            if ($tx->type !== 'transfer' || ! $tx->verify()['valid']) {
                $delStmt->execute([':id' => $txId]);
            }
        }
    }

    public function getNetworkInfo(): array
    {
        $chain      = $this->getChain();
        $state      = $this->computeState($chain);
        $validation = self::validateChain($chain);
        $latest     = $chain[count($chain) - 1];

        return [
            'nodeId'             => CHC_NODE_ID,
            'phpVersion'         => PHP_VERSION,
            'storageEngine'      => 'SQLite (WAL)',
            'height'             => count($chain) - 1,
            'blocksCount'        => count($chain),
            'latestHash'         => $latest['hash'],
            'difficulty'         => self::calculateNextDifficulty($chain),
            'currentReward'      => self::calculateBlockRewardForHeight(count($chain), $state['circulatingSupplyAtomic']),
            'circulatingSupply'  => Crypto::fromAtomic($state['circulatingSupplyAtomic']),
            'maxSupply'          => CHC_MAX_SUPPLY,
            'halvingInterval'    => CHC_HALVING_INTERVAL,
            'blocksUntilHalving' => $this->getBlocksUntilHalving(),
            'minTxFee'           => CHC_MIN_TX_FEE,
            'mempoolCount'       => count($this->getMempool()),
            'totalTransactions'  => $state['totalTransactions'],
            'activeAddresses'    => count(array_filter($state['balancesAtomic'], static fn (int $b): bool => $b > 0)),
            'chainValid'         => $validation['valid'],
            'chainError'         => $validation['error'],
            'cumulativeWork'     => $validation['cumulativeWork'],
        ];
    }
}
