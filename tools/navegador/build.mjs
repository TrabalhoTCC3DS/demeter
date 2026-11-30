import * as esbuild from 'esbuild';
import path from 'node:path';
const root = process.cwd();
await esbuild.build({
  entryPoints: ['src/entry.js'], bundle: true, format: 'iife', platform: 'browser', target: 'es2022',
  outfile: 'out/php-runtime.js', minify: true, logLevel: 'warning',
  define: { 'import.meta.url': '"file:///demeter/"' },
  plugins: [{ name: 'shim', setup(b) {
    b.onResolve({ filter: /^@php-wasm\/web-\d-\d$/ }, a => ({ path: path.join(root, 'src', a.path === '@php-wasm/web-8-3' ? 'php83-shim.js' : 'empty.js') }));
    b.onResolve({ filter: /^wasm-feature-detect$/ }, () => ({ path: path.join(root, 'src/wfd.js') }));
    b.onResolve({ filter: /^worker_threads$|\.dat$/ }, () => ({ path: path.join(root, 'src/empty-default.js') }));
    b.onResolve({ filter: /\.so\?url$/ }, () => ({ path: path.join(root, 'src/empty.js') }));
  }}],
});
