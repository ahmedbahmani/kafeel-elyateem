@echo off
setlocal
cd /d "%~dp0"
title Kafil El Yateem - Desktop Application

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
echo        Systeme de Gestion Desktop (NativePHP Electron)
echo ==============================================================
echo.
echo Demarrage de l'application en cours...
echo Veuillez patienter quelques secondes pendant l'ouverture de la fenetre.
echo.

"%PHP_BIN%" artisan native:run

if %errorlevel% neq 0 (
    echo.
    echo [INFO] En cas de difficulte avec NativePHP, lancez: run_app.bat
    pause
)
