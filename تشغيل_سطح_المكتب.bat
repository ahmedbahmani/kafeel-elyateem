@echo off
chcp 65001 > nul
title جمعية كافل اليتيم الخيرية - تطبيق سطح المكتب
echo ==============================================================
echo        جمعية كافل اليتيم الخيرية - تشغيل تطبيق سطح المكتب
echo ==============================================================
echo.

set "PHP_BIN=C:\Users\AhmedBahmani\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"
if not exist "%PHP_BIN%" (
    where php >nul 2>nul
    if %errorlevel% equ 0 (
        set "PHP_BIN=php"
    ) else (
        echo [خطأ] لم يتم العثور على مفسر PHP!
        pause
        exit /b 1
    )
)

echo بدء تشغيل نافذة سطح المكتب المستقلة...
"%PHP_BIN%" artisan native:run
pause
