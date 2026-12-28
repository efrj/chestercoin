<?php $title = "Login / Gerar Carteira - Chestercoin (CHC)"; ?>

<?php if (($mode ?? 'login') === 'generate'): ?>
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success text-white py-3">
                    <h4 class="mb-0"><i class="fas fa-key me-2"></i>Carteira Ed25519 Gerada 100% no Navegador!</h4>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-warning">
                        <strong><i class="fas fa-shield-alt me-1"></i> Auto-Custódia Total (Client-Side):</strong>
                        Este par de chaves foi gerado <strong>localmente no seu navegador</strong>. O servidor nunca viu sua chave privada.
                        Novas carteiras iniciam com <strong>0 CHC</strong>.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">SEU ENDEREÇO CHC (PÚBLICO)</label>
                        <input type="text" id="genAddress" class="form-control font-monospace bg-light" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">CHAVE PÚBLICA Ed25519</label>
                        <input type="text" id="genPublicKey" class="form-control font-monospace bg-light small" readonly>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-danger">CHAVE PRIVADA Ed25519 (SEGREDO — GUARDE EM LOCAL SEGURO)</label>
                        <input type="text" id="genPrivateKey" class="form-control font-monospace border-danger" readonly>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="button" id="btnUseGenerated" class="btn btn-chc-gold btn-lg fw-bold">
                            <i class="fas fa-wallet me-2"></i>Desbloquear &amp; Acessar Carteira
                        </button>
                        <button type="button" id="btnDownloadGenerated" class="btn btn-outline-secondary">
                            <i class="fas fa-download me-2"></i>Baixar Backup Keystore (.json)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const keys = CHCCrypto.generateKeyPair();
        document.getElementById('genAddress').value = keys.address;
        document.getElementById('genPublicKey').value = keys.publicKey;
        document.getElementById('genPrivateKey').value = keys.privateKey;

        document.getElementById('btnUseGenerated').addEventListener('click', () => {
            CHCWallet.unlockWithPrivateKey(keys.privateKey);
            window.location.href = '/wallet';
        });

        document.getElementById('btnDownloadGenerated').addEventListener('click', () => {
            CHCWallet.unlockWithPrivateKey(keys.privateKey);
            CHCWallet.exportKeystoreDownload();
        });
    });
    </script>
<?php else: ?>
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <img src="/assets/img/logo.png" alt="Chestercoin Logo" height="80" class="mb-3">
                        <h2 class="fw-bold" style="color: var(--chc-gold)">Desbloquear Carteira</h2>
                        <p class="text-muted small">Autenticação 100% local no navegador — sua chave privada nunca sai deste dispositivo.</p>
                    </div>

                    <div id="loginError" class="alert alert-danger d-none"></div>

                    <form id="clientLoginForm">
                        <div class="mb-4">
                            <label for="private_key" class="form-label fw-bold">Chave Privada Ed25519 (64 hex)</label>
                            <input type="password" id="private_key" class="form-control form-control-lg border-2 font-monospace"
                                   placeholder="Cole sua chave privada de 64 caracteres hex" required>
                        </div>
                        <button type="submit" class="btn btn-chc-gold btn-lg w-100 mb-3">
                            <i class="fas fa-unlock me-2"></i>Desbloquear Localmente
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <p class="text-muted mb-3">Ainda não tem uma carteira?</p>
                        <a href="/new-wallet" class="btn btn-chc-turquoise w-100">Criar Nova Carteira Ed25519</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        if (CHCWallet.get()) {
            window.location.href = '/wallet';
            return;
        }
        document.getElementById('clientLoginForm').addEventListener('submit', (e) => {
            e.preventDefault();
            const errEl = document.getElementById('loginError');
            errEl.classList.add('d-none');
            try {
                const pk = document.getElementById('private_key').value.trim();
                CHCWallet.unlockWithPrivateKey(pk);
                window.location.href = '/wallet';
            } catch (err) {
                errEl.textContent = err.message || 'Chave privada inválida.';
                errEl.classList.remove('d-none');
            }
        });
    });
    </script>
<?php endif; ?>
