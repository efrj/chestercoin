<?php $title = "Minha Carteira - Chestercoin (CHC)"; ?>

<div class="container py-4">
    <!-- Locked state -->
    <div id="walletLockedCard" class="card border-0 shadow-sm text-center p-5 d-none">
        <i class="fas fa-lock fa-3x text-warning mb-3"></i>
        <h3 class="fw-bold">Nenhuma carteira desbloqueada neste navegador</h3>
        <p class="text-muted mb-4">
            Por segurança, sua chave privada Ed25519 fica <strong>100% no seu navegador</strong> e nunca é enviada ao servidor.
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="/login" class="btn btn-chc-gold"><i class="fas fa-key me-2"></i>Desbloquear com Chave Privada</a>
            <a href="/new-wallet" class="btn btn-chc-turquoise"><i class="fas fa-plus-circle me-2"></i>Criar Nova Carteira</a>
            <a href="/import" class="btn btn-outline-secondary"><i class="fas fa-file-import me-2"></i>Importar Keystore</a>
        </div>
    </div>

    <!-- Unlocked state -->
    <div id="walletUnlockedSection" class="d-none">
        <div id="walletAlert" class="alert d-none"></div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-gradient text-center py-3" style="background: linear-gradient(135deg, var(--chc-gold), var(--chc-orange));">
                        <h4 class="mb-0 fw-bold text-dark">
                            <i class="fas fa-shield-alt me-2"></i>Carteira Auto-Custodial (Navegador)
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <div class="balance-display p-3 rounded-3 mb-2" style="background: linear-gradient(135deg, var(--chc-turquoise), #20c997);">
                                <h2 class="text-white mb-0 fw-bold" id="wBalance">0.0000 CHC</h2>
                                <small class="text-white opacity-75">Saldo Confirmado na Blockchain (SQLite)</small>
                            </div>
                            <div class="d-flex justify-content-around small text-muted mt-2">
                                <span>Disponível: <strong id="wSpendable">0.0000 CHC</strong></span>
                                <span>Nonce: <strong id="wNonce">0</strong> (próximo: <span id="wPendingNonce">0</span>)</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">ENDEREÇO CHC (COM CHECKSUM)</label>
                            <div class="input-group">
                                <input type="text" class="form-control bg-light border-0 font-monospace" readonly id="wAddress">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyField('wAddress', this)">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small">CHAVE PÚBLICA Ed25519</label>
                            <div class="input-group">
                                <input type="text" class="form-control bg-light border-0 font-monospace small" readonly id="wPublicKey">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyField('wPublicKey', this)">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="/mine" class="btn btn-chc-gold btn-lg">
                                <i class="fas fa-hammer me-2"></i>Minerar CHC para esta Carteira
                            </a>
                            <button type="button" class="btn btn-chc-turquoise" onclick="CHCWallet.exportKeystoreDownload()">
                                <i class="fas fa-download me-2"></i>Exportar Keystore (.json) Localmente
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-gradient text-center py-3" style="background: linear-gradient(135deg, var(--chc-orange), #ff6b35);">
                        <h4 class="mb-0 fw-bold text-white">
                            <i class="fas fa-paper-plane me-2"></i>Enviar CHC (Assinatura 100% Local)
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <form id="sendTxForm">
                            <div class="mb-3">
                                <label for="to_hash" class="form-label fw-bold">Endereço CHC de Destino</label>
                                <input type="text" class="form-control form-control-lg border-2 font-monospace"
                                       id="to_hash" placeholder="CHC..." required>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-7">
                                    <label for="amount" class="form-label fw-bold">Quantia (CHC)</label>
                                    <div class="input-group input-group-lg">
                                        <input type="number" step="0.0001" min="0.0001" class="form-control border-2"
                                               id="amount" placeholder="0.0000" required>
                                        <span class="input-group-text bg-light">CHC</span>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <label for="fee" class="form-label fw-bold">Taxa do Minerador</label>
                                    <div class="input-group input-group-lg">
                                        <input type="number" step="0.001" min="<?= CHC_MIN_TX_FEE ?>" class="form-control border-2"
                                               id="fee" value="<?= CHC_MIN_TX_FEE ?>" required>
                                        <span class="input-group-text bg-light">CHC</span>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-light border small mb-4">
                                <i class="fas fa-lock text-success me-1"></i>
                                <strong>Zero-Trust:</strong> a assinatura Ed25519 é calculada localmente no seu navegador via
                                <code>chc-crypto.js</code>. Apenas a transação já assinada é enviada para <code>POST /api/transactions</code>.
                            </div>

                            <div class="d-grid">
                                <button type="submit" id="btnSendTx" class="btn btn-chc-orange btn-lg">
                                    <i class="fas fa-signature me-2"></i>Assinar no Navegador &amp; Transmitir
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaction History -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-gradient py-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, var(--chc-gold), var(--chc-turquoise));">
                        <h4 class="mb-0 fw-bold text-dark"><i class="fas fa-history me-2"></i>Histórico de Transações</h4>
                        <button type="button" class="btn btn-sm btn-dark" onclick="refreshWalletState()">
                            <i class="fas fa-sync-alt me-1"></i>Atualizar
                        </button>
                    </div>
                    <div class="card-body p-4" id="wTxList">
                        <p class="text-muted text-center py-4 mb-0">Carregando histórico on-chain...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyField(id, btn) {
    navigator.clipboard.writeText(document.getElementById(id).value);
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i>';
    btn.classList.add('btn-success');
    btn.classList.remove('btn-outline-secondary');
    setTimeout(() => {
        btn.innerHTML = orig;
        btn.classList.remove('btn-success');
        btn.classList.add('btn-outline-secondary');
    }, 1500);
}

function showWalletAlert(type, msg) {
    const el = document.getElementById('walletAlert');
    el.className = 'alert alert-' + type;
    el.textContent = msg;
}

async function refreshWalletState() {
    const w = CHCWallet.get();
    if (!w) return;

    const [balRes, txRes] = await Promise.all([
        fetch('/api/balance?address=' + encodeURIComponent(w.address)).then(r => r.json()),
        fetch('/api/transactions/address?address=' + encodeURIComponent(w.address)).then(r => r.json()),
    ]);

    if (balRes.ok) {
        document.getElementById('wBalance').textContent = Number(balRes.balance).toFixed(4) + ' CHC';
        document.getElementById('wSpendable').textContent = Number(balRes.spendableBalance).toFixed(4) + ' CHC';
        document.getElementById('wNonce').textContent = balRes.nonce;
        document.getElementById('wPendingNonce').textContent = balRes.pendingNonce;
    }

    const listEl = document.getElementById('wTxList');
    if (!txRes.ok || !txRes.transactions.length) {
        listEl.innerHTML = '<div class="text-center py-4 text-muted">Nenhuma transação ainda. Minere um bloco ou receba CHC!</div>';
        return;
    }

    listEl.innerHTML = txRes.transactions.map(t => {
        const isReceived = t.to === w.address;
        const isCoinbase = t.type === 'coinbase';
        const isPending = t.status === 'pending';
        const badge = isPending
            ? '<span class="badge bg-info text-dark ms-2">MEMPOOL (PENDENTE)</span>'
            : `<span class="badge bg-success ms-2">BLOCO #${t.blockHeight}</span>`;
        const label = isCoinbase ? 'MINERAÇÃO (COINBASE)' : (isReceived ? 'RECEBIDO' : 'ENVIADO');
        const dt = new Date(t.timestamp * 1000).toLocaleString('pt-BR');
        return `
            <div class="p-3 mb-3 rounded-3 border ${isPending ? 'border-info bg-light' : (isReceived ? 'border-success' : 'border-warning')}">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <strong class="${isReceived ? 'text-success' : 'text-warning'}">${label}</strong>${badge}
                        <div class="small text-muted font-monospace">TX: ${t.id.slice(0, 22)}...</div>
                        <div class="small text-muted font-monospace">${isCoinbase ? 'COINBASE' : t.from.slice(0, 18) + '...'} &rarr; ${t.to.slice(0, 18)}...</div>
                    </div>
                    <div class="col-md-3 text-md-center">
                        <h5 class="mb-0 fw-bold ${isReceived ? 'text-success' : 'text-warning'}">${isReceived ? '+' : '-'}${Number(t.amount).toFixed(4)} CHC</h5>
                        ${isCoinbase ? '' : `<small class="text-muted">Taxa: ${t.fee} CHC</small>`}
                    </div>
                    <div class="col-md-3 text-md-end small text-muted">${dt}</div>
                </div>
            </div>`;
    }).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    const w = CHCWallet.get();
    if (!w) {
        document.getElementById('walletLockedCard').classList.remove('d-none');
        return;
    }

    document.getElementById('walletUnlockedSection').classList.remove('d-none');
    document.getElementById('wAddress').value = w.address;
    document.getElementById('wPublicKey').value = w.publicKey;
    refreshWalletState();

    document.getElementById('sendTxForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btnSendTx');
        btn.disabled = true;
        try {
            const to = document.getElementById('to_hash').value.trim();
            const amount = parseFloat(document.getElementById('amount').value);
            const fee = parseFloat(document.getElementById('fee').value);
            const res = await CHCWallet.sendSignedTransfer(to, amount, fee);
            showWalletAlert('success', 'Transação assinada localmente com Ed25519 e enviada à Mempool! TX: ' + res.transaction.id.slice(0, 18) + '... Minere um bloco para confirmar.');
            document.getElementById('sendTxForm').reset();
            await refreshWalletState();
        } catch (err) {
            showWalletAlert('danger', err.message || 'Erro ao assinar/enviar transação.');
        } finally {
            btn.disabled = false;
        }
    });
});
</script>
