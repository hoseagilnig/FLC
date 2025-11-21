# FLC Management System - PowerShell Launcher
Write-Host "========================================" -ForegroundColor Green
Write-Host "  FLC Management System" -ForegroundColor Green
Write-Host "  Starting Local Server..." -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Green
Write-Host ""

# Check if PHP is installed
try {
    $phpVersion = php -v 2>&1
    if ($LASTEXITCODE -ne 0) {
        throw "PHP not found"
    }
    Write-Host "[OK] PHP found!" -ForegroundColor Green
    Write-Host ""
} catch {
    Write-Host "[ERROR] PHP is not installed or not in PATH!" -ForegroundColor Red
    Write-Host ""
    Write-Host "Please install PHP and add it to your system PATH."
    Write-Host "Download PHP from: https://www.php.net/downloads"
    Write-Host ""
    Read-Host "Press Enter to exit"
    exit 1
}

# Find available port
$port = 8000
$maxPort = 8010

while ($port -le $maxPort) {
    $connection = Get-NetTCPConnection -LocalPort $port -ErrorAction SilentlyContinue
    if (-not $connection) {
        break
    }
    $port++
}

if ($port -gt $maxPort) {
    Write-Host "[ERROR] Could not find an available port (8000-8010)" -ForegroundColor Red
    Read-Host "Press Enter to exit"
    exit 1
}

Write-Host "[INFO] Starting server on port $port..." -ForegroundColor Yellow
Write-Host "[INFO] Server URL: http://localhost:$port" -ForegroundColor Yellow
Write-Host ""
Write-Host "========================================" -ForegroundColor Green
Write-Host "  Server is running..." -ForegroundColor Green
Write-Host "  Press Ctrl+C to stop the server" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Green
Write-Host ""

# Start PHP server
$phpProcess = Start-Process -FilePath "php" -ArgumentList "-S", "localhost:$port", "-t", "." -NoNewWindow -PassThru -RedirectStandardOutput "server.log" -RedirectStandardError "server.log"

# Wait a moment for server to start
Start-Sleep -Seconds 2

# Open browser
Write-Host "[INFO] Opening browser..." -ForegroundColor Yellow
Start-Process "http://localhost:$port"

Write-Host ""
Write-Host "Server is running. Keep this window open." -ForegroundColor Green
Write-Host "To stop the server, close this window or press Ctrl+C." -ForegroundColor Yellow
Write-Host ""

# Wait for user to stop
try {
    Wait-Process -Id $phpProcess.Id
} catch {
    # User pressed Ctrl+C or closed window
    Write-Host ""
    Write-Host "[INFO] Stopping server..." -ForegroundColor Yellow
    Stop-Process -Id $phpProcess.Id -Force -ErrorAction SilentlyContinue
}

