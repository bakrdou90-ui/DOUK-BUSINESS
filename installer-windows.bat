@echo off
rem DOUK BUSINESS - installation de test sous Windows : double-cliquez sur ce fichier.
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\installer-windows.ps1"
echo.
pause
