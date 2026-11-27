@echo off
title Deploy Laris Selalu Rejeki ke Vercel
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0deploy-vercel.ps1"
echo.
pause
