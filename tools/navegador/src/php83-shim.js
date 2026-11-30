export async function getPHPLoaderModule() { return await import('../node_modules/@php-wasm/web-8-3/asyncify/php_8_3.js'); }
export async function getIntlExtensionPath() { throw new Error('intl indisponível'); }
export async function jspi() { return false; }
