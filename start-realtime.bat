@echo off
title Khoi dong AppWork Real-time
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start-appwork.ps1" -NoBrowser
if errorlevel 1 pause
