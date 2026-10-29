@echo off
chcp 65001 > nul
title جمعية كافل اليتيم الخيرية - تشغيل النظام
echo ==============================================================
echo        جمعية كافل اليتيم الخيرية - نظام إدارة الأيتام والمالية
echo ==============================================================
echo.
echo جاري تهيئة بيئة التشغيل...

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

echo تشغيل خادم التطبيق المحلي على المنفذ 8008...
start "" http://127.0.0.1:8008/admin
"%PHP_BIN%" artisan serve --host=127.0.0.1 --port=8008
pause
