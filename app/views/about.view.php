<?php $title = "Arquitetura - Chestercoin (CHC)"; ?>

<div class="container">
    <div class="row align-items-center mb-5">
        <div class="col-md-4 text-center">
            <img src="/assets/img/logo.png" alt="Chestercoin Logo" class="img-fluid" style="max-width: 180px;">
        </div>
        <div class="col-md-8">
            <h1 class="display-4 fw-bold mb-3">Chestercoin (CHC)</h1>
            <p class="lead">
                De meme coin simulada a uma <strong>criptomoeda Layer 1 real</strong> em PHP 8 com criptografia assimétrica Ed25519,
                Proof-of-Work, Merkle Trees, Mempool, oferta limitada com Halving e Consenso Nakamoto em rede P2P.
            </p>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <i class="fas fa-key fa-2x text-warning mb-3"></i>
                    <h3 class="h5 fw-bold">Criptografia Ed25519</h3>
                    <p class="text-muted small mb-0">
                        Carteiras auto-custodiais usando <code>libsodium</code> (Ed25519). Endereços <code>CHC...</code> possuem checksum SHA-256 e
                        toda transação exige assinatura digital verificável e nonce anti-replay.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <i class="fas fa-cubes fa-2x text-warning mb-3"></i>
                    <h3 class="h5 fw-bold">Proof-of-Work &amp; Merkle Tree</h3>
                    <p class="text-muted small mb-0">
                        Blocos encadeados por double SHA-256 com Merkle Root real das transações, ajuste dinâmico de dificuldade
                        e validação completa de cadeia desde o Bloco Gênese determinístico.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <i class="fas fa-coins fa-2x text-warning mb-3"></i>
                    <h3 class="h5 fw-bold">Tokenomics Estilo Bitcoin</h3>
                    <p class="text-muted small mb-0">
                        Oferta máxima rígida de <strong>21.000.000 CHC</strong>, recompensa inicial de <strong>50 CHC</strong> por bloco,
                        halving a cada <strong><?= number_format((int) ($networkInfo['halvingInterval'] ?? CHC_HALVING_INTERVAL)) ?></strong> blocos
                        e taxas de transação pagas ao minerador.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3"><i class="fas fa-code me-2 text-info"></i>API REST &amp; Protocolo P2P</h4>
            <ul class="font-monospace small mb-0">
                <li><code>GET /api/info</code> &mdash; Métricas do nó, altura, supply, dificuldade e integridade</li>
                <li><code>GET /api/blocks</code> &mdash; Blockchain completa</li>
                <li><code>POST /api/blocks</code> &mdash; Recebe e valida blocos propagados por peers</li>
                <li><code>GET /api/mempool</code> &mdash; Transações pendentes aguardando mineração</li>
                <li><code>GET /api/balance?address=CHC...</code> &mdash; Saldo confirmado, disponível e nonce</li>
                <li><code>POST /api/transactions</code> &mdash; Submete transação assinada com Ed25519</li>
                <li><code>POST /api/mine</code> &mdash; Executa Proof-of-Work e propaga o bloco</li>
                <li><code>GET/POST /api/peers</code> &amp; <code>POST /api/sync</code> &mdash; Gestão de peers e Consenso Nakamoto</li>
            </ul>
        </div>
    </div>
</div>
