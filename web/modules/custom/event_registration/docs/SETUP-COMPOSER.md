# How to Set Up Composer on Windows

Composer is a dependency manager for PHP. You need **PHP installed first** before Composer will work.

---

## Step 1: Install PHP (if not already installed)

Composer requires PHP 7.2.5 or higher (Drupal 10 needs PHP 8.1+).

### Option A: Download PHP from php.net

1. Go to **https://windows.php.net/download/**
2. Download the **VS16 x64 Non Thread Safe** ZIP for the latest PHP 8.1 or 8.2.
3. Extract the ZIP to a folder, e.g. `C:\php`.
4. Add PHP to your system PATH:
   - Press **Win + R**, type `sysdm.cpl`, Enter.
   - Go to **Advanced** tab → **Environment Variables**.
   - Under **System variables**, select **Path** → **Edit** → **New**.
   - Add: `C:\php` (or wherever you extracted PHP).
   - Click **OK** on all dialogs.
5. Open a **new** PowerShell or Command Prompt and run:
   ```powershell
   php -v
   ```
   You should see the PHP version.

### Option B: Use XAMPP (easiest)

1. Download **XAMPP** from **https://www.apachefriends.org/download.html**
2. Run the installer and install (PHP is included).
3. Add XAMPP’s PHP to PATH:
   - Usually: `C:\xampp\php`
   - Add this folder to the **Path** variable as in Option A step 4.
4. In a new terminal: `php -v`

---

## Step 2: Install Composer

### Method 1: Official Windows installer (recommended)

1. Go to **https://getcomposer.org/download/**
2. Under **Windows**, download **Composer-Setup.exe**.
3. Run **Composer-Setup.exe**.
4. The installer will look for `php.exe`:
   - If you used XAMPP, choose: `C:\xampp\php\php.exe`
   - If you installed PHP manually, choose the folder where `php.exe` is (e.g. `C:\php`).
5. Complete the installer (next → install).
6. **Close and reopen** PowerShell or Command Prompt.
7. Check Composer:
   ```powershell
   composer --version
   ```
   You should see something like `Composer version 2.x.x`.

### Method 2: Manual install (no installer)

1. Download **composer.phar** from **https://getcomposer.org/download/** (under “Manual Download”).
2. Save it as `C:\php\composer.phar` (or next to your `php.exe`).
3. Create `C:\php\composer.bat` with this content:
   ```batch
   @php "%~dp0composer.phar" %*
   ```
4. Make sure `C:\php` (or your PHP folder) is in your system **Path** (Step 1).
5. In a new terminal:
   ```powershell
   composer --version
   ```

---

## Step 3: Verify setup

Open a **new** PowerShell or Command Prompt and run:

```powershell
php -v
composer --version
```

Both should print version info. If you get “not recognized,” the PATH was not set correctly—add the PHP folder to PATH and open a new terminal.

---

## After Composer is installed

You can create a Drupal 10 project and use the Event Registration module. From a folder such as `C:\Users\asher\Downloads`:

```powershell
composer create-project drupal/recommended-project drupal_site
cd drupal_site
mkdir modules\custom -Force
Copy-Item -Recurse ..\event_registration modules\custom\event_registration
```

Then install Drupal (e.g. with Drush or the web installer) and enable the **Event Registration** module.
