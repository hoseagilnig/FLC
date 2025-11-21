@echo off
title FLC Launcher - Diagnostic Test
color 0E
mode con: cols=80 lines=35

echo.
echo ========================================
echo   FLC Management System
echo   Launcher Diagnostic Test
echo ========================================
echo.

echo [TEST 1] Checking current directory...
echo Current directory: %CD%
echo.

echo [TEST 2] Checking for XAMPP...
if exist "C:\xampp\php\php.exe" (
    echo [OK] XAMPP found at C:\xampp
    set XAMPP_FOUND=1
) else if exist "D:\xampp\php\php.exe" (
    echo [OK] XAMPP found at D:\xampp
    set XAMPP_FOUND=1
) else (
    echo [WARNING] XAMPP not found in default locations
    set XAMPP_FOUND=0
)
echo.

echo [TEST 3] Checking PHP in system PATH...
php -v >nul 2>&1
if errorlevel 1 (
    echo [FAIL] PHP not found in system PATH
    echo.
    echo Please:
    echo   1. Install XAMPP, OR
    echo   2. Add PHP to system PATH
    set PHP_FOUND=0
) else (
    echo [OK] PHP found in system PATH
    php -v
    set PHP_FOUND=1
)
echo.

echo [TEST 4] Checking required files...
if exist "config\database.php" (
    echo [OK] config\database.php exists
) else (
    echo [FAIL] config\database.php NOT FOUND
)
if exist "index.php" (
    echo [OK] index.php exists
) else (
    echo [FAIL] index.php NOT FOUND
)
echo.

echo [TEST 5] Checking port availability...
set PORT=8000
netstat -an | findstr ":%PORT%" >nul 2>&1
if errorlevel 1 (
    echo [OK] Port %PORT% is available
) else (
    echo [WARNING] Port %PORT% is in use
)
echo.

echo ========================================
echo   Test Results Summary
echo ========================================
if %XAMPP_FOUND%==1 (
    echo [OK] XAMPP: Found
) else (
    echo [WARN] XAMPP: Not found (will use system PHP if available)
)

if %PHP_FOUND%==1 (
    echo [OK] PHP: Available
    echo.
    echo ========================================
    echo   READY TO LAUNCH
    echo ========================================
    echo.
    echo You can now run:
    echo   - start_server_xampp.bat (XAMPP version)
    echo   - start_server.bat (Standard version)
    echo.
) else (
    echo [FAIL] PHP: Not available
    echo.
    echo ========================================
    echo   SETUP REQUIRED
    echo ========================================
    echo.
    echo Please install PHP or XAMPP before launching.
    echo.
)

echo Press any key to exit...
pause >nul

