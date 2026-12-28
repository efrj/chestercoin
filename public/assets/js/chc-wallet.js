/**
 * Chestercoin (CHC) Browser Self-Custody Wallet Manager
 * Private keys stay 100% in browser sessionStorage and are NEVER transmitted to the server.
 */
(function (global) {
    'use strict';

    const STORAGE_KEY = 'chc_wallet_v2';

    const CHCWallet = {
        get() {
            try {
                const raw = sessionStorage.getItem(STORAGE_KEY);
                if (!raw) return null;
                const data = JSON.parse(raw);
                if (data && data.privateKey && data.publicKey && data.address) {
                    return data;
                }
                return null;
            } catch (_) {
                return null;
            }
        },

        unlockWithPrivateKey(privateKeyHex) {
            const keys = global.CHCCrypto.deriveFromPrivateKey(privateKeyHex);
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(keys));
            return keys;
        },

        unlockWithKeystoreJson(jsonText) {
            const data = JSON.parse(jsonText);
            if (!data || typeof data.private_key !== 'string') {
                throw new Error('Arquivo keystore inválido: campo private_key ausente.');
            }
            const derived = global.CHCCrypto.deriveFromPrivateKey(data.private_key);
            if (data.public_key && data.public_key.toLowerCase() !== derived.publicKey) {
                throw new Error('Chave pública no keystore não corresponde à chave privada.');
            }
            if (data.address && data.address !== derived.address) {
                throw new Error('Endereço CHC no keystore não corresponde à chave privada.');
            }
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(derived));
            return derived;
        },

        exportKeystoreDownload() {
            const w = this.get();
            if (!w) throw new Error('Nenhuma carteira conectada.');
            const keystore = {
                version: 2,
                network: 'chestercoin-mainnet',
                algorithm: 'Ed25519',
                address: w.address,
                public_key: w.publicKey,
                private_key: w.privateKey,
                exported_at: new Date().toISOString(),
            };
            const blob = new Blob([JSON.stringify(keystore, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `chestercoin_${w.address}.json`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        },

        logout() {
            sessionStorage.removeItem(STORAGE_KEY);
            window.location.href = '/';
        },

        async sendSignedTransfer(toAddress, amount, fee) {
            const w = this.get();
            if (!w) throw new Error('Desbloqueie sua carteira primeiro.');
            if (!global.CHCCrypto.isValidAddress(toAddress)) {
                throw new Error('Endereço CHC de destino inválido (verifique o checksum).');
            }

            // 1. Fetch fresh pendingNonce from node (only public address sent!)
            const balResp = await fetch('/api/balance?address=' + encodeURIComponent(w.address));
            const balData = await balResp.json();
            if (!balResp.ok || !balData.ok) {
                throw new Error(balData.error || 'Erro ao consultar saldo/nonce no nó.');
            }

            // 2. Sign transaction 100% locally in browser with Ed25519
            const signedTx = global.CHCCrypto.createSignedTransfer(
                w.privateKey,
                toAddress,
                amount,
                fee,
                balData.pendingNonce
            );

            // 3. Broadcast ONLY the signed transaction (private key NEVER sent)
            const txResp = await fetch('/api/transactions', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ transaction: signedTx }),
            });
            const txData = await txResp.json();
            if (!txResp.ok || !txData.ok) {
                throw new Error(txData.error || 'Nó rejeitou a transação.');
            }
            return txData;
        },
    };

    global.CHCWallet = CHCWallet;

    // Update navbar auth state dynamically on every page load
    document.addEventListener('DOMContentLoaded', function () {
        const w = CHCWallet.get();
        document.querySelectorAll('[data-chc-auth="guest"]').forEach(el => {
            el.style.display = w ? 'none' : '';
        });
        document.querySelectorAll('[data-chc-auth="user"]').forEach(el => {
            el.style.display = w ? '' : 'none';
        });
        const minerInput = document.getElementById('miner_address');
        if (minerInput && !minerInput.value && w) {
            minerInput.value = w.address;
        }
    });
})(window);
