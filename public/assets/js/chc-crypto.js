/**
 * Chestercoin (CHC) Client-Side Cryptography (RFC 8032 Ed25519 + SHA-256 + SHA-512)
 * Zero external dependencies, works offline and over plain HTTP, 100% compatible with PHP libsodium.
 */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.CHCCrypto = factory();
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const ATOMIC_UNIT = 100000000;
    const ADDRESS_PREFIX = 'CHC';

    // ---- Encoding helpers ----
    function bytesToHex(bytes) {
        let out = '';
        for (let i = 0; i < bytes.length; i++) {
            out += bytes[i].toString(16).padStart(2, '0');
        }
        return out;
    }

    function hexToBytes(hex) {
        const clean = hex.trim().toLowerCase();
        if (clean.length % 2 !== 0 || !/^[0-9a-f]*$/.test(clean)) {
            throw new Error('Hexadecimal inválido.');
        }
        const out = new Uint8Array(clean.length / 2);
        for (let i = 0; i < out.length; i++) {
            out[i] = parseInt(clean.slice(i * 2, i * 2 + 2), 16);
        }
        return out;
    }

    function utf8ToBytes(str) {
        return new TextEncoder().encode(str);
    }

    function concatBytes(...arrays) {
        let total = 0;
        for (const a of arrays) total += a.length;
        const out = new Uint8Array(total);
        let offset = 0;
        for (const a of arrays) {
            out.set(a, offset);
            offset += a.length;
        }
        return out;
    }

    function randomBytes(len) {
        const out = new Uint8Array(len);
        if (typeof globalThis.crypto !== 'undefined' && globalThis.crypto.getRandomValues) {
            globalThis.crypto.getRandomValues(out);
            return out;
        }
        // Node.js fallback
        const nodeCrypto = require('crypto');
        const buf = nodeCrypto.randomBytes(len);
        out.set(buf);
        return out;
    }

    // ---- Pure JS SHA-256 ----
    const SHA256_K = new Uint32Array([
        0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
        0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
        0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
        0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
        0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
        0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
        0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
        0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2,
    ]);

    function rotr32(x, n) {
        return (x >>> n) | (x << (32 - n));
    }

    function sha256(data) {
        const msg = typeof data === 'string' ? utf8ToBytes(data) : data;
        const bitLen = BigInt(msg.length) * 8n;
        const padLen = ((msg.length + 9 + 63) >> 6) << 6;
        const padded = new Uint8Array(padLen);
        padded.set(msg);
        padded[msg.length] = 0x80;
        const dv = new DataView(padded.buffer);
        dv.setBigUint64(padLen - 8, bitLen, false);

        let h0 = 0x6a09e667, h1 = 0xbb67ae85, h2 = 0x3c6ef372, h3 = 0xa54ff53a;
        let h4 = 0x510e527f, h5 = 0x9b05688c, h6 = 0x1f83d9ab, h7 = 0x5be0cd19;
        const w = new Uint32Array(64);

        for (let off = 0; off < padLen; off += 64) {
            for (let i = 0; i < 16; i++) w[i] = dv.getUint32(off + i * 4, false);
            for (let i = 16; i < 64; i++) {
                const s0 = rotr32(w[i - 15], 7) ^ rotr32(w[i - 15], 18) ^ (w[i - 15] >>> 3);
                const s1 = rotr32(w[i - 2], 17) ^ rotr32(w[i - 2], 19) ^ (w[i - 2] >>> 10);
                w[i] = (w[i - 16] + s0 + w[i - 7] + s1) >>> 0;
            }
            let a = h0, b = h1, c = h2, d = h3, e = h4, f = h5, g = h6, h = h7;
            for (let i = 0; i < 64; i++) {
                const S1 = rotr32(e, 6) ^ rotr32(e, 11) ^ rotr32(e, 25);
                const ch = (e & f) ^ (~e & g);
                const t1 = (h + S1 + ch + SHA256_K[i] + w[i]) >>> 0;
                const S0 = rotr32(a, 2) ^ rotr32(a, 13) ^ rotr32(a, 22);
                const maj = (a & b) ^ (a & c) ^ (b & c);
                const t2 = (S0 + maj) >>> 0;
                h = g; g = f; f = e; e = (d + t1) >>> 0;
                d = c; c = b; b = a; a = (t1 + t2) >>> 0;
            }
            h0 = (h0 + a) >>> 0; h1 = (h1 + b) >>> 0; h2 = (h2 + c) >>> 0; h3 = (h3 + d) >>> 0;
            h4 = (h4 + e) >>> 0; h5 = (h5 + f) >>> 0; h6 = (h6 + g) >>> 0; h7 = (h7 + h) >>> 0;
        }

        const out = new Uint8Array(32);
        const outDv = new DataView(out.buffer);
        [h0, h1, h2, h3, h4, h5, h6, h7].forEach((v, i) => outDv.setUint32(i * 4, v, false));
        return out;
    }

    function doubleSha256Hex(str) {
        return bytesToHex(sha256(sha256(utf8ToBytes(str))));
    }

    // ---- Pure JS SHA-512 (for RFC 8032 Ed25519) ----
    const M64 = 0xffffffffffffffffn;
    const SHA512_K = [
        0x428a2f98d728ae22n, 0x7137449123ef65cdn, 0xb5c0fbcfec4d3b2fn, 0xe9b5dba58189dbbcn,
        0x3956c25bf348b538n, 0x59f111f1b605d019n, 0x923f82a4af194f9bn, 0xab1c5ed5da6d8118n,
        0xd807aa98a3030242n, 0x12835b0145706fben, 0x243185be4ee4b28cn, 0x550c7dc3d5ffb4e2n,
        0x72be5d74f27b896fn, 0x80deb1fe3b1696b1n, 0x9bdc06a725c71235n, 0xc19bf174cf692694n,
        0xe49b69c19ef14ad2n, 0xefbe4786384f25e3n, 0x0fc19dc68b8cd5b5n, 0x240ca1cc77ac9c65n,
        0x2de92c6f592b0275n, 0x4a7484aa6ea6e483n, 0x5cb0a9dcbd41fbd4n, 0x76f988da831153b5n,
        0x983e5152ee66dfabn, 0xa831c66d2db43210n, 0xb00327c898fb213fn, 0xbf597fc7beef0ee4n,
        0xc6e00bf33da88fc2n, 0xd5a79147930aa725n, 0x06ca6351e003826fn, 0x142929670a0e6e70n,
        0x27b70a8546d22ffcn, 0x2e1b21385c26c926n, 0x4d2c6dfc5ac42aedn, 0x53380d139d95b3dfn,
        0x650a73548baf63den, 0x766a0abb3c77b2a8n, 0x81c2c92e47edaee6n, 0x92722c851482353bn,
        0xa2bfe8a14cf10364n, 0xa81a664bbc423001n, 0xc24b8b70d0f89791n, 0xc76c51a30654be30n,
        0xd192e819d6ef5218n, 0xd69906245565a910n, 0xf40e35855771202an, 0x106aa07032bbd1b8n,
        0x19a4c116b8d2d0c8n, 0x1e376c085141ab53n, 0x2748774cdf8eeb99n, 0x34b0bcb5e19b48a8n,
        0x391c0cb3c5c95a63n, 0x4ed8aa4ae3418acbn, 0x5b9cca4f7763e373n, 0x682e6ff3d6b2b8a3n,
        0x748f82ee5defb2fcn, 0x78a5636f43172f60n, 0x84c87814a1f0ab72n, 0x8cc702081a6439ecn,
        0x90befffa23631e28n, 0xa4506cebde82bde9n, 0xbef9a3f7b2c67915n, 0xc67178f2e372532bn,
        0xca273eceea26619cn, 0xd186b8c721c0c207n, 0xeada7dd6cde0eb1en, 0xf57d4f7fee6ed178n,
        0x06f067aa72176fban, 0x0a637dc5a2c898a6n, 0x113f9804bef90daen, 0x1b710b35131c471bn,
        0x28db77f523047d84n, 0x32caab7b40c72493n, 0x3c9ebe0a15c9bebcn, 0x431d67c49c100d4cn,
        0x4cc5d4becb3e42b6n, 0x597f299cfc657e2an, 0x5fcb6fab3ad6faecn, 0x6c44198c4a475817n,
    ];

    function rotr64(x, n) {
        return ((x >> n) | (x << (64n - n))) & M64;
    }

    function sha512(msg) {
        const bitLen = BigInt(msg.length) * 8n;
        const padLen = ((msg.length + 17 + 127) >> 7) << 7;
        const padded = new Uint8Array(padLen);
        padded.set(msg);
        padded[msg.length] = 0x80;
        const dv = new DataView(padded.buffer);
        dv.setBigUint64(padLen - 16, bitLen >> 64n, false);
        dv.setBigUint64(padLen - 8, bitLen & M64, false);

        let h0 = 0x6a09e667f3bcc908n, h1 = 0xbb67ae8584caa73bn, h2 = 0x3c6ef372fe94f82bn, h3 = 0xa54ff53a5f1d36f1n;
        let h4 = 0x510e527fade682d1n, h5 = 0x9b05688c2b3e6c1fn, h6 = 0x1f83d9abfb41bd6bn, h7 = 0x5be0cd19137e2179n;
        const w = new Array(80);

        for (let off = 0; off < padLen; off += 128) {
            for (let i = 0; i < 16; i++) w[i] = dv.getBigUint64(off + i * 8, false);
            for (let i = 16; i < 80; i++) {
                const s0 = rotr64(w[i - 15], 1n) ^ rotr64(w[i - 15], 8n) ^ (w[i - 15] >> 7n);
                const s1 = rotr64(w[i - 2], 19n) ^ rotr64(w[i - 2], 61n) ^ (w[i - 2] >> 6n);
                w[i] = (w[i - 16] + s0 + w[i - 7] + s1) & M64;
            }
            let a = h0, b = h1, c = h2, d = h3, e = h4, f = h5, g = h6, h = h7;
            for (let i = 0; i < 80; i++) {
                const S1 = rotr64(e, 14n) ^ rotr64(e, 18n) ^ rotr64(e, 41n);
                const ch = (e & f) ^ ((~e & M64) & g);
                const t1 = (h + S1 + ch + SHA512_K[i] + w[i]) & M64;
                const S0 = rotr64(a, 28n) ^ rotr64(a, 34n) ^ rotr64(a, 39n);
                const maj = (a & b) ^ (a & c) ^ (b & c);
                const t2 = (S0 + maj) & M64;
                h = g; g = f; f = e; e = (d + t1) & M64;
                d = c; c = b; b = a; a = (t1 + t2) & M64;
            }
            h0 = (h0 + a) & M64; h1 = (h1 + b) & M64; h2 = (h2 + c) & M64; h3 = (h3 + d) & M64;
            h4 = (h4 + e) & M64; h5 = (h5 + f) & M64; h6 = (h6 + g) & M64; h7 = (h7 + h) & M64;
        }

        const out = new Uint8Array(64);
        const outDv = new DataView(out.buffer);
        [h0, h1, h2, h3, h4, h5, h6, h7].forEach((v, i) => outDv.setBigUint64(i * 8, v, false));
        return out;
    }

    // ---- RFC 8032 Ed25519 over Curve25519 ----
    const P = (1n << 255n) - 19n;
    const L = (1n << 252n) + 27742317777372353535851937790883648493n;
    const D = 37095705934669439343138083508754565189542113879843219016388785533085940283555n;
    const Bx = 15112221349535400772501151409588531511454012693041857206046113283949847762202n;
    const By = 46316835694926478169428394003475163141307993866256225615783033603165251855960n;
    const G = [Bx, By, 1n, (Bx * By) % P];

    function mod(a, m = P) {
        const r = a % m;
        return r >= 0n ? r : r + m;
    }

    function modPow(base, exp, m = P) {
        let res = 1n;
        base = mod(base, m);
        while (exp > 0n) {
            if (exp & 1n) res = (res * base) % m;
            exp >>= 1n;
            base = (base * base) % m;
        }
        return res;
    }

    function inv(a) {
        return modPow(a, P - 2n, P);
    }

    function pointAdd(p1, p2) {
        const [X1, Y1, Z1, T1] = p1;
        const [X2, Y2, Z2, T2] = p2;
        const A = mod((Y1 - X1) * (Y2 - X2));
        const B = mod((Y1 + X1) * (Y2 + X2));
        const C = mod(2n * D * T1 * T2);
        const D2 = mod(2n * Z1 * Z2);
        const E = mod(B - A);
        const F = mod(D2 - C);
        const G2 = mod(D2 + C);
        const H = mod(B + A);
        return [mod(E * F), mod(G2 * H), mod(F * G2), mod(E * H)];
    }

    function scalarMult(s, point = G) {
        let q = [0n, 1n, 1n, 0n];
        let p = point;
        while (s > 0n) {
            if (s & 1n) q = pointAdd(q, p);
            p = pointAdd(p, p);
            s >>= 1n;
        }
        return q;
    }

    function encodePoint(pt) {
        const zInv = inv(pt[2]);
        const x = mod(pt[0] * zInv);
        const y = mod(pt[1] * zInv);
        const out = new Uint8Array(32);
        let v = y;
        for (let i = 0; i < 32; i++) {
            out[i] = Number(v & 0xffn);
            v >>= 8n;
        }
        out[31] |= Number((x & 1n) << 7n);
        return out;
    }

    function bytesToBigIntLE(bytes) {
        let res = 0n;
        for (let i = bytes.length - 1; i >= 0; i--) {
            res = (res << 8n) | BigInt(bytes[i]);
        }
        return res;
    }

    function bigIntToBytesLE(n, len) {
        const out = new Uint8Array(len);
        let v = n;
        for (let i = 0; i < len; i++) {
            out[i] = Number(v & 0xffn);
            v >>= 8n;
        }
        return out;
    }

    function expandSeed(seedBytes) {
        const h = sha512(seedBytes);
        h[0] &= 248;
        h[31] &= 127;
        h[31] |= 64;
        const scalar = bytesToBigIntLE(h.slice(0, 32));
        const prefix = h.slice(32, 64);
        return { scalar, prefix };
    }

    // ---- Public CHC API ----
    function isValidPrivateKey(hex) {
        return typeof hex === 'string' && /^[0-9a-fA-F]{64}$/.test(hex.trim());
    }

    function isValidAddress(addr) {
        if (typeof addr !== 'string') return false;
        const clean = addr.trim();
        if (!/^CHC[0-9a-f]{36}$/.test(clean)) return false;
        const body = clean.slice(3, 35);
        const checksum = clean.slice(35, 39);
        const expected = bytesToHex(sha256(ADDRESS_PREFIX + body)).slice(0, 4);
        return checksum === expected;
    }

    function addressFromPublicKey(publicKeyHex) {
        const pubBytes = hexToBytes(publicKeyHex);
        if (pubBytes.length !== 32) throw new Error('Chave pública inválida.');
        const hash1 = bytesToHex(sha256(pubBytes));
        const body = hash1.slice(0, 32);
        const checksum = bytesToHex(sha256(ADDRESS_PREFIX + body)).slice(0, 4);
        return ADDRESS_PREFIX + body + checksum;
    }

    function deriveFromPrivateKey(privateKeyHex) {
        const clean = privateKeyHex.trim().toLowerCase();
        if (!isValidPrivateKey(clean)) {
            throw new Error('Chave privada inválida. Deve ter exatamente 64 caracteres hexadecimais.');
        }
        const seed = hexToBytes(clean);
        const { scalar } = expandSeed(seed);
        const pubBytes = encodePoint(scalarMult(scalar, G));
        const publicKey = bytesToHex(pubBytes);
        const address = addressFromPublicKey(publicKey);
        return { privateKey: clean, publicKey, address };
    }

    function generateKeyPair() {
        return deriveFromPrivateKey(bytesToHex(randomBytes(32)));
    }

    function sign(messageStr, privateKeyHex) {
        const seed = hexToBytes(privateKeyHex);
        const { scalar, prefix } = expandSeed(seed);
        const pubBytes = encodePoint(scalarMult(scalar, G));
        const msgBytes = utf8ToBytes(messageStr);

        const r = mod(bytesToBigIntLE(sha512(concatBytes(prefix, msgBytes))), L);
        const R = encodePoint(scalarMult(r, G));
        const k = mod(bytesToBigIntLE(sha512(concatBytes(R, pubBytes, msgBytes))), L);
        const S = mod(r + k * scalar, L);

        return bytesToHex(concatBytes(R, bigIntToBytesLE(S, 32)));
    }

    function toAtomic(amount) {
        return Math.round(Number(amount) * ATOMIC_UNIT);
    }

    function createSignedTransfer(privateKeyHex, toAddress, amount, fee, nonce, timestamp) {
        const keys = deriveFromPrivateKey(privateKeyHex);
        const to = toAddress.trim();
        const amt = Number(Number(amount).toFixed(8));
        const f = Number(Number(fee).toFixed(8));
        const n = parseInt(nonce, 10);
        const ts = timestamp !== undefined ? parseInt(timestamp, 10) : Math.floor(Date.now() / 1000);

        const payload = ['transfer', keys.address, to, String(toAtomic(amt)), String(toAtomic(f)), String(n), String(ts)].join('|');
        const id = doubleSha256Hex(payload);
        const signature = sign(payload, keys.privateKey);

        return {
            id,
            type: 'transfer',
            from: keys.address,
            to,
            amount: amt,
            fee: f,
            nonce: n,
            timestamp: ts,
            publicKey: keys.publicKey,
            signature,
        };
    }

    return {
        generateKeyPair,
        deriveFromPrivateKey,
        addressFromPublicKey,
        isValidPrivateKey,
        isValidAddress,
        sign,
        doubleSha256Hex,
        createSignedTransfer,
    };
});
