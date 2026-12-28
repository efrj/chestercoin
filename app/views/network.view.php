<?php $title = "Rede P2P & Consenso - Chestercoin (CHC)"; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-1"><i class="fas fa-network-wired text-info me-2"></i>Rede P2P &amp; Consenso Nakamoto</h1>
            <p class="text-muted mb-0">Conecte outros nós Chestercoin, propague blocos/transações e sincronize pela cadeia válida com maior trabalho acumulado.</p>
        </div>
        <span class="badge bg-dark fs-6 px-3 py-2">Nó: <?= htmlspecialchars($networkInfo['nodeId']) ?></span>
    </div>

    <?php if (! empty($error)): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (! empty($success)): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="mb-0"><i class="fas fa-shield-alt me-2 text-success"></i>Integridade do Nó Local</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Status da Cadeia</span>
                            <?php if ($networkInfo['chainValid']): ?>
                                <span class="badge bg-success">VÁLIDA</span>
                            <?php else: ?>
                                <span class="badge bg-danger">INVÁLIDA</span>
                            <?php endif; ?>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Altura da Cadeia</span>
                            <strong>#<?= (int) $networkInfo['height'] ?></strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Trabalho Acumulado (PoW)</span>
                            <strong><?= number_format((int) $networkInfo['cumulativeWork']) ?></strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Último Hash</span>
                            <span class="font-monospace small"><?= htmlspecialchars(substr($networkInfo['latestHash'], 0, 16)) ?>...</span>
                        </li>
                    </ul>
                    <form method="post" class="d-grid">
                        <input type="hidden" name="action" value="sync">
                        <button type="submit" class="btn btn-chc-turquoise btn-lg">
                            <i class="fas fa-sync-alt me-2"></i>Sincronizar com Peers (Consenso)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light py-3">
                    <h5 class="mb-0"><i class="fas fa-server me-2"></i>Peers Conectados (<?= count($peers) ?>)</h5>
                </div>
                <div class="card-body">
                    <form method="post" class="row g-2 mb-4">
                        <input type="hidden" name="action" value="add_peer">
                        <div class="col-md-8">
                            <input type="url" name="peer_url" class="form-control"
                                   placeholder="Ex: http://localhost:8081 ou http://node2:80" required>
                        </div>
                        <div class="col-md-4 d-grid">
                            <button type="submit" class="btn btn-chc-gold fw-bold">
                                <i class="fas fa-plus me-1"></i> Adicionar Peer
                            </button>
                        </div>
                    </form>

                    <?php if (empty($peers)): ?>
                        <p class="text-muted text-center py-3 mb-0">
                            Nenhum peer conectado ainda. Rode <code>docker compose up</code> para subir 2 nós conectados automaticamente!
                        </p>
                    <?php else: ?>
                        <ul class="list-group">
                            <?php foreach ($peers as $peer): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="font-monospace"><?= htmlspecialchars($peer) ?></span>
                                    <form method="post" class="mb-0">
                                        <input type="hidden" name="action" value="remove_peer">
                                        <input type="hidden" name="peer_url" value="<?= htmlspecialchars($peer) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remover</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if (! empty($syncResult) && ! empty($syncResult['peerResults'])): ?>
                        <hr>
                        <h6 class="fw-bold">Resultado da Última Sincronização:</h6>
                        <ul class="small mb-0">
                            <?php foreach ($syncResult['peerResults'] as $pUrl => $msg): ?>
                                <li><code><?= htmlspecialchars($pUrl) ?></code>: <?= htmlspecialchars($msg) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
