@echo off
REM ===================================================================
REM  JPOS - Pintasan Aplikasi Kasir untuk Komputer Client (LAN)
REM
REM  Jalankan berkas ini di Komputer Client / Kasir Tambahan.
REM  Aplikasi akan terbuka langsung dalam mode Desktop App (tanpa tab/URL bar)
REM  terhubung ke Komputer Server tanpa membebani sistem lokal.
REM ===================================================================
setlocal enabledelayedexpansion

set CONFIG_FILE=%~dp0server_ip.txt
set SERVER_IP=

if exist "%CONFIG_FILE%" (
    set /p SERVER_IP=<"%CONFIG_FILE%"
)

if "%SERVER_IP%"=="" (
    echo.
    echo  ===================================================================
    echo    JPOS CLIENT - PENGATURAN ALAMAT IP SERVER
    echo  ===================================================================
    echo.
    echo  Masukkan alamat IP komputer Server (contoh: 192.168.1.100):
    set /p SERVER_IP="  IP Server: "
    echo !SERVER_IP!> "%CONFIG_FILE%"
    echo.
    echo  [OK] Alamat IP server berhasil disimpan ke server_ip.txt!
    echo.
)

REM Bersihkan spasi dan awalan http:// bila ada
set SERVER_IP=%SERVER_IP: =%
set SERVER_IP=%SERVER_IP:http://=%
set SERVER_IP=%SERVER_IP:/=%

echo !SERVER_IP! | findstr ":" >nul
if errorlevel 1 (
    set TARGET_URL=http://%SERVER_IP%:8000/kasir
) else (
    set TARGET_URL=http://%SERVER_IP%/kasir
)

echo Membuka JPOS Kasir ke %TARGET_URL%...

if exist "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" (
    start "" "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" --start-maximized --kiosk-printing --app=%TARGET_URL%
    exit /b
)
if exist "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" (
    start "" "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" --start-maximized --kiosk-printing --app=%TARGET_URL%
    exit /b
)
if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles%\Google\Chrome\Application\chrome.exe" --start-maximized --kiosk-printing --app=%TARGET_URL%
    exit /b
)
if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" --start-maximized --kiosk-printing --app=%TARGET_URL%
    exit /b
)
if exist "%LocalAppData%\Google\Chrome\Application\chrome.exe" (
    start "" "%LocalAppData%\Google\Chrome\Application\chrome.exe" --start-maximized --kiosk-printing --app=%TARGET_URL%
    exit /b
)

start "" "%TARGET_URL%"
