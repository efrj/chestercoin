<?php

require_once __DIR__ . '/../core/Crypto.php';
require_once __DIR__ . '/Transaction.php';

class Block
{
    public int $index;
    public int $timestamp;
    /** @var array<int, array<string, mixed>> */
    public array $transactions;
    public string $merkleRoot;
    public string $previousHash;
    public int $difficulty;
    public int $nonce;
    public string $hash;

    /**
     * @param array<int, array<string, mixed>> $transactions
     */
    public function __construct(
        int $index,
        int $timestamp,
        array $transactions,
        string $previousHash,
        int $difficulty,
        int $nonce = 0,
        ?string $merkleRoot = null,
        ?string $hash = null
    ) {
        $this->index        = $index;
        $this->timestamp    = $timestamp;
        $this->transactions = $transactions;
        $this->previousHash = $previousHash;
        $this->difficulty   = $difficulty;
        $this->nonce        = $nonce;
        $this->merkleRoot   = $merkleRoot ?? self::calculateMerkleRoot($transactions);
        $this->hash         = $hash ?? $this->calculateHash();
    }

    /**
     * Compute a real binary SHA-256 Merkle Root over the block's transaction IDs.
     *
     * @param array<int, array<string, mixed>> $transactions
     */
    public static function calculateMerkleRoot(array $transactions): string
    {
        if (empty($transactions)) {
            return hash('sha256', '');
        }

        $hashes = array_map(static function (array $tx): string {
            return (string) ($tx['id'] ?? Transaction::fromArray($tx)->calculateId());
        }, $transactions);

        while (count($hashes) > 1) {
            if (count($hashes) % 2 !== 0) {
                $hashes[] = $hashes[count($hashes) - 1];
            }

            $nextLevel = [];
            for ($i = 0; $i < count($hashes); $i += 2) {
                $nextLevel[] = Crypto::doubleSha256($hashes[$i] . $hashes[$i + 1]);
            }
            $hashes = $nextLevel;
        }

        return $hashes[0];
    }

    /**
     * Compute the block header hash (double SHA-256).
     */
    public function calculateHash(): string
    {
        $header = implode('|', [
            (string) $this->index,
            $this->previousHash,
            $this->merkleRoot,
            (string) $this->timestamp,
            (string) $this->difficulty,
            (string) $this->nonce,
        ]);

        return Crypto::doubleSha256($header);
    }

    /**
     * Check whether the block's hash meets its Proof-of-Work target.
     */
    public function hasValidProofOfWork(): bool
    {
        $prefix = str_repeat('0', max(0, $this->difficulty));
        return str_starts_with($this->hash, $prefix);
    }

    /**
     * Perform Proof-of-Work mining until hash meets the difficulty target.
     * Returns elapsed time in seconds.
     */
    public function mine(): float
    {
        $startTime = microtime(true);
        $prefix    = str_repeat('0', max(0, $this->difficulty));

        $this->merkleRoot = self::calculateMerkleRoot($this->transactions);
        $this->nonce      = 0;
        $this->hash       = $this->calculateHash();

        while (! str_starts_with($this->hash, $prefix)) {
            $this->nonce++;
            $this->hash = $this->calculateHash();
        }

        return microtime(true) - $startTime;
    }

    /**
     * Deterministic Genesis Block (Block #0) shared across all P2P nodes.
     */
    public static function createGenesis(): self
    {
        $genesis = new self(
            0,
            CHC_GENESIS_TIMESTAMP,
            [],
            str_repeat('0', 64),
            CHC_MIN_DIFFICULTY,
            0
        );
        $genesis->mine();

        return $genesis;
    }

    public function toArray(): array
    {
        return [
            'index'        => $this->index,
            'timestamp'    => $this->timestamp,
            'transactions' => $this->transactions,
            'merkleRoot'   => $this->merkleRoot,
            'previousHash' => $this->previousHash,
            'difficulty'   => $this->difficulty,
            'nonce'        => $this->nonce,
            'hash'         => $this->hash,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (int) ($data['index'] ?? 0),
            (int) ($data['timestamp'] ?? 0),
            is_array($data['transactions'] ?? null) ? $data['transactions'] : [],
            (string) ($data['previousHash'] ?? ''),
            (int) ($data['difficulty'] ?? CHC_INITIAL_DIFFICULTY),
            (int) ($data['nonce'] ?? 0),
            isset($data['merkleRoot']) ? (string) $data['merkleRoot'] : null,
            isset($data['hash']) ? (string) $data['hash'] : null
        );
    }
}
