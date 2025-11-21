# FLC Management System - Desktop Launcher

This launcher allows you to run the FLC Management System as a desktop application by starting a local PHP server and opening it in your browser.

## Requirements

- PHP 7.4 or higher installed on your system
- PHP must be in your system PATH

## Installation

1. **Install PHP** (if not already installed):
   - **Windows**: Download from [php.net](https://www.php.net/downloads) or use [XAMPP](https://www.apachefriends.org/)
   - **Linux**: `sudo apt-get install php` (Ubuntu/Debian) or `sudo yum install php` (CentOS/RHEL)
   - **macOS**: `brew install php` or download from php.net

2. **Add PHP to PATH** (if not already):
   - **Windows**: Add PHP installation directory to System Environment Variables
   - **Linux/macOS**: Usually already in PATH if installed via package manager

## Usage

### Windows

**Option 1: Double-click `start_server.bat`**
- Simply double-click the `start_server.bat` file
- The server will start and your browser will open automatically

**Option 2: PowerShell (Recommended for Windows 10+)**
- Right-click `start_server.ps1` and select "Run with PowerShell"
- Or open PowerShell and run: `.\start_server.ps1`

### Linux / macOS

1. Make the script executable:
   ```bash
   chmod +x start_server.sh
   ```

2. Run the script:
   ```bash
   ./start_server.sh
   ```

## How It Works

1. The launcher checks if PHP is installed
2. Finds an available port (starting from 8000)
3. Starts PHP's built-in web server
4. Opens your default browser automatically
5. The application runs at `http://localhost:8000` (or next available port)

## Stopping the Server

- **Windows**: Close the command prompt window or press `Ctrl+C`
- **Linux/macOS**: Press `Ctrl+C` in the terminal

## Troubleshooting

### "PHP is not installed or not in PATH"
- Install PHP and ensure it's added to your system PATH
- Test by running `php -v` in a terminal/command prompt

### "Port already in use"
- The launcher automatically tries ports 8000-8010
- If all are busy, close other applications using those ports
- Or manually edit the script to use a different port range

### Browser doesn't open automatically
- Manually open your browser and go to: `http://localhost:8000`
- Check the launcher output for the exact port number

### Database Connection Issues
- Make sure MySQL/MariaDB is running
- Update `config/database.php` with correct database credentials
- Ensure the database exists and is accessible

## Notes

- Keep the launcher window/terminal open while using the application
- The server runs locally on your computer
- Data is stored in your MySQL database (configured in `config/database.php`)
- This is not a true desktop app, but a convenient way to launch the web application

## Creating a Desktop Shortcut (Windows)

**Easy Method:**
1. Double-click `create_desktop_shortcut.bat`
2. A shortcut will be created on your desktop automatically

**Manual Method:**
1. Right-click `start_server.bat`
2. Select "Create shortcut"
3. Right-click the shortcut → Properties
4. Change icon if desired
5. Drag to Desktop or Start Menu

**Windows 11 Users:** See `WINDOWS11_SETUP.md` for detailed Windows 11 setup instructions.

## Creating a Desktop Entry (Linux)

Create a `.desktop` file in `~/.local/share/applications/`:

```ini
[Desktop Entry]
Name=FLC Management System
Comment=Launch FLC Management System
Exec=/path/to/FLC/start_server.sh
Icon=/path/to/icon.png
Type=Application
Terminal=true
Categories=Office;
```

