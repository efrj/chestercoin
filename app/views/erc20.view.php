<?php $title = "Chestercoin ERC-20 (Web3 / MetaMask)"; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="fw-bold mb-1"><i class="fab fa-ethereum text-primary me-2"></i>Chestercoin ERC-20 (EVM / MetaMask)</h1>
            <p class="text-muted mb-0">Interaja com o contrato oficial <code>Chestercoin.sol</code> em Ethereum, Base, Polygon, Arbitrum ou Testnets via MetaMask.</p>
        </div>
        <button id="btnConnectMetaMask" class="btn btn-chc-gold fw-bold">
            <i class="fas fa-plug me-2"></i>Conectar MetaMask
        </button>
    </div>

    <div id="web3Alert" class="alert d-none"></div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="mb-0"><i class="fas fa-file-contract me-2 text-warning"></i>Contrato Oficial CHC (ERC-20)</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">CONTA METAMASK CONECTADA</label>
                        <input type="text" id="mmAccount" class="form-control font-monospace bg-light" readonly placeholder="Não conectada">
                    </div>

                    <div class="mb-3">
                        <label for="contractAddress" class="form-label fw-bold small text-muted">ENDEREÇO DO CONTRATO CHC (0x...)</label>
                        <div class="input-group">
                            <input type="text" id="contractAddress" class="form-control font-monospace" placeholder="0x... (após deploy do contracts/Chestercoin.sol)">
                            <button id="btnLoadToken" class="btn btn-outline-primary" type="button">Carregar</button>
                        </div>
                    </div>

                    <ul class="list-group list-group-flush mb-3 small">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Rede EVM (Chain ID)</span>
                            <strong id="mmChainId">—</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Seu Saldo ERC-20</span>
                            <strong id="erc20Balance" class="text-success">— CHC</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Hard Cap do Contrato</span>
                            <strong>21.000.000 CHC (18 decimais)</strong>
                        </li>
                    </ul>

                    <div class="d-grid">
                        <button id="btnWatchAsset" class="btn btn-outline-dark" type="button">
                            <i class="fas fa-plus-circle me-2"></i>Adicionar CHC à MetaMask
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Transferir CHC On-Chain (ERC-20)</h5>
                </div>
                <div class="card-body">
                    <form id="erc20TransferForm">
                        <div class="mb-3">
                            <label for="erc20To" class="form-label fw-bold">Endereço EVM de Destino (0x...)</label>
                            <input type="text" id="erc20To" class="form-control font-monospace" placeholder="0x..." required>
                        </div>
                        <div class="mb-3">
                            <label for="erc20Amount" class="form-label fw-bold">Quantia (CHC)</label>
                            <input type="number" step="0.0001" min="0.0001" id="erc20Amount" class="form-control" placeholder="10.0" required>
                        </div>
                        <div class="d-grid mb-4">
                            <button type="submit" class="btn btn-chc-orange btn-lg fw-bold">
                                <i class="fas fa-signature me-2"></i>Assinar na MetaMask &amp; Enviar
                            </button>
                        </div>
                    </form>

                    <hr>
                    <h6 class="fw-bold text-muted">Deploy rápido do contrato oficial:</h6>
                    <pre class="bg-dark text-light p-3 rounded small mb-0"><code>cd contracts
npm install
npm run compile
npm run deploy:base-sepolia</code></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    let account = null;
    const alertBox = document.getElementById('web3Alert');

    function showAlert(type, msg) {
        alertBox.className = 'alert alert-' + type;
        alertBox.textContent = msg;
    }

    function pad32(hexNoPrefix) {
        return hexNoPrefix.toLowerCase().padStart(64, '0');
    }

    function toWeiHex(amountStr) {
        const parts = String(amountStr).split('.');
        const whole = BigInt(parts[0] || '0') * (10n ** 18n);
        const fracStr = (parts[1] || '').padEnd(18, '0').slice(0, 18);
        return (whole + BigInt(fracStr || '0')).toString(16);
    }

    function formatUnits18(hexVal) {
        const v = BigInt(hexVal || '0x0');
        const whole = v / (10n ** 18n);
        const frac = (v % (10n ** 18n)).toString().padStart(18, '0').slice(0, 4);
        return `${whole.toString()}.${frac}`;
    }

    async function refreshBalance() {
        const contract = document.getElementById('contractAddress').value.trim();
        if (!account || !/^0x[0-9a-fA-F]{40}$/.test(contract)) return;
        // balanceOf(address) selector = 0x70a08231
        const data = '0x70a08231' + pad32(account.slice(2));
        const res = await window.ethereum.request({
            method: 'eth_call',
            params: [{ to: contract, data }, 'latest'],
        });
        document.getElementById('erc20Balance').textContent = formatUnits18(res) + ' CHC';
    }

    document.getElementById('btnConnectMetaMask').addEventListener('click', async () => {
        if (!window.ethereum) {
            showAlert('warning', 'MetaMask não detectada neste navegador. Instale a extensão MetaMask para usar o CHC ERC-20.');
            return;
        }
        try {
            const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
            const chainId = await window.ethereum.request({ method: 'eth_chainId' });
            account = accounts[0];
            document.getElementById('mmAccount').value = account;
            document.getElementById('mmChainId').textContent = parseInt(chainId, 16) + ' (' + chainId + ')';
            showAlert('success', 'MetaMask conectada com sucesso!');
            await refreshBalance();
        } catch (err) {
            showAlert('danger', err.message || 'Erro ao conectar MetaMask.');
        }
    });

    document.getElementById('btnLoadToken').addEventListener('click', async () => {
        try {
            await refreshBalance();
            showAlert('info', 'Saldo ERC-20 consultado on-chain.');
        } catch (err) {
            showAlert('danger', 'Falha ao consultar contrato: ' + (err.message || err));
        }
    });

    document.getElementById('btnWatchAsset').addEventListener('click', async () => {
        const contract = document.getElementById('contractAddress').value.trim();
        if (!window.ethereum || !/^0x[0-9a-fA-F]{40}$/.test(contract)) {
            showAlert('warning', 'Conecte a MetaMask e informe um endereço de contrato 0x... válido.');
            return;
        }
        try {
            await window.ethereum.request({
                method: 'wallet_watchAsset',
                params: { type: 'ERC20', options: { address: contract, symbol: 'CHC', decimals: 18 } },
            });
        } catch (err) {
            showAlert('danger', err.message || 'Não foi possível adicionar o token.');
        }
    });

    document.getElementById('erc20TransferForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const contract = document.getElementById('contractAddress').value.trim();
        const to = document.getElementById('erc20To').value.trim();
        const amount = document.getElementById('erc20Amount').value;
        if (!window.ethereum || !account) {
            showAlert('warning', 'Conecte a MetaMask primeiro.');
            return;
        }
        if (!/^0x[0-9a-fA-F]{40}$/.test(contract) || !/^0x[0-9a-fA-F]{40}$/.test(to)) {
            showAlert('danger', 'Endereço de contrato ou destino EVM inválido.');
            return;
        }
        try {
            // transfer(address,uint256) selector = 0xa9059cbb
            const data = '0xa9059cbb' + pad32(to.slice(2)) + pad32(toWeiHex(amount));
            const txHash = await window.ethereum.request({
                method: 'eth_sendTransaction',
                params: [{ from: account, to: contract, data }],
            });
            showAlert('success', 'Transação ERC-20 enviada! Hash: ' + txHash);
        } catch (err) {
            showAlert('danger', err.message || 'Transação cancelada ou rejeitada.');
        }
    });
})();
</script>
