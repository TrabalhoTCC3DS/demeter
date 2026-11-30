@echo off
rem Encontra um PHP 8.1 ou mais novo. Define PHP (caminho) e PHPARGS (opcoes extras).
rem Ordem: pasta php8 dentro do projeto, XAMPP em C:\ e D:\, e por ultimo o PHP do PATH.
set "PHP="
set "PHPARGS="
set "RAIZ=%~dp0.."

if exist "%RAIZ%\php8\php.exe" (
  "%RAIZ%\php8\php.exe" -d extension_dir="%RAIZ%\php8\ext" -d extension=pdo_sqlite -d extension=sqlite3 -r "exit(PHP_VERSION_ID >= 80100 ? 0 : 1);" >nul 2>nul
  if not errorlevel 1 (
    set "PHP=%RAIZ%\php8\php.exe"
    set PHPARGS=-d extension_dir="%RAIZ%\php8\ext" -d extension=pdo_sqlite -d extension=sqlite3
    goto achou
  )
)
for %%P in ("C:\xampp\php\php.exe" "D:\xampp\php\php.exe") do (
  if exist "%%~P" (
    "%%~P" -r "exit(PHP_VERSION_ID >= 80100 ? 0 : 1);" >nul 2>nul
    if not errorlevel 1 (
      set "PHP=%%~P"
      goto achou
    )
  )
)
for /f "delims=" %%P in ('where php 2^>nul') do (
  "%%P" -r "exit(PHP_VERSION_ID >= 80100 ? 0 : 1);" >nul 2>nul
  if not errorlevel 1 (
    set "PHP=%%P"
    goto achou
  )
)

echo.
echo ============================================================
echo  O Demeter precisa do PHP 8.1 ou mais novo.
echo ============================================================
echo PHP encontrado neste computador:
for /f "delims=" %%P in ('where php 2^>nul') do "%%P" -r "echo '  versao '.PHP_VERSION.' em '.PHP_BINARY.PHP_EOL;"
if exist "C:\xampp\php\php.exe" "C:\xampp\php\php.exe" -r "echo '  versao '.PHP_VERSION.' em '.PHP_BINARY.PHP_EOL;"
echo.
echo Como resolver (escolha uma opcao):
echo  1) Instale o XAMPP 8.2 ou mais novo em C:\xampp (apachefriends.org).
echo  2) Sem permissao de administrador: baixe o PHP 8 para Windows
echo     (windows.php.net/download, "VS16 x64 Thread Safe", arquivo .zip),
echo     extraia e renomeie a pasta para php8 dentro da pasta do Demeter,
echo     ao lado de INICIAR-DEMETHER.bat. Depois rode o INICIAR de novo.
echo.
exit /b 1

:achou
"%PHP%" %PHPARGS% -r "echo 'Usando PHP '.PHP_VERSION.' em '.PHP_BINARY.PHP_EOL;"
exit /b 0
