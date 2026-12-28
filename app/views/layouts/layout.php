<?php
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Chestercoin (CHC) - Blockchain Layer 1') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="/assets/css/styles.css" rel="stylesheet">
    <script src="/assets/js/chc-crypto.js"></script>
    <script src="/assets/js/chc-wallet.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-chc fixed-top">
    <div class="container">
        <a class="navbar-brand" href="/">
            <img src="/assets/img/logo.png" alt="Chestercoin Logo" height="52">
            <span class="brand-text">Chestercoin</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center">
                <li class="nav-item">
                    <a class="nav-link <?= $currentUri === '/' ? 'active' : '' ?>" href="/">
                        <i class="fas fa-cubes me-1"></i> Explorer
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentUri === '/mine' ? 'active' : '' ?>" href="/mine">
                        <i class="fas fa-hammer me-1"></i> Minerar
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentUri === '/network' ? 'active' : '' ?>" href="/network">
                        <i class="fas fa-network-wired me-1"></i> Rede P2P
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentUri === '/erc20' ? 'active' : '' ?>" href="/erc20">
                        <i class="fab fa-ethereum me-1"></i> ERC-20
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentUri === '/about' ? 'active' : '' ?>" href="/about">
                        <i class="fas fa-info-circle me-1"></i> Arquitetura
                    </a>
                </li>

                <!-- Guest links -->
                <li class="nav-item" data-chc-auth="guest">
                    <a class="nav-link <?= $currentUri === '/login' ? 'active' : '' ?>" href="/login">
                        <i class="fas fa-sign-in-alt me-1"></i> Login
                    </a>
                </li>
                <li class="nav-item" data-chc-auth="guest">
                    <a class="nav-link <?= $currentUri === '/new-wallet' ? 'active' : '' ?>" href="/new-wallet">
                        <i class="fas fa-wallet me-1"></i> Nova Carteira
                    </a>
                </li>
                <li class="nav-item" data-chc-auth="guest">
                    <a class="nav-link <?= $currentUri === '/import' ? 'active' : '' ?>" href="/import">
                        <i class="fas fa-file-import me-1"></i> Importar
                    </a>
                </li>

                <!-- Unlocked browser wallet dropdown -->
                <li class="nav-item dropdown profile-dropdown" data-chc-auth="user" style="display:none;">
                    <a class="nav-link d-flex align-items-center" href="#" id="navbarDropdown" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="profile-icon">
                            <i class="fas fa-coins"></i>
                        </span>
                        <span>Minha Carteira</span>
                        <i class="fas fa-chevron-down ms-2"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                        <li>
                            <a class="dropdown-item" href="/wallet">
                                <i class="fas fa-wallet me-2"></i> Saldo &amp; Transferir
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="/mine">
                                <i class="fas fa-hammer me-2"></i> Minerar CHC
                            </a>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="CHCWallet.exportKeystoreDownload()">
                                <i class="fas fa-file-export me-2"></i> Exportar Keystore (.json)
                            </button>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <button type="button" class="dropdown-item text-danger" onclick="CHCWallet.logout()">
                                <i class="fas fa-sign-out-alt me-2"></i> Bloquear / Sair
                            </button>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar-chc');
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});
</script>

<div class="container py-5 mt-5">
    <?= $content ?>
</div>

<footer class="footer mt-auto py-5">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12 text-center">
                <a class="logo-footer" href="/">
                    <img src="/assets/img/logo.png" alt="Chestercoin" height="60" class="mb-3">
                </a>
                <p class="text-muted mb-0">
                    Chestercoin (CHC) &bull; PHP <?= PHP_VERSION ?> &bull; SQLite WAL &bull; Assinatura Ed25519 100% no Navegador &bull; ERC-20 Oficial
                </p>
            </div>
        </div>
        <hr class="footer-divider">
        <div class="footer-bottom">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="footerlicense">
                        &copy; Projeto Chestercoin <?= date('Y') ?> &bull; Licença MIT
                    </div>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="/api/info" class="text-decoration-none me-3">API JSON (/api/info)</a>
                    <a href="/erc20" class="text-decoration-none me-3">ERC-20 / MetaMask</a>
                    <a href="/network" class="text-decoration-none">Rede P2P</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
