import fs from 'node:fs'; import zlib from 'node:zlib';
const src = 'node_modules/@php-wasm/web-8-3/asyncify/8_3_36/php_8_3.wasm';
fs.mkdirSync('out', { recursive: true });
fs.writeFileSync('out/php.wasm.gz', zlib.gzipSync(fs.readFileSync(src), { level: 9 }));
