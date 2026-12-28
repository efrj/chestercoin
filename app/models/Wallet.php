<?php

require_once __DIR__ . '/../core/Crypto.php';
require_once __DIR__ . '/Blockchain.php';
require_once __DIR__ . '/Transaction.php';

/**
 * Self-custody Ed25519 Wallet for Chestercoin (CHC).
 * Private keys are NEVER persisted on the server; all balances are derived from the blockchain.
 */
class Wallet
{
    private Blockchain $blockchain;

    public function __construct(?Blockchain $blockchain = null)
    {
        $this->blockchain = $blockchain ?? new Blockchain();
    }

    /**
     * Generate a new Ed25519 wallet (0 CHC initial balance; coins must be mined or received).
     *
     * @return array{privateKey: string, publicKey: string, address: string}
     */
    public static function generateKeyPair(): array
    {
        return Crypto::generateKeyPair();
    }

    /**
     * Authenticate purely cryptographically from a 64-char hex Ed25519 private key.
     *
     * @return ?array{privateKey: string, publicKey: string, address: string}
     */
    public function authenticate(string $privateKey): ?array
    {
        $privateKey = strtolower(trim($privateKey));
        if (! Crypto::isValidPrivateKey($privateKey)) {
            return null;
        }

        try {
            return Crypto::deriveFromPrivateKey($privateKey);
        } catch (Throwable $e) {
            return null;
        }
    }

    public function getBalance(string $address): float
    {
        return $this->blockchain->getBalance($address);
    }

    public function getPendingBalance(string $address): float
    {
        return $this->blockchain->getPendingBalance($address);
    }

    public function getSpendableBalance(string $address): float
    {
        return $this->blockchain->getSpendableBalance($address);
    }

    public function getNonce(string $address): int
    {
        return $this->blockchain->getNonce($address);
    }

    public function getPendingNonce(string $address): int
    {
        return $this->blockchain->getPendingNonce($address);
    }

    /**
     * @return array<string, float>
     */
    public function getAllBalances(): array
    {
        return $this->blockchain->getAllBalances();
    }

    /**
     * Build and sign a transfer transaction using the wallet's private key and next pending nonce.
     */
    public function createSignedTransfer(string $privateKey, string $toAddress, float $amount, float $fee = CHC_MIN_TX_FEE): Transaction
    {
        $keys  = Crypto::deriveFromPrivateKey($privateKey);
        $nonce = $this->blockchain->getPendingNonce($keys['address']);

        return Transaction::createTransfer($privateKey, $toAddress, $amount, $fee, $nonce);
    }

    /**
     * Build a portable JSON keystore in memory (never written to server disk).
     */
    public function buildKeystoreJson(string $privateKey): string
    {
        $keys = Crypto::deriveFromPrivateKey($privateKey);

        $keystore = [
            'version'     => 2,
            'network'     => 'chestercoin-mainnet',
            'algorithm'   => 'Ed25519',
            'address'     => $keys['address'],
            'public_key'  => $keys['publicKey'],
            'private_key' => $keys['privateKey'],
            'exported_at' => gmdate('c'),
        ];

        return json_encode($keystore, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Validate an imported keystore array and return derived keys if valid.
     *
     * @return ?array{privateKey: string, publicKey: string, address: string}
     */
    public function validateKeystore(array $data): ?array
    {
        $privateKey = $data['private_key'] ?? null;
        if (! is_string($privateKey) || ! Crypto::isValidPrivateKey($privateKey)) {
            return null;
        }

        try {
            $derived = Crypto::deriveFromPrivateKey($privateKey);
        } catch (Throwable $e) {
            return null;
        }

        if (isset($data['public_key']) && strtolower((string) $data['public_key']) !== $derived['publicKey']) {
            return null;
        }
        if (isset($data['address']) && (string) $data['address'] !== $derived['address']) {
            return null;
        }

        return $derived;
    }
}
