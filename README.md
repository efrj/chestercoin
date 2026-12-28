# Chestercoin (CHC) — Criptomoeda Layer 1 em PHP

![Chestercoin Logo](public/assets/img/logo.png)

O **Chestercoin (CHC)** evoluiu de uma meme coin simulada para uma **criptomoeda Layer 1 real** desenvolvida em **PHP 8.1+** (usando `libsodium` / Ed25519 nativo, sem dependências externas obrigatórias).

---

## O que torna o Chestercoin uma criptomoeda de verdade

- **Criptografia Assimétrica Real (`Ed25519`)**:
  - Chaves geradas via `sodium_crypto_sign_seed_keypair` (mesma curva usada por Solana, Cardano e Stellar).
  - Endereços `CHC...` com checksum SHA-256 (`Crypto::isValidAddress()`).
  - **Auto-custódia**: o servidor **nunca** grava chaves privadas em disco.
  - Todas as transferências são assinadas digitalmente com Ed25519 e possuem **nonce** sequencial anti-replay.
- **Blockchain Imutável & Merkle Trees**:
  - Bloco Gênese determinístico compartilhado entre todos os nós.
  - Cabeçalhos encadeados com **double SHA-256** (`previousHash`, `merkleRoot`, `timestamp`, `difficulty`, `nonce`).
  - **Merkle Root** binária real sobre os IDs das transações de cada bloco.
  - Saldos e nonces são 100% derivados da replay da blockchain (não existe arquivo editável de saldos).
- **Mineração Proof-of-Work & Tokenomics Estilo Bitcoin**:
  - **Oferta máxima limitada**: `21.000.000 CHC`.
  - **Recompensa inicial**: `50 CHC` por bloco minerado (transação Coinbase).
  - **Halving**: recompensa cai pela metade a cada `210.000` blocos (configurável via `CHC_HALVING_INTERVAL`).
  - **Escassez real**: novas carteiras começam com `0 CHC`.
  - **Ajuste dinâmico de dificuldade** e **taxas de transação** (`>= 0.001 CHC`) pagas ao minerador.
- **Mempool & Rede P2P com Consenso Nakamoto**:
  - Transações assinadas entram na Mempool e são propagadas aos peers via HTTP/JSON.
  - Blocos minerados são validados e propagados automaticamente entre nós.
  - **Consenso Nakamoto**: sincronização adota sempre a cadeia válida com maior trabalho acumulado (PoW).

---

## Como Rodar

### 1. Nó Local (PHP Built-in Server)

```bash
php -S localhost:8000 -t public/
```

Acesse: http://localhost:8000

### 2. Rede Multi-Nó P2P com Docker Compose

Sobe **2 nós reais conectados entre si** (`node1` na porta `8080` e `node2` na porta `8081`):

```bash
docker compose up --build
```

- Nó 1: http://localhost:8080
- Nó 2: http://localhost:8081

Minere um bloco no Nó 1 e veja-o propagar automaticamente para o Nó 2!

### 3. Mineração via Terminal (CLI)

```bash
# Gerar uma carteira Ed25519
php create_test_wallet.php

# Minerar 3 blocos para seu endereço CHC
php bin/miner.php CHC... 3
```

### 4. Rodar Suíte de Testes (Criptografia, PoW, Segurança & Consenso)

```bash
php test_runner.php
```

---

## Endpoints da API REST / P2P

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| `GET`  | `/api/info` | Altura, supply circulante, recompensa, dificuldade, integridade e peers |
| `GET`  | `/api/blocks` | Blockchain completa |
| `POST` | `/api/blocks` | Recebe e valida um novo bloco propagado por um peer |
| `GET`  | `/api/mempool` | Transações pendentes aguardando mineração |
| `GET`  | `/api/balance?address=CHC...` | Saldo confirmado, disponível e nonce |
| `POST` | `/api/transactions` | Submete transação assinada com Ed25519 |
| `POST` | `/api/mine` | Executa Proof-of-Work e propaga o bloco aos peers |
| `GET/POST` | `/api/peers` | Lista ou conecta peers P2P |
| `POST` | `/api/sync` | Executa sincronização por Consenso Nakamoto |
