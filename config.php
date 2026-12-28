<?php

declare(strict_types=1);

const CHC_MIN_PHP_VERSION    = '8.5.0';
const CHC_MIN_PHP_VERSION_ID = 80500;

if (PHP_VERSION_ID < CHC_MIN_PHP_VERSION_ID) {
    $msg = sprintf(
        'Chestercoin (CHC) requer PHP %s ou superior (versão atual: %s). Atualize seu PHP para a versão mais recente.',
        CHC_MIN_PHP_VERSION,
        PHP_VERSION
    );
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "[ERRO] {$msg}\n");
    } else {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
    exit(1);
}

if (! defined('BASE_PATH')) {
    define('BASE_PATH', realpath(__DIR__));
}
if (! defined('VIEW_PATH')) {
    define('VIEW_PATH', BASE_PATH . '/app/views');
}
if (! defined('CORE_PATH')) {
    define('CORE_PATH', BASE_PATH . '/app/core');
}
if (! defined('MODEL_PATH')) {
    define('MODEL_PATH', BASE_PATH . '/app/models');
}
if (! defined('DATA_PATH')) {
    $envDataDir = getenv('CHC_DATA_DIR');
    define('DATA_PATH', $envDataDir ? rtrim($envDataDir, '/') : BASE_PATH . '/data');
}

// Chestercoin (CHC) Consensus & Tokenomics Parameters
if (! defined('CHC_MAX_SUPPLY')) {
    define('CHC_MAX_SUPPLY', 21000000.0);
}
if (! defined('CHC_INITIAL_REWARD')) {
    define('CHC_INITIAL_REWARD', 50.0);
}
if (! defined('CHC_HALVING_INTERVAL')) {
    define('CHC_HALVING_INTERVAL', (int) (getenv('CHC_HALVING_INTERVAL') ?: 210000));
}
if (! defined('CHC_INITIAL_DIFFICULTY')) {
    define('CHC_INITIAL_DIFFICULTY', (int) (getenv('CHC_INITIAL_DIFFICULTY') ?: 3));
}
if (! defined('CHC_MIN_DIFFICULTY')) {
    define('CHC_MIN_DIFFICULTY', 2);
}
if (! defined('CHC_MAX_DIFFICULTY')) {
    define('CHC_MAX_DIFFICULTY', 6);
}
if (! defined('CHC_DIFFICULTY_ADJUSTMENT_INTERVAL')) {
    define('CHC_DIFFICULTY_ADJUSTMENT_INTERVAL', 10);
}
if (! defined('CHC_TARGET_BLOCK_TIME')) {
    define('CHC_TARGET_BLOCK_TIME', 15);
}
if (! defined('CHC_MIN_TX_FEE')) {
    define('CHC_MIN_TX_FEE', 0.001);
}
if (! defined('CHC_ATOMIC_UNIT')) {
    define('CHC_ATOMIC_UNIT', 100000000);
}
if (! defined('CHC_GENESIS_TIMESTAMP')) {
    define('CHC_GENESIS_TIMESTAMP', 1735689600);
}
if (! defined('CHC_NODE_ID')) {
    define('CHC_NODE_ID', getenv('CHC_NODE_ID') ?: 'node-local');
}
