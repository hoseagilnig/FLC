# Windows 11 Setup Guide - FLC Management System

This guide will help you set up and run the FLC Management System on Windows 11.

## Quick Start

### Method 1: XAMPP Users (You have XAMPP!)

1. **Start MySQL** from XAMPP Control Panel
2. **Double-click `start_server_xampp.bat`**
   - Automatically detects XAMPP
   - Checks MySQL status
   - Starts server and opens browser

### Method 2: Simple Double-Click

1. **Double-click `start_server.bat`**
   - Works with XAMPP or standalone PHP
   - The server will start automatically
   - Your browser will open to the application
   - Keep the window open while using the app

### Method 2: Create Desktop Shortcut

1. **Run `create_desktop_shortcut.bat`**
   - This creates a shortcut on your desktop
   - Double-click the shortcut anytime to start the server

### Method 3: PowerShell (Advanced)

1. **Right-click `start_server.ps1`** → **"Run with PowerShell"**
   - If you see an execution policy error, see "PowerShell Execution Policy" below

## Prerequisites

### 1. Install PHP

**Option A: Use XAMPP (Recommended - You already have this!)**
1. XAMPP includes PHP, MySQL, and phpMyAdmin
2. Use `start_server_xampp.bat` for best XAMPP integration
3. See `XAMPP_SETUP.md` for detailed XAMPP instructions
4. No need to add to PATH - launcher finds XAMPP automatically

**Option B: Download PHP directly**
1. Go to https://windows.php.net/download/
2. Download PHP 8.x Thread Safe ZIP
3. Extract to `C:\php`
4. Add `C:\php` to System PATH (see below)

### 2. Add PHP to PATH

1. Press `Win + X` → **System** → **Advanced system settings**
2. Click **Environment Variables**
3. Under **System variables**, find and select **Path** → Click **Edit**
4. Click **New** → Add your PHP directory (e.g., `C:\php` or `C:\xampp\php`)
5. Click **OK** on all dialogs
6. **Restart** your computer or open a new Command Prompt

### 3. Verify PHP Installation

1. Press `Win + R` → Type `cmd` → Press Enter
2. Type: `php -v`
3. You should see PHP version information
4. If you see "php is not recognized", PHP is not in PATH

## PowerShell Execution Policy (If Needed)

If you get an error when running `start_server.ps1`:

1. **Open PowerShell as Administrator**:
   - Right-click Start button → **Windows PowerShell (Admin)**

2. **Run this command**:
   ```powershell
   Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser
   ```

3. Type `Y` when prompted

4. Now you can run `start_server.ps1` normally

## Using the Application

1. **Start the server** using any method above
2. **Browser opens automatically** to `http://localhost:8000`
3. **Keep the launcher window open** while using the app
4. **To stop**: Close the launcher window or press `Ctrl+C`

## Troubleshooting

### "PHP is not recognized"
- PHP is not installed or not in PATH
- Follow "Add PHP to PATH" steps above
- Restart your computer after adding to PATH

### "Port already in use"
- Another application is using port 8000
- The launcher will try ports 8000-8010 automatically
- Close other applications or restart your computer

### Browser doesn't open
- Manually open browser and go to: `http://localhost:8000`
- Check the launcher window for the exact port number

### Database connection errors
- Make sure MySQL/MariaDB is running
- Check `config/database.php` for correct credentials:
  - Port: `3307` (your configured port)
  - User: `root`
  - Password: (your MySQL password, or empty for XAMPP default)
- If using XAMPP, start MySQL from XAMPP Control Panel
- Verify MySQL port matches `config/database.php` (you're using 3307)

### "Access Denied" when creating shortcut
- Right-click `create_desktop_shortcut.bat` → **Run as administrator**

## Windows 11 Specific Tips

### Pin to Taskbar
1. Create desktop shortcut first
2. Right-click the shortcut → **Pin to taskbar**

### Add to Start Menu
1. Create desktop shortcut
2. Right-click shortcut → **Pin to Start**

### Run on Startup (Optional)
1. Press `Win + R` → Type `shell:startup` → Press Enter
2. Copy `start_server.bat` to this folder
3. The server will start automatically when Windows boots

### Change Icon
1. Right-click the desktop shortcut → **Properties**
2. Click **Change Icon**
3. Browse to an icon file (.ico) or use a system icon

## Performance Tips

- **Close the launcher window** when not using the app to free resources
- The server only runs while the launcher window is open
- No background services are installed

## Security Note

- The server only runs on `localhost` (127.0.0.1)
- It's only accessible from your computer
- No external network access by default

## Need Help?

- **XAMPP Users**: See `XAMPP_SETUP.md` for XAMPP-specific instructions
- Check `README_LAUNCHER.md` for general information
- Verify PHP installation: `php -v` in Command Prompt
- Check database connection in `config/database.php`

