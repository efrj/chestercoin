<?php $title = "Importar Keystore - Chestercoin (CHC)"; ?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-gradient-primary text-white p-4">
                <h2 class="card-title mb-0 text-center">
                    <i class="fas fa-file-import me-2"></i>
                    Importar Keystore (.json)
                </h2>
            </div>
            <div class="card-body p-4">
                <?php if (! empty($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="text-center mb-4">
                    <i class="fas fa-wallet fa-3x text-primary mb-3"></i>
                    <p class="lead text-muted">
                        Importe seu arquivo keystore Ed25519 (.json) exportado anteriormente.
                    </p>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <div class="mb-4">
                        <label for="wallet_file" class="form-label fw-bold">
                            <i class="fas fa-file-code me-2"></i>Arquivo Keystore (.json)
                        </label>
                        <input type="file"
                               class="form-control form-control-lg"
                               name="wallet_file"
                               id="wallet_file"
                               accept=".json"
                               required>
                        <small class="text-muted mt-2 d-block">
                            A integridade criptográfica (chave privada &rarr; chave pública &rarr; endereço CHC) é verificada automaticamente.
                        </small>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-chc-gold btn-lg">
                            <i class="fas fa-file-import me-2"></i>Verificar &amp; Importar
                        </button>
                        <a href="/" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Voltar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
