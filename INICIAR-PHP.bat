@echo off
title Demeter - PHP e SQLite
cd /d "%~dp0"

rem Procura um PHP 8.1+ (pasta php8 do projeto, XAMPP ou PATH) e ignora versoes antigas.
call "%~dp0tools\encontrar-php.bat"
if errorlevel 1 (
  pause
  exit /b 1
)

"%PHP%" %PHPARGS% -r "exit(extension_loaded('pdo_sqlite') ? 0 : 1);"
if errorlevel 1 (
  echo A extensao pdo_sqlite nao esta habilitada.
  echo No XAMPP: abra C:\xampp\php\php.ini e apague o ; das linhas extension=pdo_sqlite e extension=sqlite3.
  pause
  exit /b 1
)

"%PHP%" %PHPARGS% php\seed.php
if errorlevel 1 goto erro
echo.
echo Demeter aberto em http://localhost:8000
echo Para desligar, feche esta janela.
start "" http://localhost:8000
"%PHP%" %PHPARGS% -S localhost:8000 -t php
exit /b 0

:erro
echo Nao foi possivel preparar o banco.
pause
