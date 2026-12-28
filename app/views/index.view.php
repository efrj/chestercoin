<?php $title = "Chestercoin (CHC) | Blockchain Explorer"; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Hero Section -->
<div class="hero-section mb-5">
    <div class="hero-background">
        <div class="container">
            <div class="row align-items-center justify-content-center g-4 py-5">
                <div class="col-lg-4 text-center">
                    <div class="logo-container">
                        <div class="logo-wrapper position-relative mx-auto">
                            <img src="/assets/img/logo.png" alt="Logo Chestercoin" class="hero-logo">
                            <div class="logo-glow"></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8 text-center text-lg-start">
                    <h1 class="hero-title">
                        <span class="gradient-text">Chestercoin</span>
                        <span class="currency-badge">CHC</span>
                    </h1>
                    <p class="hero-subtitle">Criptomoeda Layer 1 com Proof-of-Work, Ed25519 e Rede P2P</p>
                    <div class="hero-description">
                        <p class="lead">
                            Blockchain real com assinaturas digitais Ed25519, Merkle Trees, mineração Proof-of-Work,
                            halving e oferta máxima limitada a <strong><?= number_format($networkInfo['maxSupply'], 0, ',', '.') ?> CHC</strong>.
                        </p>
                        <p class="hero-tagline">
                            <?php if ($networkInfo['chainValid']): ?>
                                <span class="badge bg-success me-2"><i class="fas fa-shield-alt me-1"></i> Cadeia Íntegra</span>
                            <?php else: ?>
                                <span class="badge bg-danger me-2"><i class="fas fa-exclamation-triangle me-1"></i> Cadeia Inválida</span>
                            <?php endif; ?>
                            <span class="badge bg-dark me-2">Nó: <?= htmlspecialchars($networkInfo['nodeId']) ?></span>
                            <span class="badge bg-info text-dark">Peers: <?= count($peers) ?></span>
                        </p>
                    </div>
                    <div class="hero-actions mt-4">
                        <a href="/new-wallet" class="btn btn-hero-primary me-2 mb-2">
                            <i class="fas fa-wallet me-2"></i>Criar Carteira
                        </a>
                        <a href="/mine" class="btn btn-hero-secondary me-2 mb-2">
                            <i class="fas fa-hammer me-2"></i>Minerar Bloco
                        </a>
                        <a href="/network" class="btn btn-outline-light mb-2">
                            <i class="fas fa-network-wired me-2"></i>Rede P2P
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Network & Tokenomics Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-primary">
                <i class="fas fa-cubes"></i>
            </div>
            <div class="stat-content">
                <h3 class="stat-number">#<?= number_format($networkInfo['height']) ?></h3>
                <p class="stat-label">Altura da Blockchain (<?= $networkInfo['blocksCount'] ?> blocos)</p>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-success">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-content">
                <h3 class="stat-number"><?= number_format($networkInfo['circulatingSupply'], 2, ',', '.') ?></h3>
                <p class="stat-label">Supply Circulante / 21M CHC</p>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-warning">
                <i class="fas fa-microchip"></i>
            </div>
            <div class="stat-content">
                <h3 class="stat-number"><?= $networkInfo['difficulty'] ?> zeros</h3>
                <p class="stat-label">Dificuldade PoW &bull; Recompensa: <?= $networkInfo['currentReward'] ?> CHC</p>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-info">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div class="stat-content">
                <h3 class="stat-number"><?= $networkInfo['mempoolCount'] ?></h3>
                <p class="stat-label">Pendentes na Mempool</p>
            </div>
        </div>
    </div>
</div>

<!-- Latest Blocks Explorer -->
<div class="card border-0 shadow-sm mb-5">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
        <h5 class="mb-0"><i class="fas fa-cubes me-2 text-warning"></i>Últimos Blocos Minerados</h5>
        <a href="/mine" class="btn btn-sm btn-warning fw-bold">
            <i class="fas fa-hammer me-1"></i> Minerar Próximo Bloco
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Bloco</th>
                        <th>Hash</th>
                        <th>Merkle Root</th>
                        <th>Transações</th>
                        <th>Nonce / Dif.</th>
                        <th>Horário</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latestBlocks as $blk): ?>
                        <tr>
                            <td>
                                <span class="badge <?= $blk['index'] === 0 ? 'bg-secondary' : 'bg-primary' ?>">
                                    #<?= (int) $blk['index'] ?>
                                </span>
                                <?php if ($blk['index'] === 0): ?>
                                    <small class="text-muted d-block">Genesis</small>
                                <?php endif; ?>
                            </td>
                            <td class="font-monospace small">
                                <span title="<?= htmlspecialchars($blk['hash']) ?>">
                                    <?= htmlspecialchars(substr($blk['hash'], 0, 18)) ?>...
                                </span>
                            </td>
                            <td class="font-monospace small text-muted">
                                <span title="<?= htmlspecialchars($blk['merkleRoot']) ?>">
                                    <?= htmlspecialchars(substr($blk['merkleRoot'], 0, 14)) ?>...
                                </span>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= count($blk['transactions'] ?? []) ?> tx</span></td>
                            <td class="small">
                                Nonce: <strong><?= number_format((int) $blk['nonce']) ?></strong>
                                <span class="text-muted">(dif <?= (int) $blk['difficulty'] ?>)</span>
                            </td>
                            <td class="small text-muted"><?= date('d/m/Y H:i:s', (int) $blk['timestamp']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Mempool Preview -->
<?php if (! empty($mempool)): ?>
<div class="card border-warning shadow-sm mb-5">
    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center py-3">
        <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Mempool (Transações Aguardando Mineração)</h5>
        <a href="/mine" class="btn btn-sm btn-dark">Confirmar em Bloco</a>
    </div>
    <div class="card-body">
        <?php foreach ($mempool as $ptx): ?>
            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                <div class="small font-monospace">
                    <span class="badge bg-warning text-dark me-2">PENDENTE</span>
                    <strong><?= htmlspecialchars(substr($ptx['from'], 0, 14)) ?>...</strong>
                    &rarr;
                    <strong><?= htmlspecialchars(substr($ptx['to'], 0, 14)) ?>...</strong>
                    <span class="text-muted ms-2">Taxa: <?= $ptx['fee'] ?> CHC</span>
                </div>
                <div class="fw-bold text-dark"><?= number_format((float) $ptx['amount'], 4) ?> CHC</div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Charts Section -->
<div class="row mb-5">
    <div class="col-lg-6 mb-4">
        <div class="chart-card">
            <div class="chart-header">
                <h5 class="chart-title"><i class="fas fa-trophy me-2"></i>Top 5 Maiores Saldos On-Chain</h5>
            </div>
            <div class="chart-body">
                <canvas id="balanceChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="chart-card">
            <div class="chart-header">
                <h5 class="chart-title"><i class="fas fa-chart-area me-2"></i>Volume Confirmado por Dia</h5>
            </div>
            <div class="chart-body">
                <canvas id="coinFlowChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Filter Section -->
<div class="filter-section mb-4">
    <div class="filter-card">
        <div class="filter-header">
            <h5 class="filter-title"><i class="fas fa-filter me-2"></i>Pesquisar Transações Confirmadas</h5>
        </div>
        <div class="filter-body">
            <form method="get">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-5 col-md-6">
                        <label for="hash_filter" class="form-label fw-bold">Endereço CHC ou TX ID</label>
                        <input type="text" name="hash_filter" id="hash_filter"
                               class="form-control form-control-lg"
                               placeholder="Digite um endereço CHC... ou ID da transação"
                               value="<?= htmlspecialchars($hashFilter) ?>">
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label for="date_filter" class="form-label fw-bold">Data</label>
                        <input type="date" name="date_filter" id="date_filter"
                               class="form-control form-control-lg"
                               value="<?= htmlspecialchars($dateFilter) ?>">
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <button type="submit" class="btn btn-chc-orange btn-lg w-100">
                            <i class="fas fa-search me-1"></i> Filtrar
                        </button>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <a href="/" class="btn btn-outline-secondary btn-lg w-100">Limpar</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Transactions Section -->
<div class="transactions-section">
    <div class="transactions-card">
        <div class="transactions-header">
            <h5 class="transactions-title">
                <i class="fas fa-list me-2"></i>
                Transações Confirmadas na Blockchain<?= $hashFilter || $dateFilter ? ' (filtradas)' : '' ?>
            </h5>
        </div>
        <div class="transactions-body">
            <?php if (! empty($paged['data'])): ?>
                <div class="transactions-list">
                    <?php foreach ($paged['data'] as $t): ?>
                        <?php $isCoinbase = ($t['type'] ?? '') === 'coinbase'; ?>
                        <div class="transaction-item">
                            <div class="transaction-icon">
                                <i class="fas <?= $isCoinbase ? 'fa-hammer' : 'fa-arrow-right' ?>"></i>
                            </div>
                            <div class="transaction-content">
                                <div class="transaction-addresses">
                                    <div class="address-from">
                                        <span class="address-label">De:</span>
                                        <span class="address-hash">
                                            <?= $isCoinbase ? 'COINBASE (Recompensa de Mineração)' : htmlspecialchars(substr($t['from'], 0, 18)) . '...' ?>
                                        </span>
                                    </div>
                                    <div class="address-to">
                                        <span class="address-label">Para:</span>
                                        <span class="address-hash"><?= htmlspecialchars(substr($t['to'], 0, 18)) ?>...</span>
                                    </div>
                                </div>
                                <div class="transaction-meta">
                                    <small class="transaction-time me-3">
                                        <i class="fas fa-cube me-1"></i> Bloco #<?= (int) ($t['blockHeight'] ?? 0) ?>
                                    </small>
                                    <small class="transaction-time me-3">
                                        <i class="fas fa-clock me-1"></i> <?= date('d/m/Y H:i:s', (int) ($t['timestamp'] ?? 0)) ?>
                                    </small>
                                    <?php if (! $isCoinbase): ?>
                                        <small class="text-muted">Taxa: <?= $t['fee'] ?> CHC</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="transaction-amount">
                                <span class="amount-value"><?= number_format((float) $t['amount'], 4) ?></span>
                                <span class="amount-currency">CHC</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-cubes fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Nenhuma transação confirmada ainda</h5>
                    <p class="text-muted">Crie uma carteira e minere o primeiro bloco para colocar CHC em circulação!</p>
                    <a href="/mine" class="btn btn-chc-gold mt-2">
                        <i class="fas fa-hammer me-1"></i> Minerar Bloco #1
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Pagination -->
<?php if (isset($paged['totalPages']) && $paged['totalPages'] > 1): ?>
    <div class="pagination-container mt-4">
        <nav>
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $paged['page'] <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $paged['page'] - 1 ?>&hash_filter=<?= urlencode($hashFilter) ?>&date_filter=<?= urlencode($dateFilter) ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = 1; $i <= $paged['totalPages']; $i++): ?>
                    <li class="page-item <?= $i == $paged['page'] ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&hash_filter=<?= urlencode($hashFilter) ?>&date_filter=<?= urlencode($dateFilter) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $paged['page'] >= $paged['totalPages'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $paged['page'] + 1 ?>&hash_filter=<?= urlencode($hashFilter) ?>&date_filter=<?= urlencode($dateFilter) ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
<?php endif; ?>

<script>
const ctx = document.getElementById('balanceChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_map(static fn ($h) => substr($h, 0, 12) . '...', array_keys($topBalances))) ?>,
        datasets: [{
            label: 'Saldo (CHC)',
            data: <?= json_encode(array_values($topBalances)) ?>,
            backgroundColor: [
                'rgba(255, 215, 0, 0.85)',
                'rgba(64, 224, 208, 0.85)',
                'rgba(255, 165, 0, 0.85)',
                'rgba(32, 201, 151, 0.85)',
                'rgba(255, 107, 53, 0.85)'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

const ctxFlow = document.getElementById('coinFlowChart').getContext('2d');
new Chart(ctxFlow, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_map(static fn ($d) => date('d/m', strtotime($d)), array_keys($dailyFlow))) ?>,
        datasets: [{
            label: 'CHC Movimentados',
            data: <?= json_encode(array_values($dailyFlow)) ?>,
            borderColor: 'rgba(64, 224, 208, 1)',
            backgroundColor: 'rgba(64, 224, 208, 0.15)',
            tension: 0.35,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>
