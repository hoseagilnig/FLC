# XAMPP Setup Guide - FLC Management System

This guide is specifically for users who have XAMPP installed on Windows 11.

## Quick Start with XAMPP

### Method 1: XAMPP-Specific Launcher (Recommended)

1. **Double-click `start_server_xampp.bat`**
   - Automatically detects XAMPP installation
   - Uses XAMPP's PHP directly
   - Checks MySQL service status
   - Starts the server and opens browser

### Method 2: Standard Launcher

1. **Double-click `start_server.bat`**
   - Works with XAMPP or standalone PHP
   - Automatically detects XAMPP if installed

## XAMPP Setup Steps

### 1. Install XAMPP (if not already installed)

1. Download from: https://www.apachefriends.org/
2. Run the installer
3. Install to default location: `C:\xampp`
4. During installation, you can skip Apache (we use PHP's built-in server)

### 2. Start MySQL from XAMPP

**Before running the FLC application:**

1. Open **XAMPP Control Panel**
   - Find it in Start Menu: "XAMPP Control Panel"
   - Or navigate to `C:\xampp\xampp-control.exe`

2. Click **Start** next to **MySQL**
   - Wait until it turns green
   - MySQL is now running

3. **Keep XAMPP Control Panel open** (or minimize it)
   - MySQL needs to stay running while using the app

### 3. Configure Database

1. Open **phpMyAdmin** from XAMPP Control Panel
   - Click **Admin** button next to MySQL
   - Or go to: http://localhost/phpmyadmin

2. **Import the database:**
   - Click **Import** tab
   - Choose file: `database/schema.sql`
   - Click **Go**

3. **Update database config:**
   - Edit `config/database.php`
   - Set these values:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_PORT', '3307');  // Your MySQL port
     define('DB_USER', 'root');
     define('DB_PASS', '');  // XAMPP default (empty, or your password)
     define('DB_NAME', 'flc_governance_leadership');
     ```
   - **Note:** If you're using port 3307 (non-default), make sure it's set correctly

### 4. Run Archive Migration (Optional but Recommended)

1. In phpMyAdmin, select the `flc_governance_leadership` database
2. Click **SQL** tab
3. Copy contents of `database/add_archive_columns.sql`
4. Paste and click **Go**

## Using the Application

### Starting the Server

1. **Make sure MySQL is running** in XAMPP Control Panel
2. **Double-click `start_server_xampp.bat`**
3. Browser opens automatically
4. Application is ready to use!

### Stopping the Server

- Close the launcher window
- Or press `Ctrl+C` in the launcher window

**Note:** You can stop MySQL from XAMPP Control Panel when not using the app.

## XAMPP File Locations

- **XAMPP Installation**: `C:\xampp` (or `D:\xampp`)
- **PHP**: `C:\xampp\php\php.exe`
- **MySQL**: `C:\xampp\mysql`
- **MySQL Config**: `C:\xampp\mysql\bin\my.ini` (check port setting here)
- **phpMyAdmin**: `C:\xampp\phpMyAdmin`
- **XAMPP Control Panel**: `C:\xampp\xampp-control.exe`

## Port Configuration (Your Setup)

**You're using port 3307:**
- ✅ Your `config/database.php` is set to port 3307
- Make sure XAMPP MySQL is also configured for port 3307
- To verify: Check `C:\xampp\mysql\bin\my.ini` for `port=3307`
- Or check in phpMyAdmin: It should show the port in the connection info

## Troubleshooting

### "XAMPP not found in default locations"

**Solution:**
- The launcher checks `C:\xampp` and `D:\xampp`
- If XAMPP is installed elsewhere:
  1. Add XAMPP's PHP to system PATH, OR
  2. Edit `start_server_xampp.bat` and change the path

### "MySQL service may not be running"

**Solution:**
1. Open XAMPP Control Panel
2. Click **Start** next to MySQL
3. Wait for it to turn green
4. Try the launcher again

### "Access denied for user 'root'@'localhost'"

**Solution:**
- XAMPP MySQL default password is empty (blank)
- Check `config/database.php` has `DB_PASS` set to empty string: `''`

### "Database connection failed"

**Check:**
1. MySQL is running in XAMPP Control Panel (green)
2. Database `flc_governance_leadership` exists
3. `config/database.php` has correct settings:
   - Port: `3307` (your configured port, or `3306` if using default)
   - User: `root`
   - Password: `` (empty, or your MySQL password)
4. Verify MySQL is listening on the correct port:
   - Check XAMPP MySQL config: `C:\xampp\mysql\bin\my.ini`
   - Or check in XAMPP Control Panel → MySQL → Config

### Port Configuration

**Your setup uses port 3307:**
- Your `config/database.php` is configured for port 3307
- Make sure XAMPP MySQL is configured to use port 3307
- Check XAMPP MySQL config: `C:\xampp\mysql\bin\my.ini`
- Look for `port=3307` in the `[mysqld]` section

**If you need to change XAMPP MySQL port:**
1. Stop MySQL in XAMPP Control Panel
2. Edit `C:\xampp\mysql\bin\my.ini`
3. Find `port=3306` (or current port) in `[mysqld]` section
4. Change to `port=3307`
5. Save and restart MySQL

**If port 3306 is already in use:**
- You may have multiple MySQL installations
- XAMPP can use port 3307 (as you're doing)
- Make sure `config/database.php` matches your XAMPP port

## XAMPP vs Standalone PHP

**Using XAMPP (Recommended):**
- ✅ Includes MySQL (database)
- ✅ Includes phpMyAdmin (database management)
- ✅ Easy to manage services
- ✅ Everything in one place

**Using Standalone PHP:**
- Need separate MySQL installation
- More configuration required
- Better for advanced users

## Tips

1. **Pin XAMPP Control Panel to Taskbar**
   - Right-click `xampp-control.exe` → Pin to taskbar
   - Quick access to start/stop MySQL

2. **Auto-start MySQL on Windows boot** (Optional)
   - In XAMPP Control Panel, check "Svc" next to MySQL
   - MySQL will start automatically with Windows

3. **Create Desktop Shortcut**
   - Run `create_desktop_shortcut.bat`
   - Or use `start_server_xampp.bat` for the shortcut

## Next Steps

1. ✅ XAMPP installed
2. ✅ MySQL running
3. ✅ Database imported
4. ✅ Config updated
5. ✅ Run `start_server_xampp.bat`
6. 🎉 Start using the application!

## Need Help?

- Check `WINDOWS11_SETUP.md` for general Windows 11 setup
- Check `README_LAUNCHER.md` for launcher information
- Verify MySQL is running in XAMPP Control Panel
- Check database connection in `config/database.php`

