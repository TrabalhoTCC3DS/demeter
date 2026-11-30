#!/usr/bin/env sh
# Linux / macOS: prepara o banco (se necessário) e inicia o servidor em http://localhost:8000
cd "$(dirname "$0")" || exit 1
command -v php >/dev/null 2>&1 || { echo "PHP 8.1+ não encontrado."; exit 1; }
php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);' || { echo "Extensão pdo_sqlite não habilitada."; exit 1; }
php php/seed.php || exit 1
echo "Deméter em http://localhost:8000 (Ctrl+C para parar)"
php -S localhost:8000 -t php
