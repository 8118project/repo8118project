@echo off
title 818project Tutup Live Display (818-project.com)

set EVENT_SLUG=kejuaraan-pencak-silat-makassar-championship-5
set STOP_URL=https://818-project.com/api/v1/sync/display-capture/stop
set API_KEY=818PROJECT-LIVE-SYNC-KEY-2026

echo Menutup Live Display untuk %EVENT_SLUG% di 818-project.com ...
curl -4 -s -X POST "%STOP_URL%" -H "X-API-KEY: %API_KEY%" -H "Content-Type: application/json" -d "{\"event_slug\":\"%EVENT_SLUG%\"}"
echo.
echo.
echo Selesai! Pastikan jendela start-live-capture.bat juga sudah ditutup.
pause
