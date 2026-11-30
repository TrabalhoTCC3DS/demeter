import { loadWebRuntime } from '@php-wasm/web';
import { PHP, PHPRequestHandler } from '@php-wasm/universal';
window.DemeterPHP = { loadWebRuntime, PHP, PHPRequestHandler };
