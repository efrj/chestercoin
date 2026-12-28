<?php

declare(strict_types=1);

class Database
{
    private PDO $pdo;
    private string $dbPath;

    public function __construct(string $dataDir)
    {
        $dataDir = rtrim($dataDir, '/');
        if (! is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }

        $this->dbPath = $dataDir . '/chestercoin.sqlite';
        $this->pdo    = new PDO('sqlite:' . $this->dbPath, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $this->pdo->exec('PRAGMA journal_mode = WAL;');
        $this->pdo->exec('PRAGMA synchronous = NORMAL;');
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
        $this->pdo->exec('PRAGMA busy_timeout = 5000;');

        $this->migrate();
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function getDbPath(): string
    {
        return $this->dbPath;
    }

    private function migrate(): void
    {
        $this->pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS blocks (
                idx           INTEGER PRIMARY KEY,
                timestamp     INTEGER NOT NULL,
                merkle_root   TEXT    NOT NULL,
                previous_hash TEXT    NOT NULL,
                difficulty    INTEGER NOT NULL,
                nonce         INTEGER NOT NULL,
                hash          TEXT    NOT NULL UNIQUE
            );

            CREATE TABLE IF NOT EXISTS transactions (
                id            TEXT    PRIMARY KEY,
                block_idx     INTEGER NOT NULL,
                tx_order      INTEGER NOT NULL,
                type          TEXT    NOT NULL,
                sender        TEXT    NOT NULL,
                recipient     TEXT    NOT NULL,
                amount_atomic INTEGER NOT NULL,
                fee_atomic    INTEGER NOT NULL,
                nonce         INTEGER NOT NULL,
                timestamp     INTEGER NOT NULL,
                public_key    TEXT,
                signature     TEXT,
                FOREIGN KEY (block_idx) REFERENCES blocks(idx) ON DELETE CASCADE
            );

            CREATE INDEX IF NOT EXISTS idx_tx_block     ON transactions(block_idx, tx_order);
            CREATE INDEX IF NOT EXISTS idx_tx_sender    ON transactions(sender);
            CREATE INDEX IF NOT EXISTS idx_tx_recipient ON transactions(recipient);
            CREATE INDEX IF NOT EXISTS idx_tx_timestamp ON transactions(timestamp DESC);

            CREATE TABLE IF NOT EXISTS mempool (
                id            TEXT    PRIMARY KEY,
                type          TEXT    NOT NULL,
                sender        TEXT    NOT NULL,
                recipient     TEXT    NOT NULL,
                amount_atomic INTEGER NOT NULL,
                fee_atomic    INTEGER NOT NULL,
                nonce         INTEGER NOT NULL,
                timestamp     INTEGER NOT NULL,
                public_key    TEXT,
                signature     TEXT
            );

            CREATE INDEX IF NOT EXISTS idx_mempool_sender ON mempool(sender);
            CREATE INDEX IF NOT EXISTS idx_mempool_fee    ON mempool(fee_atomic DESC);

            CREATE TABLE IF NOT EXISTS peers (
                url      TEXT    PRIMARY KEY,
                added_at INTEGER NOT NULL
            );
        SQL);
    }
}
