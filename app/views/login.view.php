<?php $title = "Login - Chestercoin (CHC)"; ?>

<style>
.card { border-radius: 15px; }
.form-control:focus {
    border-color: var(--chc-gold);
    box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
}
</style>

<?php if (isset($generatedKeys) && $generatedKeys): ?>
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success text-white py-3">
                    <h4 class="mb-0"><i class="fas fa-key me-2"></i>Carteira Ed25519 Gerada com Sucesso!</h4>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-warning">
                        <strong><i class="fas fa-exclamation-triangle me-1"></i> Auto-custódia Real:</strong>
                        O servidor <strong>NÃO</strong> salva sua chave privada. Se você perdê-la, ninguém poderá recuperar seus CHC.
                        Novas carteiras iniciam com <strong>0 CHC</strong> — minere um bloco ou receba de outro endereço.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">SEU ENDEREÇO CHC (PÚBLICO)</label>
                        <input type="text" class="form-control font-monospace bg-light" readonly
                               value="<?= htmlspecialchars($generatedKeys['address']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">CHAVE PÚBLICA Ed25519</label>
                        <input type="text" class="form-control font-monospace bg-light small" readonly
                               value="<?= htmlspecialchars($generatedKeys['publicKey']) ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-danger">CHAVE PRIVADA Ed25519 (SEGREDO — GUARDE EM LOCAL SEGURO)</label>
                        <input type="text" class="form-control font-monospace border-danger" readonly
                               value="<?= htmlspecialchars($generatedKeys['privateKey']) ?>">
                    </div>

                    <form method="post" action="/login" class="d-grid gap-2">
                        <input type="hidden" name="private_key" value="<?= htmlspecialchars($generatedKeys['privateKey']) ?>">
                        <button type="submit" class="btn btn-chc-gold btn-lg fw-bold">
                            <i class="fas fa-wallet me-2"></i>Acessar esta Carteira Agora
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <div class="logo-wrapper mb-3">
                            <img src="/assets/img/logo.png" alt="Chestercoin Logo" height="80" class="logo-img">
                        </div>
                        <h2 class="fw-bold" style="color: var(--chc-gold)">Login com Chave Privada</h2>
                        <p class="text-muted small">Autenticação criptográfica Ed25519 sem banco de dados</p>
                    </div>

                    <?php if (! empty($error)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-4">
                            <label for="private_key" class="form-label fw-bold">Chave Privada Ed25519 (64 hex)</label>
                            <input type="password"
                                   name="private_key"
                                   id="private_key"
                                   class="form-control form-control-lg border-2 font-monospace"
                                   placeholder="Cole sua chave privada de 64 caracteres hex"
                                   required>
                            <div class="form-text text-muted">
                                Seu endereço CHC e chave pública são derivados matematicamente a partir desta chave.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-chc-gold btn-lg w-100 mb-3">
                            Entrar na Carteira
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <p class="text-muted mb-3">Ainda não tem uma carteira?</p>
                        <a href="/new-wallet" class="btn btn-chc-turquoise w-100">
                            Criar Nova Carteira Ed25519
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
