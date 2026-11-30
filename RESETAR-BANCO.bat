@echo off
cd /d "%~dp0"
call "%~dp0tools\encontrar-php.bat"
if errorlevel 1 (
  pause
  exit /b 1
)
echo Isto APAGA o banco atual e recria os dados de demonstracao.
pause
"%PHP%" %PHPARGS% php\seed.php --reset
pause
