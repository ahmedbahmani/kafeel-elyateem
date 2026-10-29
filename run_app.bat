@echo off
setlocal
cd /d "%~dp0"
title Kafil El Yateem - Serveur Local

set "PATH=C:\Users\AhmedBahmani\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe;C:\Program Files\nodejs;%PATH%"

set "PHP_BIN=C:\Users\AhmedBahmani\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"

if not exist "%PHP_BIN%" (
    where php >nul 2>nul
    if %errorlevel% equ 0 (
        set "PHP_BIN=php"
    ) else (
        echo [ERROR] PHP 8.3 runtime was not found!
        echo Please ensure PHP is installed.
        pause
        exit /b 1
    )
)

echo ==============================================================
echo        Kafil El Yateem - Association de Bienfaisance
echo        Lancement du Serveur Web Local
echo ==============================================================
echo.
echo Ouverture de votre navigateur sur: http://127.0.0.1:8008/admin
echo.
start "" "http://127.0.0.1:8008/admin"
"%PHP_BIN%" artisan serve --host=127.0.0.1 --port=8008
pause
