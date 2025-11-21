#!/bin/bash

# Colors for output
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo "========================================"
echo "  FLC Management System"
echo "  Starting Local Server..."
echo "========================================"
echo ""

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    echo -e "${RED}[ERROR] PHP is not installed or not in PATH!${NC}"
    echo ""
    echo "Please install PHP:"
    echo "  Ubuntu/Debian: sudo apt-get install php"
    echo "  macOS: brew install php"
    echo "  Or download from: https://www.php.net/downloads"
    echo ""
    exit 1
fi

echo -e "${GREEN}[OK] PHP found!${NC}"
echo ""

# Find available port starting from 8000
PORT=8000
while lsof -Pi :$PORT -sTCP:LISTEN -t >/dev/null 2>&1 ; do
    PORT=$((PORT+1))
    if [ $PORT -gt 8010 ]; then
        echo -e "${RED}[ERROR] Could not find an available port (8000-8010)${NC}"
        exit 1
    fi
done

echo -e "${YELLOW}[INFO] Starting server on port $PORT...${NC}"
echo -e "${YELLOW}[INFO] Server URL: http://localhost:$PORT${NC}"
echo ""
echo "========================================"
echo "  Server is running..."
echo "  Press Ctrl+C to stop the server"
echo "========================================"
echo ""

# Function to cleanup on exit
cleanup() {
    echo ""
    echo -e "${YELLOW}[INFO] Stopping server...${NC}"
    kill $PHP_PID 2>/dev/null
    exit 0
}

# Trap Ctrl+C
trap cleanup INT TERM

# Start PHP server
php -S localhost:$PORT -t . > server.log 2>&1 &
PHP_PID=$!

# Wait a moment for server to start
sleep 2

# Open browser (platform-specific)
if [[ "$OSTYPE" == "darwin"* ]]; then
    # macOS
    open "http://localhost:$PORT"
elif [[ "$OSTYPE" == "linux-gnu"* ]]; then
    # Linux
    if command -v xdg-open &> /dev/null; then
        xdg-open "http://localhost:$PORT"
    elif command -v gnome-open &> /dev/null; then
        gnome-open "http://localhost:$PORT"
    else
        echo -e "${YELLOW}[INFO] Please open http://localhost:$PORT in your browser${NC}"
    fi
fi

echo ""
echo -e "${GREEN}Server is running. Keep this terminal open.${NC}"
echo -e "${YELLOW}To stop the server, press Ctrl+C${NC}"
echo ""

# Wait for PHP process
wait $PHP_PID

