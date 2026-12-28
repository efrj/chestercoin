<?php $title = "Nova Carteira Ed25519 - Chestercoin (CHC)"; ?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card bg-light border-0 shadow-sm">
                <div class="card-body p-5 text-center">
                    <div class="mb-4">
                        <i class="fas fa-shield-alt fa-4x" style="color: var(--chc-gold)"></i>
                    </div>

                    <h1 class="display-5 mb-3">Crie sua Carteira Ed25519</h1>
                    <p class="lead mb-4">
                        Auto-custódia real: gere um par de chaves assimétricas Ed25519 e um endereço <code>CHC...</code> com checksum.
                    </p>

                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="p-3">
                                <i class="fas fa-key fa-2x mb-3" style="color: var(--chc-gold)"></i>
                                <h3 class="h5">Ed25519 Real</h3>
                                <p class="text-muted small">Assinaturas digitais verificadas em toda a rede com libsodium.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3">
                                <i class="fas fa-user-lock fa-2x mb-3" style="color: var(--chc-gold)"></i>
                                <h3 class="h5">Sem Custódia</h3>
                                <p class="text-muted small">Sua chave privada nunca é gravada no disco do servidor.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3">
                                <i class="fas fa-hammer fa-2x mb-3" style="color: var(--chc-gold)"></i>
                                <h3 class="h5">Escassez Real</h3>
                                <p class="text-muted small">Saldo inicial 0 CHC. Obtenha moedas minerando ou recebendo transferências.</p>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 col-lg-8 mx-auto">
                        <a href="/generate-keys" class="btn btn-lg btn-chc-gold fw-bold">
                            <i class="fas fa-plus-circle me-2"></i>Gerar Par de Chaves Ed25519
                        </a>
                        <a href="/import" class="btn btn-outline-secondary">
                            Já tem um arquivo keystore? Importar (.json)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
