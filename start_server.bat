@echo off
title FLC Management System - Server Launcher
color 0A
mode con: cols=70 lines=25

echo.
echo ========================================
echo   FLC Management System
echo   Desktop Launcher for Windows 11
echo ========================================
echo.

REM Check for XAMPP first
set XAMPP_PATH=
if exist "C:\xampp\php\php.exe" (
    set XAMPP_PATH=C:\xampp\php
    echo [OK] XAMPP detected at C:\xampp
    echo [INFO] Using XAMPP's PHP
) else if exist "D:\xampp\php\php.exe" (
    set XAMPP_PATH=D:\xampp\php
    echo [OK] XAMPP detected at D:\xampp
    echo [INFO] Using XAMPP's PHP
) else (
    REM Check if PHP is in PATH
    php -v >nul 2>&1
    if errorlevel 1 (
        echo [ERROR] PHP is not installed or not in PATH!
        echo.
        echo Please:
        echo   1. Install XAMPP (includes PHP + MySQL), OR
        echo   2. Install PHP and add it to system PATH
        echo.
        echo XAMPP: https://www.apachefriends.org/
        echo PHP: https://www.php.net/downloads
        echo.
        pause
        exit /b 1
    )
    echo [OK] PHP found in system PATH!
)

echo.

REM Check if port 8000 is available, if not try 8001, 8002, etc.
set PORT=8000
:CHECK_PORT
netstat -an | findstr ":%PORT%" >nul 2>&1
if not errorlevel 1 (
    set /a PORT+=1
    if %PORT% GTR 8010 (
        echo [ERROR] Could not find an available port (8000-8010)
        pause
        exit /b 1
    )
    goto CHECK_PORT
)

echo [INFO] Starting server on port %PORT%...
echo [INFO] Server URL: http://localhost:%PORT%
echo.
echo ========================================
echo   Server is running...
echo   Press Ctrl+C to stop the server
echo ========================================
echo.

REM Start PHP server in background and capture PID
start /B php -S localhost:%PORT% -t . > server.log 2>&1

REM Wait a moment for server to start
timeout /t 2 /nobreak >nul

REM Open browser
echo [INFO] Opening browser...
start http://localhost:%PORT%

echo.
echo Server is running. Keep this window open.
echo To stop the server, close this window or press Ctrl+C.
echo.

REM Keep window open and wait for user to stop
echo.
echo ========================================
echo   Server Status
echo ========================================
echo.
echo Press any key to stop the server...
pause >nul

REM Cleanup - kill PHP process if still running
echo.
echo [INFO] Stopping server...
taskkill /F /IM php.exe >nul 2>&1
if errorlevel 1 (
    echo [INFO] Server stopped
) else (
    echo [OK] Server stopped successfully
)
timeout /t 2 /nobreak >nul

