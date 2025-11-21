@echo off
title FLC Management System - XAMPP Launcher
color 0B
mode con: cols=70 lines=30

REM Prevent window from closing on error
setlocal enabledelayedexpansion

echo.
echo ========================================
echo   FLC Management System
echo   XAMPP Launcher for Windows 11
echo ========================================
echo.
echo [DEBUG] Starting launcher...
echo.

REM Check for XAMPP installation
set XAMPP_PATH=
set PHP_EXE=
echo [DEBUG] Checking for XAMPP...
if exist "C:\xampp\php\php.exe" (
    set XAMPP_PATH=C:\xampp\php
    set PHP_EXE=C:\xampp\php\php.exe
    echo [DEBUG] Found XAMPP at C:\xampp
) else if exist "D:\xampp\php\php.exe" (
    set XAMPP_PATH=D:\xampp\php
    set PHP_EXE=D:\xampp\php\php.exe
    echo [DEBUG] Found XAMPP at D:\xampp
) else (
    echo [WARNING] XAMPP not found in default locations.
    echo [INFO] Checking system PATH for PHP...
    echo.
    php -v >nul 2>&1
    if errorlevel 1 (
        echo.
        echo ========================================
        echo   ERROR: PHP NOT FOUND
        echo ========================================
        echo.
        echo PHP is not installed or not in PATH!
        echo.
        echo Please ensure:
        echo   1. XAMPP is installed, OR
        echo   2. PHP is added to system PATH
        echo.
        echo XAMPP locations checked:
        echo   - C:\xampp\php
        echo   - D:\xampp\php
        echo.
        echo Current directory: %CD%
        echo.
        echo Press any key to exit...
        pause >nul
        exit /b 1
    ) else (
        set PHP_EXE=php
        echo [OK] PHP found in system PATH
    )
)

if "%PHP_EXE%"=="" (
    echo [ERROR] PHP executable not set!
    pause
    exit /b 1
)

if defined XAMPP_PATH (
    echo [OK] XAMPP found at: %XAMPP_PATH%
    echo [INFO] Using XAMPP's PHP
    echo.
)

REM Check if MySQL is running (XAMPP)
if defined XAMPP_PATH (
    echo [INFO] Checking MySQL service...
    sc query MySQL80 >nul 2>&1
    if errorlevel 1 (
        echo [WARNING] MySQL service may not be running.
        echo [INFO] Please start MySQL from XAMPP Control Panel if needed.
        echo.
    ) else (
        echo [OK] MySQL service is running
        echo.
    )
)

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

REM Start PHP server
echo [DEBUG] Starting PHP server...
echo [DEBUG] PHP executable: %PHP_EXE%
echo [DEBUG] Port: %PORT%
echo [DEBUG] Directory: %CD%
echo.

if defined XAMPP_PATH (
    echo [INFO] Using XAMPP PHP: %PHP_EXE%
    start /B "%PHP_EXE%" -S localhost:%PORT% -t . > server.log 2>&1
) else (
    echo [INFO] Using system PHP
    start /B php -S localhost:%PORT% -t . > server.log 2>&1
)

REM Check if server started successfully
timeout /t 3 /nobreak >nul
netstat -an | findstr ":%PORT%" >nul 2>&1
if errorlevel 1 (
    echo.
    echo [ERROR] Server failed to start on port %PORT%!
    echo [INFO] Check server.log for details
    echo.
    if exist server.log (
        echo Last few lines of server.log:
        echo ----------------------------------------
        powershell -Command "Get-Content server.log -Tail 5"
        echo ----------------------------------------
    )
    echo.
    echo Press any key to exit...
    pause >nul
    exit /b 1
)

REM Wait a moment for server to start
timeout /t 2 /nobreak >nul

REM Open browser
echo [INFO] Opening browser...
start http://localhost:%PORT%

echo.
echo ========================================
echo   Server Status: RUNNING
echo   URL: http://localhost:%PORT%
echo.
echo   Keep this window open while using the app.
echo   To stop: Close this window or press Ctrl+C
echo ========================================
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
if defined XAMPP_PATH (
    taskkill /F /IM php.exe /FI "WINDOWTITLE eq *" >nul 2>&1
) else (
    taskkill /F /IM php.exe >nul 2>&1
)
if errorlevel 1 (
    echo [INFO] Server stopped
) else (
    echo [OK] Server stopped successfully
)
timeout /t 2 /nobreak >nul

