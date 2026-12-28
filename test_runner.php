<?php

declare(strict_types=1);

$testRoot = sys_get_temp_dir() . '/chestercoin_test_' . getmypid() . '_' . time();
mkdir($testRoot . '/nodeA', 0775, true);
mkdir($testRoot . '/nodeB', 0775, true);

putenv('CHC_DATA_DIR=' . $testRoot . '/nodeA');
putenv('CHC_INITIAL_DIFFICULTY=2');
putenv('CHC_HALVING_INTERVAL=210000');

require_once __DIR__ . '/config.php';
require_once CORE_PATH . '/Crypto.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/P2PNode.php';
require_once MODEL_PATH . '/Transaction.php';
require_once MODEL_PATH . '/Block.php';
require_once MODEL_PATH . '/Blockchain.php';
require_once MODEL_PATH . '/Wallet.php';

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

echo "=== Chestercoin (CHC) Full Verification Suite (PHP " . PHP_VERSION . " + SQLite + Client-Side Ed25519) ===\n\n";

// 0. PHP 8.5+ Enforcement & SQLite Storage
assertTrue(PHP_VERSION_ID >= CHC_MIN_PHP_VERSION_ID, 'Running on PHP 8.5+ (' . PHP_VERSION . ')');

$nodeA = new Blockchain($testRoot . '/nodeA');
$nodeB = new Blockchain($testRoot . '/nodeB');
assertTrue(file_exists($testRoot . '/nodeA/chestercoin.sqlite'), 'SQLite database file created for Node A');
assertTrue(str_contains($nodeA->getNetworkInfo()['storageEngine'], 'SQLite'), 'Network info reports SQLite WAL storage engine');

// 1. Ed25519 Cryptography & Checksummed Addresses
$alice = Wallet::generateKeyPair();
$bob   = Wallet::generateKeyPair();
assertTrue(Crypto::isValidPrivateKey($alice['privateKey']), 'Ed25519 private key format valid');
assertTrue(Crypto::isValidPublicKey($alice['publicKey']), 'Ed25519 public key format valid');
assertTrue(Crypto::isValidAddress($alice['address']), 'CHC address checksum valid');
assertTrue(! Crypto::isValidAddress(substr($alice['address'], 0, -1) . ($alice['address'][-1] === '0' ? '1' : '0')), 'Tampered CHC address checksum rejected');

$derived = Crypto::deriveFromPrivateKey($alice['privateKey']);
assertTrue($derived['address'] === $alice['address'] && $derived['publicKey'] === $alice['publicKey'], 'Deterministic Ed25519 key derivation');

$sig = Crypto::sign('chestercoin-payload', $alice['privateKey']);
assertTrue(Crypto::verify('chestercoin-payload', $sig, $alice['publicKey']), 'Ed25519 signature verification passes');
assertTrue(! Crypto::verify('chestercoin-tampered', $sig, $alice['publicKey']), 'Ed25519 rejects tampered payload');
assertTrue(! Crypto::verify('chestercoin-payload', $sig, $bob['publicKey']), 'Ed25519 rejects wrong public key');

// 2. Deterministic Genesis & Zero Free Balance
assertTrue($nodeA->getLatestBlock()['hash'] === $nodeB->getLatestBlock()['hash'], 'Deterministic Genesis block identical across SQLite nodes');
assertTrue($nodeA->getBalance($alice['address']) === 0.0, 'New wallet starts with 0 CHC (no free money)');

// 3. Proof-of-Work Mining & Coinbase Reward
$mine1 = $nodeA->mineBlock($alice['address']);
assertTrue($mine1['ok'] === true, 'Block #1 mined via Proof-of-Work into SQLite');
assertTrue(str_starts_with($mine1['block']['hash'], str_repeat('0', $mine1['block']['difficulty'])), 'Block #1 hash satisfies PoW difficulty target');
assertTrue($nodeA->getBalance($alice['address']) === 50.0, 'Alice receives 50 CHC coinbase reward');
assertTrue($nodeA->getCirculatingSupply() === 50.0, 'Circulating supply equals 50 CHC');

// 4. Signed Transfer, Mempool, Fees & Confirmation
$walletA = new Wallet($nodeA);
$tx1     = $walletA->createSignedTransfer($alice['privateKey'], $bob['address'], 12.5, 0.01);
$addTx1  = $nodeA->addTransaction($tx1);
assertTrue($addTx1['ok'] === true, 'Valid Ed25519-signed transaction accepted into SQLite Mempool');
assertTrue(count($nodeA->getMempool()) === 1, 'SQLite Mempool holds 1 pending transaction');

// Reject forged signature
$forgedData           = $tx1->toArray();
$forgedData['amount'] = 49.0;
$forgedTx             = Transaction::fromArray($forgedData);
assertTrue(! $forgedTx->verify()['valid'], 'Tampered transaction amount fails verification');

// Reject replay / wrong nonce
$replayTx  = Transaction::createTransfer($alice['privateKey'], $bob['address'], 1.0, 0.01, 0);
$replayRes = $nodeA->addTransaction($replayTx);
assertTrue($replayRes['ok'] === false, 'Replay attack (reused nonce) rejected by Mempool');

// Reject double-spend exceeding balance
$overspendTx  = Transaction::createTransfer($alice['privateKey'], $bob['address'], 40.0, 0.01, 1);
$overspendRes = $nodeA->addTransaction($overspendTx);
assertTrue($overspendRes['ok'] === false, 'Double-spend exceeding available balance rejected');

// Mine Block #2 to confirm Alice -> Bob transfer and pay fee to Bob
$mine2 = $nodeA->mineBlock($bob['address']);
assertTrue($mine2['ok'] === true, 'Block #2 mined including mempool transaction');
assertTrue(count($nodeA->getMempool()) === 0, 'SQLite Mempool pruned after confirmation');
assertTrue($nodeA->getBalance($alice['address']) === 37.49, 'Alice balance debited amount + fee (50 - 12.5 - 0.01 = 37.49)');
assertTrue($nodeA->getBalance($bob['address']) === 62.51, 'Bob receives transfer + subsidy + fee (12.5 + 50 + 0.01 = 62.51)');
assertTrue($nodeA->getCirculatingSupply() === 100.0, 'Circulating supply is 100 CHC');

// 5. Client-side JS (chc-crypto.js) <-> PHP libsodium Interoperability
$nodeBin = trim((string) shell_exec('which node 2>/dev/null'));
if ($nodeBin !== '') {
    $jsCmd = sprintf(
        '%s -e %s',
        escapeshellarg($nodeBin),
        escapeshellarg(
            'const C = require(' . json_encode(__DIR__ . '/public/assets/js/chc-crypto.js') . ');' .
            'const tx = C.createSignedTransfer(' . json_encode($alice['privateKey']) . ', ' . json_encode($bob['address']) . ', 5.0, 0.01, 1);' .
            'console.log(JSON.stringify(tx));'
        )
    );
    $jsTxJson = shell_exec($jsCmd);
    $jsTxArr  = json_decode($jsTxJson ?: '', true);
    assertTrue(is_array($jsTxArr) && isset($jsTxArr['signature']), 'Client-side JS chc-crypto.js signed Ed25519 transaction');
    $jsAddRes = $nodeA->addTransaction(Transaction::fromArray($jsTxArr));
    assertTrue($jsAddRes['ok'] === true, 'PHP libsodium & SQLite Mempool accepted browser-signed Ed25519 transaction');
    $mine3 = $nodeA->mineBlock($alice['address']);
    assertTrue($mine3['ok'] === true && $nodeA->getBalance($bob['address']) === 67.51, 'Browser-signed transaction confirmed in Block #3');
}

// 6. Halving & Max Supply Cap Math
assertTrue(Blockchain::calculateBlockRewardForHeight(1, 0) === 50.0, 'Reward at height 1 is 50 CHC');
assertTrue(Blockchain::calculateBlockRewardForHeight(210001, 0) === 25.0, 'Reward halves to 25 CHC at first halving');
assertTrue(Blockchain::calculateBlockRewardForHeight(420001, 0) === 12.5, 'Reward halves to 12.5 CHC at second halving');
assertTrue(Blockchain::calculateBlockRewardForHeight(1, Crypto::toAtomic(20999990.0)) === 10.0, 'Reward capped to remaining supply before 21M cap');
assertTrue(Blockchain::calculateBlockRewardForHeight(1, Crypto::toAtomic(21000000.0)) === 0.0, 'Zero reward once 21M CHC max supply is reached');

// 7. Tamper Detection & Nakamoto Consensus
$chain = $nodeA->getChain();
assertTrue(Blockchain::validateChain($chain)['valid'] === true, 'Full SQLite blockchain passes cryptographic & PoW validation');

$tamperedChain                                  = $chain;
$tamperedChain[1]['transactions'][0]['amount']  = 999999.0;
assertTrue(Blockchain::validateChain($tamperedChain)['valid'] === false, 'Tampered historical block rejected');

$syncRes = $nodeB->replaceChain($nodeA->getChain());
assertTrue($syncRes['replaced'] === true, 'Node B adopts Node A longer valid chain into SQLite');
assertTrue($nodeB->getHeight() === $nodeA->getHeight() && $nodeB->getBalance($bob['address']) === $nodeA->getBalance($bob['address']), 'Node B SQLite state matches Node A');

// 8. SQLite Peers & Official ERC-20 Contract Presence
$p2pA = new P2PNode($nodeA);
$p2pA->addPeer('http://127.0.0.1:8081');
assertTrue(in_array('http://127.0.0.1:8081', $p2pA->getPeers(), true), 'P2P peers persisted in SQLite peers table');
assertTrue(file_exists(__DIR__ . '/contracts/Chestercoin.sol'), 'Official ERC-20 contract contracts/Chestercoin.sol exists');

// Cleanup temp directory
foreach (['nodeA', 'nodeB'] as $n) {
    foreach (glob($testRoot . "/{$n}/*") ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($testRoot . "/{$n}");
}
@rmdir($testRoot);

echo "\n=== Summary: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
