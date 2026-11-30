import fs from 'node:fs'; import path from 'node:path';
const [,, appDir, out] = process.argv;
const files = {};
function walk(d, rel) { for (const n of fs.readdirSync(d)) { const p = path.join(d, n), r = rel ? rel + '/' + n : n;
  if (fs.statSync(p).isDirectory()) walk(p, r); else files[r] = fs.readFileSync(p, 'utf8'); } }
walk(path.join(appDir, 'php'), 'php');
let html = fs.readFileSync('src/shell.html', 'utf8');
const rt = fs.readFileSync('out/php-runtime.js', 'utf8').replace(/<\/script/gi, '<\\/script').replace(/<!--/g, '<\\!--');
const wasm = fs.readFileSync('out/php.wasm.gz').toString('base64');
const json = JSON.stringify(files).replace(/<\//g, '<\\/').replace(/<!--/g, '<\\u0021--');
html = html.replace('/*__RUNTIME__*/', () => rt).replace('/*__WASM__*/', () => wasm).replace('/*__FILES__*/', () => json);
fs.writeFileSync(out, html);
console.log(out, (html.length/1e6).toFixed(1) + ' MB', Object.keys(files).length + ' arquivos');
