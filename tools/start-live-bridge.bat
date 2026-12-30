@echo off
title 818project Live Display Bridge (Laptop ke 192.168.0.60 ke 818-project.com)

REM ============================================================
REM Jalankan file ini di LAPTOP yang punya akses LAN GOR + Internet
REM PC 192.168.0.60 TIDAK perlu internet!
REM ============================================================
set DISPLAY_URL=http://192.168.0.60/display_app
set EVENT_SLUG=kejuaraan-pencak-silat-makassar-championship-5
set TARGET_URL=https://818-project.com/api/v1/sync/display
set API_KEY=818PROJECT-LIVE-SYNC-KEY-2026

REM Otomatis cari php.exe (Laragon / XAMPP / PATH)
set PHP_BIN=php
if exist "C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe" set PHP_BIN=C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe
if exist "C:\xampp\php\php.exe" set PHP_BIN=C:\xampp\php\php.exe

echo Mengambil data dari %DISPLAY_URL% dan kirim ke %TARGET_URL% ...
"%PHP_BIN%" "%~dp0live-display-bridge.php" --display-url="%DISPLAY_URL%" --target="%TARGET_URL%" --key="%API_KEY%" --event="%EVENT_SLUG%" --interval=1500 --sync-matches=1
pause
