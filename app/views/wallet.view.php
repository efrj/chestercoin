<?php $title = "Minha Carteira - Chestercoin (CHC)"; ?>

<div class="container py-4">
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php elseif (! empty($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Wallet Information Section -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-gradient text-center py-3" style="background: linear-gradient(135deg, var(--chc-gold), var(--chc-orange));">
                    <h4 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-wallet me-2"></i>
                        Sua Carteira Ed25519
                    </h4>
                </div>
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <div class="balance-display p-3 rounded-3 mb-2" style="background: linear-gradient(135deg, var(--chc-turquoise), #20c997);">
                            <h2 class="text-white mb-0 fw-bold"><?= number_format((float) $balance, 4, ',', '.') ?> CHC</h2>
                            <small class="text-white opacity-75">Saldo Confirmado na Blockchain</small>
                        </div>
                        <div class="d-flex justify-content-around small text-muted mt-2">
                            <span>Disponível p/ gastar: <strong><?= number_format((float) $spendableBalance, 4, ',', '.') ?> CHC</strong></span>
                            <span>Nonce: <strong><?= (int) $nonce ?></strong> (próximo: <?= (int) $pendingNonce ?>)</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted small">ENDEREÇO CHC (COM CHECKSUM)</label>
                        <div class="input-group">
                            <input type="text" class="form-control bg-light border-0 font-monospace"
                                   value="<?= htmlspecialchars($publicHash) ?>"
                                   readonly id="publicHashInput">
                            <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('publicHashInput', this)">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-muted small">CHAVE PÚBLICA Ed25519</label>
                        <div class="input-group">
                            <input type="text" class="form-control bg-light border-0 font-monospace small"
                                   value="<?= htmlspecialchars($publicKey) ?>"
                                   readonly id="publicKeyInput">
                            <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('publicKeyInput', this)">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="/mine" class="btn btn-chc-gold btn-lg">
                            <i class="fas fa-hammer me-2"></i>Minerar CHC para esta Carteira
                        </a>
                        <a href="/wallet?export=1" class="btn btn-chc-turquoise">
                            <i class="fas fa-download me-2"></i>Exportar Keystore (.json)
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Send Coins Section -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-gradient text-center py-3" style="background: linear-gradient(135deg, var(--chc-orange), #ff6b35);">
                    <h4 class="mb-0 fw-bold text-white">
                        <i class="fas fa-paper-plane me-2"></i>
                        Enviar CHC (Assinatura Ed25519)
                    </h4>
                </div>
                <div class="card-body p-4">
                    <form method="post">
                        <div class="mb-3">
                            <label for="to_hash" class="form-label fw-bold">
                                <i class="fas fa-user me-1"></i> Endereço CHC de Destino
                            </label>
                            <input type="text" class="form-control form-control-lg border-2 font-monospace"
                                   id="to_hash" name="to_hash"
                                   placeholder="CHC..."
                                   required>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-7">
                                <label for="amount" class="form-label fw-bold">
                                    <i class="fas fa-coins me-1"></i> Quantia (CHC)
                                </label>
                                <div class="input-group input-group-lg">
                                    <input type="number" step="0.0001" min="0.0001"
                                           class="form-control border-2"
                                           id="amount" name="amount"
                                           placeholder="0.0000"
                                           required>
                                    <span class="input-group-text bg-light">CHC</span>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label for="fee" class="form-label fw-bold">
                                    <i class="fas fa-gas-pump me-1"></i> Taxa do Minerador
                                </label>
                                <div class="input-group input-group-lg">
                                    <input type="number" step="0.001" min="<?= CHC_MIN_TX_FEE ?>"
                                           class="form-control border-2"
                                           id="fee" name="fee"
                                           value="<?= CHC_MIN_TX_FEE ?>"
                                           required>
                                    <span class="input-group-text bg-light">CHC</span>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border small mb-4">
                            <i class="fas fa-lock text-success me-1"></i>
                            A transação será assinada digitalmente com sua chave privada Ed25519, incluída na <strong>Mempool</strong>
                            e confirmada assim que o próximo bloco for minerado.
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-chc-orange btn-lg">
                                <i class="fas fa-signature me-2"></i>Assinar &amp; Enviar para Mempool
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction History Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient py-3" style="background: linear-gradient(135deg, var(--chc-gold), var(--chc-turquoise));">
                    <h4 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-history me-2"></i>
                        Histórico de Transações (Confirmadas &amp; Mempool)
                    </h4>
                </div>
                <div class="card-body p-4">
                    <?php
                    $dateFilter = $_GET['date_filter'] ?? '';
                    $filtered   = Transaction::filterTransactions($transactions, null, $dateFilter);
                    $page       = max(1, (int) ($_GET['txpage'] ?? 1));
                    $paginated  = Transaction::paginateArray($filtered, $page, 6);
                    ?>
                    <?php if (! empty($paginated['data'])): ?>
                        <?php foreach ($paginated['data'] as $t):
                            $isReceived = $t['to'] === $publicHash;
                            $isCoinbase = ($t['type'] ?? '') === 'coinbase';
                            $isPending  = ($t['status'] ?? '') === 'pending';
                        ?>
                            <div class="transaction-card mb-3 p-3 rounded-3 border <?= $isPending ? 'border-info bg-light' : ($isReceived ? 'border-success bg-light-success' : 'border-warning bg-light-warning') ?>">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <div class="mb-1">
                                            <strong class="<?= $isReceived ? 'text-success' : 'text-warning' ?>">
                                                <?= $isCoinbase ? 'MINERAÇÃO (COINBASE)' : ($isReceived ? 'RECEBIDO' : 'ENVIADO') ?>
                                            </strong>
                                            <?php if ($isPending): ?>
                                                <span class="badge bg-info text-dark ms-2">MEMPOOL (PENDENTE)</span>
                                            <?php else: ?>
                                                <span class="badge bg-success ms-2">BLOCO #<?= (int) ($t['blockHeight'] ?? 0) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted font-monospace">
                                            <strong>TX:</strong> <?= htmlspecialchars(substr($t['id'], 0, 22)) ?>...
                                        </div>
                                        <div class="small text-muted font-monospace">
                                            <strong>De:</strong> <?= $isCoinbase ? 'COINBASE' : htmlspecialchars(substr($t['from'], 0, 20)) . '...' ?>
                                            &rarr;
                                            <strong>Para:</strong> <?= htmlspecialchars(substr($t['to'], 0, 20)) ?>...
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-md-center mt-2 mt-md-0">
                                        <h5 class="mb-0 fw-bold <?= $isReceived ? 'text-success' : 'text-warning' ?>">
                                            <?= $isReceived ? '+' : '-' ?><?= number_format((float) $t['amount'], 4) ?> CHC
                                        </h5>
                                        <?php if (! $isCoinbase): ?>
                                            <small class="text-muted">Taxa: <?= $t['fee'] ?> CHC</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-3 text-md-end mt-2 mt-md-0">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?= date('d/m/Y H:i:s', (int) ($t['timestamp'] ?? 0)) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Nenhuma transação nesta carteira</h5>
                            <p class="text-muted">Minere um bloco ou receba CHC de outro endereço para começar.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.bg-light-success { background-color: rgba(25, 135, 84, 0.08) !important; }
.bg-light-warning { background-color: rgba(255, 193, 7, 0.08) !important; }
</style>

<script>
function copyToClipboard(elementId, btn) {
    const element = document.getElementById(elementId);
    navigator.clipboard.writeText(element.value);
    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i>';
    btn.classList.add('btn-success');
    btn.classList.remove('btn-outline-secondary');
    setTimeout(() => {
        btn.innerHTML = originalHTML;
        btn.classList.remove('btn-success');
        btn.classList.add('btn-outline-secondary');
    }, 1800);
}
</script>
