<?php $title = "Importar Keystore - Chestercoin (CHC)"; ?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-gradient-primary text-white p-4">
                <h2 class="card-title mb-0 text-center">
                    <i class="fas fa-file-import me-2"></i>Importar Keystore (.json) Localmente
                </h2>
            </div>
            <div class="card-body p-4">
                <div id="importError" class="alert alert-danger d-none"></div>

                <div class="text-center mb-4">
                    <i class="fas fa-shield-alt fa-3x text-primary mb-3"></i>
                    <p class="lead text-muted">
                        Seu arquivo <code>.json</code> é lido e validado <strong>100% no navegador</strong> — nunca é enviado ao servidor!
                    </p>
                </div>

                <form id="clientImportForm">
                    <div class="mb-4">
                        <label for="wallet_file" class="form-label fw-bold">Arquivo Keystore (.json)</label>
                        <input type="file" class="form-control form-control-lg" id="wallet_file" accept=".json" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-chc-gold btn-lg">
                            <i class="fas fa-unlock me-2"></i>Verificar &amp; Desbloquear Localmente
                        </button>
                        <a href="/" class="btn btn-outline-secondary">Voltar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('clientImportForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errEl = document.getElementById('importError');
        errEl.classList.add('d-none');
        const file = document.getElementById('wallet_file').files[0];
        if (!file) return;
        try {
            const text = await file.text();
            CHCWallet.unlockWithKeystoreJson(text);
            window.location.href = '/wallet';
        } catch (err) {
            errEl.textContent = err.message || 'Arquivo keystore inválido.';
            errEl.classList.remove('d-none');
        }
    });
});
</script>
