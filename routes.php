<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once CORE_PATH . '/Router.php';
require_once CORE_PATH . '/View.php';
require_once CORE_PATH . '/Crypto.php';
require_once CORE_PATH . '/P2PNode.php';
require_once MODEL_PATH . '/Transaction.php';
require_once MODEL_PATH . '/Block.php';
require_once MODEL_PATH . '/Blockchain.php';
require_once MODEL_PATH . '/Wallet.php';

$router     = new Router();
$blockchain = new Blockchain();
$p2p        = new P2PNode($blockchain);
$wallet     = new Wallet($blockchain);

$sessionWallet = $_SESSION['wallet'] ?? null;
$publicHash    = $sessionWallet['address'] ?? null;

$jsonResponse = static function (array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
};

$readJsonBody = static function (): array {
    $raw = file_get_contents('php://input');
    if (! $raw) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
};

// ============================================================================
// WEB INTERFACE ROUTES
// ============================================================================

$router->add('GET', '/', function () use ($blockchain, $wallet, $p2p, $publicHash) {
    $networkInfo          = $blockchain->getNetworkInfo();
    $chain                = $blockchain->getChain();
    $latestBlocks         = array_slice(array_reverse($chain), 0, 6);
    $mempool              = $blockchain->getMempool();
    $allTransactions      = $blockchain->getAllConfirmedTransactions();
    $allBalances          = $wallet->getAllBalances();
    $peers                = $p2p->getPeers();

    $hashFilter           = $_GET['hash_filter'] ?? '';
    $dateFilter           = $_GET['date_filter'] ?? '';
    $filteredTransactions = Transaction::filterTransactions($allTransactions, $hashFilter, $dateFilter);
    $page                 = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
    $perPage              = 8;
    $paged                = Transaction::paginateArray($filteredTransactions, $page, $perPage);

    $topBalances = array_slice($allBalances, 0, 5, true);
    $dailyFlow   = Transaction::getDailyCoinFlow($allTransactions);

    $totalTransactions = count($allTransactions);
    $totalCoinsMoved   = array_sum(array_column($allTransactions, 'amount'));
    $totalWallets      = count($allBalances);

    View::render('index.view.php', compact(
        'publicHash',
        'networkInfo',
        'latestBlocks',
        'mempool',
        'peers',
        'hashFilter',
        'dateFilter',
        'paged',
        'topBalances',
        'dailyFlow',
        'totalTransactions',
        'totalCoinsMoved',
        'totalWallets'
    ));
});

$router->add('GET', '/wallet', function () use ($blockchain, $wallet, $sessionWallet, $publicHash) {
    if (! $sessionWallet || ! $publicHash) {
        header('Location: /login');
        exit;
    }

    if (isset($_GET['export'])) {
        $json = $wallet->buildKeystoreJson($sessionWallet['privateKey']);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="chestercoin_' . $publicHash . '.json"');
        echo $json;
        exit;
    }

    $balance          = $wallet->getBalance($publicHash);
    $pendingBalance   = $wallet->getPendingBalance($publicHash);
    $spendableBalance = $wallet->getSpendableBalance($publicHash);
    $nonce            = $wallet->getNonce($publicHash);
    $pendingNonce     = $wallet->getPendingNonce($publicHash);
    $publicKey        = $sessionWallet['publicKey'];
    $transactions     = $blockchain->getAddressTransactions($publicHash);
    $error            = '';
    $success          = '';

    View::render('wallet.view.php', compact(
        'publicHash',
        'publicKey',
        'balance',
        'pendingBalance',
        'spendableBalance',
        'nonce',
        'pendingNonce',
        'transactions',
        'error',
        'success'
    ));
});

$router->add('POST', '/wallet', function () use ($blockchain, $wallet, $p2p, $sessionWallet, $publicHash) {
    if (! $sessionWallet || ! $publicHash) {
        header('Location: /login');
        exit;
    }

    $toAddress = trim((string) ($_POST['to_hash'] ?? ''));
    $amount    = (float) ($_POST['amount'] ?? 0);
    $fee       = isset($_POST['fee']) && $_POST['fee'] !== '' ? (float) $_POST['fee'] : CHC_MIN_TX_FEE;

    $error   = '';
    $success = '';

    try {
        $tx     = $wallet->createSignedTransfer($sessionWallet['privateKey'], $toAddress, $amount, $fee);
        $result = $blockchain->addTransaction($tx);

        if ($result['ok']) {
            $broadcast = $p2p->broadcastTransaction($result['transaction']);
            $peerCount = count($broadcast);
            $success   = 'Transação assinada com Ed25519 e enviada à Mempool! ID: ' . substr($tx->id, 0, 16) . '...'
                . ($peerCount > 0 ? " (propagada para {$peerCount} peer(s))" : '')
                . '. Minere um bloco para confirmá-la na blockchain.';
        } else {
            $error = $result['error'] ?? 'Erro ao criar transação.';
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }

    $balance          = $wallet->getBalance($publicHash);
    $pendingBalance   = $wallet->getPendingBalance($publicHash);
    $spendableBalance = $wallet->getSpendableBalance($publicHash);
    $nonce            = $wallet->getNonce($publicHash);
    $pendingNonce     = $wallet->getPendingNonce($publicHash);
    $publicKey        = $sessionWallet['publicKey'];
    $transactions     = $blockchain->getAddressTransactions($publicHash);

    View::render('wallet.view.php', compact(
        'publicHash',
        'publicKey',
        'balance',
        'pendingBalance',
        'spendableBalance',
        'nonce',
        'pendingNonce',
        'transactions',
        'error',
        'success'
    ));
});

$router->add('GET', '/mine', function () use ($blockchain, $p2p, $publicHash) {
    $networkInfo  = $blockchain->getNetworkInfo();
    $mempool      = $blockchain->getMempool();
    $latestBlocks = array_slice(array_reverse($blockchain->getChain()), 0, 5);
    $peers        = $p2p->getPeers();
    $mineResult   = null;
    $error        = '';

    View::render('mine.view.php', compact(
        'publicHash',
        'networkInfo',
        'mempool',
        'latestBlocks',
        'peers',
        'mineResult',
        'error'
    ));
});

$router->add('POST', '/mine', function () use ($blockchain, $p2p, $publicHash) {
    $minerAddress = trim((string) ($_POST['miner_address'] ?? $publicHash ?? ''));
    $mineResult   = null;
    $error        = '';

    $result = $blockchain->mineBlock($minerAddress);
    if ($result['ok']) {
        $broadcast             = $p2p->broadcastBlock($result['block']);
        $result['broadcasted'] = count($broadcast);
        $mineResult            = $result;
    } else {
        $error = $result['error'] ?? 'Erro ao minerar bloco.';
    }

    $networkInfo  = $blockchain->getNetworkInfo();
    $mempool      = $blockchain->getMempool();
    $latestBlocks = array_slice(array_reverse($blockchain->getChain()), 0, 5);
    $peers        = $p2p->getPeers();

    View::render('mine.view.php', compact(
        'publicHash',
        'networkInfo',
        'mempool',
        'latestBlocks',
        'peers',
        'mineResult',
        'error'
    ));
});

$router->add('GET', '/network', function () use ($blockchain, $p2p, $publicHash) {
    $networkInfo = $blockchain->getNetworkInfo();
    $peers       = $p2p->getPeers();
    $syncResult  = null;
    $error       = '';
    $success     = '';

    View::render('network.view.php', compact(
        'publicHash',
        'networkInfo',
        'peers',
        'syncResult',
        'error',
        'success'
    ));
});

$router->add('POST', '/network', function () use ($blockchain, $p2p, $publicHash) {
    $action     = $_POST['action'] ?? '';
    $syncResult = null;
    $error      = '';
    $success    = '';

    if ($action === 'add_peer') {
        $peerUrl = trim((string) ($_POST['peer_url'] ?? ''));
        $res     = $p2p->addPeer($peerUrl);
        if ($res['ok']) {
            $success = "Peer {$peerUrl} conectado com sucesso.";
        } else {
            $error = $res['error'] ?? 'Erro ao adicionar peer.';
        }
    } elseif ($action === 'remove_peer') {
        $peerUrl = trim((string) ($_POST['peer_url'] ?? ''));
        $p2p->removePeer($peerUrl);
        $success = "Peer {$peerUrl} removido.";
    } elseif ($action === 'sync') {
        $syncResult = $p2p->syncWithPeers();
        $success    = $syncResult['chainReplaced']
            ? 'Consenso Nakamoto concluído: cadeia local atualizada para altura #' . $syncResult['newHeight'] . '.'
            : 'Sincronização concluída. Cadeia local já está na maior cadeia válida (altura #' . $syncResult['newHeight'] . ').';
    }

    $networkInfo = $blockchain->getNetworkInfo();
    $peers       = $p2p->getPeers();

    View::render('network.view.php', compact(
        'publicHash',
        'networkInfo',
        'peers',
        'syncResult',
        'error',
        'success'
    ));
});

$router->add('GET', '/login', function () use ($publicHash) {
    if ($publicHash) {
        header('Location: /wallet');
        exit;
    }

    if (isset($_GET['new'])) {
        $generatedKeys = Wallet::generateKeyPair();
        View::render('login.view.php', [
            'publicHash'    => null,
            'generatedKeys' => $generatedKeys,
            'error'         => '',
        ]);
    } else {
        View::render('login.view.php', [
            'publicHash'    => null,
            'generatedKeys' => null,
            'error'         => '',
        ]);
    }
});

$router->add('POST', '/login', function () use ($wallet, $publicHash) {
    if ($publicHash) {
        header('Location: /wallet');
        exit;
    }

    $privateKey = (string) ($_POST['private_key'] ?? '');
    $keys       = $wallet->authenticate($privateKey);

    if ($keys) {
        $_SESSION['wallet']      = $keys;
        $_SESSION['public_hash'] = $keys['address'];
        header('Location: /wallet');
        exit;
    }

    View::render('login.view.php', [
        'publicHash'    => null,
        'generatedKeys' => null,
        'error'         => 'Chave privada inválida. Informe uma chave Ed25519 válida (64 caracteres hexadecimais).',
    ]);
});

$router->add('GET', '/new-wallet', function () use ($publicHash) {
    if ($publicHash) {
        header('Location: /wallet');
        exit;
    }

    View::render('new-wallet.view.php', [
        'publicHash' => null,
    ]);
});

$router->add('GET', '/generate-keys', function () use ($publicHash) {
    if ($publicHash) {
        header('Location: /wallet');
        exit;
    }

    $keys = Wallet::generateKeyPair();
    View::render('login.view.php', [
        'publicHash'    => null,
        'generatedKeys' => $keys,
        'error'         => '',
    ]);
});

$router->add('GET', '/import', function () use ($publicHash) {
    if ($publicHash) {
        header('Location: /wallet');
        exit;
    }
    View::render('import.view.php', ['publicHash' => null, 'error' => '']);
});

$router->add('POST', '/import', function () use ($wallet, $publicHash) {
    if ($publicHash) {
        header('Location: /wallet');
        exit;
    }

    $error = '';
    if (isset($_FILES['wallet_file']) && $_FILES['wallet_file']['error'] === UPLOAD_ERR_OK) {
        $content = file_get_contents($_FILES['wallet_file']['tmp_name']);
        $data    = json_decode($content ?: '', true);

        if (is_array($data)) {
            $keys = $wallet->validateKeystore($data);
            if ($keys) {
                $_SESSION['wallet']      = $keys;
                $_SESSION['public_hash'] = $keys['address'];
                header('Location: /wallet');
                exit;
            }
            $error = 'Arquivo de carteira inválido: chave privada Ed25519 não confere com a chave pública/endereço.';
        } else {
            $error = 'JSON inválido no arquivo enviado.';
        }
    } else {
        $error = 'Erro ao enviar o arquivo da carteira.';
    }

    View::render('import.view.php', ['publicHash' => null, 'error' => $error]);
});

$router->add('GET', '/logout', function () {
    $_SESSION = [];
    session_destroy();
    header('Location: /');
    exit;
});

$router->add('GET', '/about', function () use ($blockchain, $publicHash) {
    View::render('about.view.php', [
        'publicHash'  => $publicHash,
        'networkInfo' => $blockchain->getNetworkInfo(),
        'title'       => 'Arquitetura - Chestercoin (CHC)',
    ]);
});

// ============================================================================
// P2P & PUBLIC REST API ROUTES
// ============================================================================

$router->add('GET', '/api/info', function () use ($blockchain, $p2p, $jsonResponse) {
    $info          = $blockchain->getNetworkInfo();
    $info['peers'] = $p2p->getPeers();
    $jsonResponse($info);
});

$router->add('GET', '/api/blocks', function () use ($blockchain, $jsonResponse) {
    $chain = $blockchain->getChain();
    $jsonResponse([
        'height' => count($chain) - 1,
        'length' => count($chain),
        'chain'  => $chain,
    ]);
});

$router->add('POST', '/api/blocks', function () use ($blockchain, $p2p, $readJsonBody, $jsonResponse) {
    $body      = $readJsonBody();
    $blockData = $body['block'] ?? $body;

    if (! is_array($blockData) || ! isset($blockData['index'], $blockData['hash'])) {
        $jsonResponse(['ok' => false, 'error' => 'Payload de bloco inválido.'], 400);
        return;
    }

    $res = $blockchain->receiveBlock($blockData);
    if ($res['status'] === 'needs_sync') {
        $sync = $p2p->syncWithPeers();
        $jsonResponse(['ok' => $sync['chainReplaced'], 'status' => 'synced', 'sync' => $sync]);
        return;
    }

    if ($res['ok'] && ($_GET['propagate'] ?? '1') !== '0') {
        $p2p->broadcastBlock($blockData);
    }

    $jsonResponse($res, $res['ok'] ? 201 : 400);
});

$router->add('GET', '/api/mempool', function () use ($blockchain, $jsonResponse) {
    $mempool = $blockchain->getMempool();
    $jsonResponse([
        'count'   => count($mempool),
        'mempool' => $mempool,
    ]);
});

$router->add('GET', '/api/balance', function () use ($wallet, $jsonResponse) {
    $address = trim((string) ($_GET['address'] ?? ''));
    if (! Crypto::isValidAddress($address)) {
        $jsonResponse(['ok' => false, 'error' => 'Endereço CHC inválido.'], 400);
        return;
    }

    $jsonResponse([
        'ok'               => true,
        'address'          => $address,
        'balance'          => $wallet->getBalance($address),
        'pendingBalance'   => $wallet->getPendingBalance($address),
        'spendableBalance' => $wallet->getSpendableBalance($address),
        'nonce'            => $wallet->getNonce($address),
        'pendingNonce'     => $wallet->getPendingNonce($address),
    ]);
});

$router->add('POST', '/api/transactions', function () use ($blockchain, $p2p, $readJsonBody, $jsonResponse) {
    $body   = $readJsonBody();
    $txData = $body['transaction'] ?? $body;

    if (! is_array($txData)) {
        $jsonResponse(['ok' => false, 'error' => 'Payload de transação inválido.'], 400);
        return;
    }

    $tx  = Transaction::fromArray($txData);
    $res = $blockchain->addTransaction($tx);

    if ($res['ok'] && ($_GET['propagate'] ?? '1') !== '0') {
        $p2p->broadcastTransaction($res['transaction']);
    }

    $jsonResponse($res, $res['ok'] ? 201 : 400);
});

$router->add('POST', '/api/mine', function () use ($blockchain, $p2p, $readJsonBody, $jsonResponse) {
    $body         = $readJsonBody();
    $minerAddress = trim((string) ($body['miner_address'] ?? $body['address'] ?? ''));
    $res          = $blockchain->mineBlock($minerAddress);

    if ($res['ok']) {
        $res['broadcast'] = $p2p->broadcastBlock($res['block']);
    }

    $jsonResponse($res, $res['ok'] ? 201 : 400);
});

$router->add('GET', '/api/peers', function () use ($p2p, $jsonResponse) {
    $jsonResponse(['peers' => $p2p->getPeers()]);
});

$router->add('POST', '/api/peers', function () use ($p2p, $readJsonBody, $jsonResponse) {
    $body    = $readJsonBody();
    $peerUrl = trim((string) ($body['peer'] ?? $body['url'] ?? ''));
    $res     = $p2p->addPeer($peerUrl);
    $jsonResponse($res, $res['ok'] ? 201 : 400);
});

$router->add('POST', '/api/sync', function () use ($p2p, $jsonResponse) {
    $jsonResponse($p2p->syncWithPeers());
});

$router->dispatch();
