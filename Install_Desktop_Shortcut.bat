@echo off
setlocal
cd /d "%~dp0"
title Installation du Raccourci Bureau - Kafil El Yateem

echo ==============================================================
echo        Kafil El Yateem - Association de Bienfaisance
echo        Installation du Raccourci sur votre Bureau
echo ==============================================================
echo.
echo Creation du raccourci en cours...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\create_shortcut.ps1"
echo.
echo Installation terminee avec succes !
echo Vous pouvez desormais lancer l'application directement depuis votre Bureau :
echo  "Kafil_El_Yateem.lnk"
echo.
pause
