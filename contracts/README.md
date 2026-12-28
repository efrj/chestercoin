# Chestercoin (CHC) — Contrato Oficial ERC-20

Contrato oficial **ERC-20** do **Chestercoin (CHC)** em Solidity `0.8.28` usando OpenZeppelin v5 (`ERC20`, `ERC20Burnable`, `ERC20Permit`, `Ownable`), pronto para deploy em **Ethereum, Base, Polygon, Arbitrum, BSC** ou qualquer testnet EVM.

## Especificações
- **Nome:** Chestercoin
- **Símbolo:** CHC
- **Decimais:** 18
- **Supply Máximo (Hard Cap):** `21.000.000 CHC` (mesmo limite da Layer 1)
- **Recursos:** Queima (`burn`), aprovação sem gas (`EIP-2612 Permit`) e bloqueio definitivo de emissão (`finishMinting()`).

## Como compilar e fazer deploy

```bash
cd contracts
npm install
npm run compile

# Deploy local de teste (Hardhat)
npm run deploy:local

# Deploy em Testnet (Base Sepolia / Sepolia / Polygon Amoy)
# Crie um arquivo .env com DEPLOYER_PRIVATE_KEY=0x...
npm run deploy:base-sepolia
```

Depois do deploy, cole o endereço do contrato (`0x...`) na página `/erc20` do Chestercoin para conectar sua **MetaMask**, adicionar o token `CHC`, consultar saldos e transferir on-chain!
