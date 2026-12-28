#!/usr/bin/env php
<?php

require_once __DIR__ . '/../config.php';
require_once CORE_PATH . '/Crypto.php';
require_once CORE_PATH . '/P2PNode.php';
require_once MODEL_PATH . '/Blockchain.php';

if (PHP_SAPI !== 'cli') {
    exit("Execute este minerador via terminal (CLI).\n");
}

$minerAddress = $argv[1] ?? '';
$blocksToMine = isset($argv[2]) ? max(1, (int) $argv[2]) : 1;

if ($minerAddress === '' || ! Crypto::isValidAddress($minerAddress)) {
    echo "Uso: php bin/miner.php <ENDERECO_CHC> [quantidade_de_blocos]\n";
    echo "Dica: gere uma carteira com `php create_test_wallet.php`\n";
    exit(1);
}

$blockchain = new Blockchain();
$p2p        = new P2PNode($blockchain);

echo "=== Chestercoin (CHC) CLI Miner ===\n";
echo "Nó: " . CHC_NODE_ID . "\n";
echo "Minerador: {$minerAddress}\n";
echo "Blocos a minerar: {$blocksToMine}\n\n";

for ($i = 1; $i <= $blocksToMine; $i++) {
    $res = $blockchain->mineBlock($minerAddress);
    if (! $res['ok']) {
        echo "[ERRO] {$res['error']}\n";
        exit(1);
    }

    $b         = $res['block'];
    $broadcast = $p2p->broadcastBlock($b);

    echo sprintf(
        "[%d/%d] Bloco #%d minerado em %.4fs | Nonce: %d | Dif: %d | Recompensa: %.4f CHC | Tx: %d | Hash: %s\n",
        $i,
        $blocksToMine,
        $b['index'],
        $res['elapsed'],
        $b['nonce'],
        $b['difficulty'],
        $res['reward'],
        count($b['transactions']),
        $b['hash']
    );

    if (! empty($broadcast)) {
        echo "       Propagado para " . count($broadcast) . " peer(s).\n";
    }
}

echo "\nSaldo atual do minerador: " . number_format($blockchain->getBalance($minerAddress), 4) . " CHC\n";
echo "Supply circulante: " . number_format($blockchain->getCirculatingSupply(), 4) . " / " . number_format(CHC_MAX_SUPPLY, 0) . " CHC\n";
