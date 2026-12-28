<?php

/**
 * Cryptographic primitives for Chestercoin (CHC) using Ed25519 (libsodium) and SHA-256.
 *
 * - Private Key: 32-byte (64 hex chars) Ed25519 seed.
 * - Public Key:  32-byte (64 hex chars) Ed25519 public key derived deterministically from seed.
 * - Address:     "CHC" + 32 hex chars (from SHA-256 of public key) + 4 hex checksum chars (39 chars total).
 */
class Crypto
{
    public const ADDRESS_PREFIX = 'CHC';

    /**
     * Generate a brand-new Ed25519 keypair and checksummed CHC address.
     *
     * @return array{privateKey: string, publicKey: string, address: string}
     */
    public static function generateKeyPair(): array
    {
        $seed = random_bytes(SODIUM_CRYPTO_SIGN_SEEDBYTES);
        return self::deriveFromPrivateKey(bin2hex($seed));
    }

    /**
     * Deterministically derive publicKey and CHC address from a 64-char hex private key seed.
     *
     * @return array{privateKey: string, publicKey: string, address: string}
     */
    public static function deriveFromPrivateKey(string $privateKeyHex): array
    {
        $privateKeyHex = strtolower(trim($privateKeyHex));
        if (! self::isValidPrivateKey($privateKeyHex)) {
            throw new InvalidArgumentException('Chave privada inválida. Deve conter exatamente 64 caracteres hexadecimais (Ed25519 seed).');
        }

        $seed      = hex2bin($privateKeyHex);
        $keypair   = sodium_crypto_sign_seed_keypair($seed);
        $publicKey = bin2hex(sodium_crypto_sign_publickey($keypair));
        $address   = self::addressFromPublicKey($publicKey);

        return [
            'privateKey' => $privateKeyHex,
            'publicKey'  => $publicKey,
            'address'    => $address,
        ];
    }

    /**
     * Validate a 32-byte hex private key seed.
     */
    public static function isValidPrivateKey(string $privateKeyHex): bool
    {
        return (bool) preg_match('/^[0-9a-fA-F]{64}$/', trim($privateKeyHex));
    }

    /**
     * Validate a 32-byte hex Ed25519 public key.
     */
    public static function isValidPublicKey(string $publicKeyHex): bool
    {
        return (bool) preg_match('/^[0-9a-fA-F]{64}$/', trim($publicKeyHex));
    }

    /**
     * Derive a checksummed CHC address from an Ed25519 public key (hex).
     */
    public static function addressFromPublicKey(string $publicKeyHex): string
    {
        $publicKeyHex = strtolower(trim($publicKeyHex));
        if (! self::isValidPublicKey($publicKeyHex)) {
            throw new InvalidArgumentException('Chave pública inválida.');
        }

        $hash1    = hash('sha256', hex2bin($publicKeyHex));
        $body     = substr($hash1, 0, 32);
        $checksum = substr(hash('sha256', self::ADDRESS_PREFIX . $body), 0, 4);

        return self::ADDRESS_PREFIX . $body . $checksum;
    }

    /**
     * Validate format and checksum of a CHC address.
     */
    public static function isValidAddress(string $address): bool
    {
        $address = trim($address);
        if (! preg_match('/^CHC[0-9a-f]{36}$/', $address)) {
            return false;
        }

        $body             = substr($address, 3, 32);
        $checksum         = substr($address, 35, 4);
        $expectedChecksum = substr(hash('sha256', self::ADDRESS_PREFIX . $body), 0, 4);

        return hash_equals($expectedChecksum, $checksum);
    }

    /**
     * Sign a message string with an Ed25519 private key seed (hex).
     * Returns a 64-byte (128 hex chars) detached signature.
     */
    public static function sign(string $message, string $privateKeyHex): string
    {
        $privateKeyHex = strtolower(trim($privateKeyHex));
        if (! self::isValidPrivateKey($privateKeyHex)) {
            throw new InvalidArgumentException('Chave privada inválida para assinatura.');
        }

        $seed      = hex2bin($privateKeyHex);
        $keypair   = sodium_crypto_sign_seed_keypair($seed);
        $secretKey = sodium_crypto_sign_secretkey($keypair);
        $signature = sodium_crypto_sign_detached($message, $secretKey);

        return bin2hex($signature);
    }

    /**
     * Verify a detached Ed25519 signature (hex) against a message and public key (hex).
     */
    public static function verify(string $message, string $signatureHex, string $publicKeyHex): bool
    {
        if (! preg_match('/^[0-9a-fA-F]{128}$/', $signatureHex) || ! self::isValidPublicKey($publicKeyHex)) {
            return false;
        }

        $sigBin = hex2bin($signatureHex);
        $pubBin = hex2bin($publicKeyHex);
        if ($sigBin === false || $pubBin === false) {
            return false;
        }

        return sodium_crypto_sign_verify_detached($sigBin, $message, $pubBin);
    }

    /**
     * Double SHA-256 (standard in Bitcoin-like blockchains).
     */
    public static function doubleSha256(string $data): string
    {
        return hash('sha256', hash('sha256', $data, true));
    }

    /**
     * Convert float CHC amount to integer atomic units (chesters) to avoid float precision issues.
     */
    public static function toAtomic(float $amount): int
    {
        return (int) round($amount * CHC_ATOMIC_UNIT);
    }

    /**
     * Convert integer atomic units (chesters) back to float CHC.
     */
    public static function fromAtomic(int $atomic): float
    {
        return round($atomic / CHC_ATOMIC_UNIT, 8);
    }
}
