# Chestercoin (CHC) — Criptomoeda Layer 1 em PHP 8.5+ & Contrato Oficial ERC-20

![Chestercoin Logo](public/assets/img/logo.png)

O **Chestercoin (CHC)** é uma **criptomoeda Layer 1 real** construída exclusivamente para a versão mais atual do **PHP (8.5+)** com armazenamento ACID em **SQLite (WAL)**, assinatura **Ed25519 100% no navegador** (chaves privadas nunca trafegam para o servidor), rede **P2P com Consenso Nakamoto** e **contrato inteligente oficial ERC-20** pronto para deploy em redes EVM.

---

## Requisitos

- **PHP 8.5+** obrigatório (verificado automaticamente em `config.php` e exigido em `composer.json` e `Dockerfile` com `php:8.5-apache`)
- Extensões PHP: `pdo_sqlite`, `sodium`, `curl`, `json`
- (Opcional para o contrato ERC-20) Node.js + npm

---

## Arquitetura & Recursos

- **Armazenamento ACID em SQLite (`WAL`)**:
  - Tabelas indexadas `blocks`, `transactions`, `mempool` e `peers` em `data/chestercoin.sqlite`.
  - Migração automática caso exista `blockchain.json` legado.
- **Assinatura Ed25519 100% no Navegador (Zero-Trust)**:
  - `public/assets/js/chc-crypto.js` implementa RFC 8032 Ed25519 + SHA-256/SHA-512 puro em JavaScript (compatível bit a bit com `libsodium` do PHP).
  - Geração de chaves, desbloqueio, importação/exportação de keystore e assinatura de transações acontecem 100% no navegador; o servidor recebe apenas a transação já assinada.
- **Blockchain Proof-of-Work & Tokenomics Estilo Bitcoin**:
  - Oferta máxima rígida: `21.000.000 CHC`.
  - Recompensa inicial: `50 CHC` por bloco, com halving a cada `210.000` blocos e taxas (`>= 0.001 CHC`) pagas ao minerador.
  - Novas carteiras iniciam com `0 CHC`.
- **Rede P2P & Consenso Nakamoto**:
  - Propagação automática de transações/blocos e sincronização pela cadeia válida com maior trabalho acumulado.
- **Contrato Oficial ERC-20 (`contracts/Chestercoin.sol`) + Interface MetaMask (`/erc20`)**:
  - Solidity `0.8.28` + OpenZeppelin v5 (`ERC20`, `ERC20Burnable`, `ERC20Permit`, `Ownable`), hard cap de `21.000.000 CHC`, pronto para Ethereum, Base, Polygon, Arbitrum, BSC e Testnets.

---

## Como Rodar

### 1. Nó Local (PHP 8.5+)
```bash
php -S localhost:8000 -t public/
```
Acesse: http://localhost:8000

### 2. Rede Multi-Nó P2P com Docker Compose (PHP 8.5)
```bash
docker compose up --build
```
- Nó 1: http://localhost:8080
- Nó 2: http://localhost:8081

### 3. Mineração via Terminal (CLI)
```bash
php create_test_wallet.php
php bin/miner.php CHC... 3
```

### 4. Contrato Oficial ERC-20 (Hardhat)
```bash
cd contracts
npm install
npm run compile
npm run deploy:base-sepolia
```
Depois, conecte a **MetaMask** em `/erc20`.

### 5. Suíte de Testes (SQLite, Ed25519 PHP↔JS, PoW, Segurança & Consenso)
```bash
php test_runner.php
```
