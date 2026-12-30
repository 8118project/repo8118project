@echo off
title 818project Auto-Capture Live Display (192.168.0.60 ke 818-project.com)

REM ============================================================
REM Jalankan file ini di LAPTOP (Background Auto-Capture)
REM Laptop tetap bebas dipakai kerja lain!
REM ============================================================
set DISPLAY_URL=http://192.168.0.60/display_app/display
set EVENT_SLUG=kejuaraan-pencak-silat-makassar-championship-5
set TARGET_URL=https://818-project.com/api/v1/sync/display-capture
set API_KEY=818PROJECT-LIVE-SYNC-KEY-2026

REM Otomatis cari php.exe (Utamakan Laragon PHP 8, lalu XAMPP / PATH)
set PHP_BIN=php
if exist "C:\xampp\php\php.exe" set PHP_BIN=C:\xampp\php\php.exe
if exist "C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe" set PHP_BIN=C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe

"%PHP_BIN%" "%~dp0live-capture-bridge.php" --url="%DISPLAY_URL%" --target="%TARGET_URL%" --key="%API_KEY%" --event="%EVENT_SLUG%" --width=1920 --height=1080 --quality=78 --wait=3500 --interval=2000
pause
