@echo off
title Khoi dong AppWork
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start-appwork.ps1"
if errorlevel 1 (
    echo.
    echo Khong the khoi dong AppWork. Vui long xem loi phia tren.
    pause
)
