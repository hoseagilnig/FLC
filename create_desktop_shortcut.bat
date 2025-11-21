@echo off
title Create Desktop Shortcut - FLC Management System
color 0B

echo ========================================
echo   Create Desktop Shortcut
echo   FLC Management System
echo ========================================
echo.

REM Get the current directory
set "SCRIPT_DIR=%~dp0"
set "BAT_FILE=%SCRIPT_DIR%start_server.bat"

REM Get Desktop path
for /f "tokens=*" %%a in ('powershell -command "[Environment]::GetFolderPath('Desktop')"') do set DESKTOP=%%a

REM Create shortcut using PowerShell
echo [INFO] Creating desktop shortcut...
powershell -Command "$WshShell = New-Object -ComObject WScript.Shell; $Shortcut = $WshShell.CreateShortcut('%DESKTOP%\FLC Management System.lnk'); $Shortcut.TargetPath = '%BAT_FILE%'; $Shortcut.WorkingDirectory = '%SCRIPT_DIR%'; $Shortcut.Description = 'Launch FLC Management System'; $Shortcut.IconLocation = 'shell32.dll,21'; $Shortcut.Save()"

if %ERRORLEVEL% EQU 0 (
    echo [SUCCESS] Desktop shortcut created successfully!
    echo.
    echo Shortcut location: %DESKTOP%\FLC Management System.lnk
    echo.
    echo You can now double-click the shortcut on your desktop to start the server.
) else (
    echo [ERROR] Failed to create shortcut.
    echo.
    echo Please run this script as Administrator or check permissions.
)

echo.
pause

