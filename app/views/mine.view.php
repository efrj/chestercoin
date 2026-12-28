<?php $title = "Mineração Proof-of-Work - Chestercoin (CHC)"; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-1"><i class="fas fa-hammer text-warning me-2"></i>Mineração Proof-of-Work</h1>
            <p class="text-muted mb-0">Resolva o desafio criptográfico SHA-256 duplo, valide a Mempool e receba a recompensa do bloco.</p>
        </div>
        <span class="badge bg-dark fs-6 px-3 py-2">Altura Atual: #<?= (int) $networkInfo['height'] ?></span>
    </div>

    <?php if (! empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (! empty($mineResult) && $mineResult['ok']): ?>
        <?php $b = $mineResult['block']; ?>
        <div class="alert alert-success shadow-sm">
            <h5 class="alert-heading fw-bold"><i class="fas fa-check-circle me-2"></i>Bloco #<?= (int) $b['index'] ?> minerado com sucesso!</h5>
            <div class="row small font-monospace mt-2">
                <div class="col-md-6"><strong>Hash:</strong> <?= htmlspecialchars($b['hash']) ?></div>
                <div class="col-md-6"><strong>Merkle Root:</strong> <?= htmlspecialchars($b['merkleRoot']) ?></div>
                <div class="col-md-3 mt-1"><strong>Nonce:</strong> <?= number_format((int) $b['nonce']) ?></div>
                <div class="col-md-3 mt-1"><strong>Tempo:</strong> <?= $mineResult['elapsed'] ?>s</div>
                <div class="col-md-3 mt-1"><strong>Recompensa Total:</strong> <?= $mineResult['reward'] ?> CHC</div>
                <div class="col-md-3 mt-1"><strong>Propagado:</strong> <?= (int) ($mineResult['broadcasted'] ?? 0) ?> peer(s)</div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="mb-0"><i class="fas fa-microchip me-2 text-warning"></i>Parâmetros do Próximo Bloco</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush mb-4">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Próximo Bloco</span>
                            <strong>#<?= (int) $networkInfo['height'] + 1 ?></strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Dificuldade PoW</span>
                            <strong><?= (int) $networkInfo['difficulty'] ?> zeros iniciais (hex)</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Subsídio do Bloco</span>
                            <strong class="text-success"><?= $networkInfo['currentReward'] ?> CHC</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Blocos até o Halving</span>
                            <strong><?= number_format((int) $networkInfo['blocksUntilHalving']) ?></strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Transações na Mempool</span>
                            <strong class="text-primary"><?= count($mempool) ?></strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Supply Circulante</span>
                            <strong><?= number_format((float) $networkInfo['circulatingSupply'], 2, ',', '.') ?> / 21.000.000 CHC</strong>
                        </li>
                    </ul>

                    <form method="post">
                        <div class="mb-3">
                            <label for="miner_address" class="form-label fw-bold">Endereço CHC do Minerador (Recompensa)</label>
                            <input type="text" class="form-control font-monospace" id="miner_address" name="miner_address"
                                   value="<?= htmlspecialchars($publicHash ?? '') ?>"
                                   placeholder="CHC..." required>
                            <div class="form-text">
                                <?php if ($publicHash): ?>
                                    Preenchido automaticamente com sua carteira conectada.
                                <?php else: ?>
                                    Cole qualquer endereço CHC válido ou <a href="/new-wallet">crie uma carteira</a>.
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-chc-gold btn-lg fw-bold">
                                <i class="fas fa-hammer me-2"></i>Minerar Novo Bloco (PoW)
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-light py-3">
                    <h5 class="mb-0"><i class="fas fa-list-ul me-2"></i>Mempool Atual (<?= count($mempool) ?> pendentes)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($mempool)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                            <p class="mb-0">Mempool vazia. Minerar agora criará um bloco com a transação Coinbase (<?= $networkInfo['currentReward'] ?> CHC).</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>De</th>
                                        <th>Para</th>
                                        <th>Valor</th>
                                        <th>Taxa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mempool as $tx): ?>
                                        <tr class="font-monospace small">
                                            <td><?= htmlspecialchars(substr($tx['from'], 0, 12)) ?>...</td>
                                            <td><?= htmlspecialchars(substr($tx['to'], 0, 12)) ?>...</td>
                                            <td class="fw-bold"><?= number_format((float) $tx['amount'], 4) ?> CHC</td>
                                            <td class="text-success"><?= $tx['fee'] ?> CHC</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <hr>
                    <h6 class="fw-bold text-muted mb-2">Dica: Mineração via Terminal (CLI)</h6>
                    <pre class="bg-dark text-light p-3 rounded small mb-0"><code>php bin/miner.php <?= htmlspecialchars($publicHash ?: 'SEU_ENDERECO_CHC') ?> 5</code></pre>
                </div>
            </div>
        </div>
    </div>
</div>
