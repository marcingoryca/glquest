@echo off
setlocal
cd /d "%~dp0"

set "PORT=%~1"
if "%PORT%"=="" set "PORT=8127"
set "HOST=127.0.0.1"

where php >nul 2>nul
if errorlevel 1 (
    echo Nie znaleziono PHP w PATH. Zainstaluj PHP 8.4+ i dodaj go do zmiennej PATH.
    exit /b 1
)

echo.
echo   GLQuest - akademia OpenGL 4.6 Core
echo   http://%HOST%:%PORT%/
echo   Zatrzymanie serwera: Ctrl+C
echo.

php -S %HOST%:%PORT% -t public
