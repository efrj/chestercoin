<?php

require_once __DIR__ . '/config.php';
require_once MODEL_PATH . '/Wallet.php';

$keys = Wallet::generateKeyPair();

echo "=== Nova Carteira Chestercoin (Ed25519) ===\n";
echo "Endereço CHC:  {$keys['address']}\n";
echo "Chave Pública: {$keys['publicKey']}\n";
echo "Chave Privada: {$keys['privateKey']}\n\n";
echo "Guarde sua chave privada com segurança! Novas carteiras iniciam com 0 CHC.\n";
echo "Para minerar seu primeiro bloco:\n";
echo "  php bin/miner.php {$keys['address']} 1\n";
