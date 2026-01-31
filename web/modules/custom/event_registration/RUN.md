# How to Run Event Registration Module

This is a **Drupal 10 module**. It does not run by itself; it must be installed inside a Drupal 10 website.

---

## Option A: You already have a Drupal 10 site

1. Copy this entire `event_registration` folder into your Drupal site:
   ```
   [your-drupal-root]/modules/custom/event_registration/
   ```
2. Enable the module:
   - **UI:** Extend → find "Event Registration" → check → Install
   - **Drush:** `drush en event_registration -y`
3. Grant permission **Administer event registration** to a role (e.g. Administrator).
4. Visit:
   - **Public registration:** `/event/register`
   - **Admin list:** `/admin/event_registration/list`
   - **Add event:** `/admin/event_registration/add-event`
   - **Settings:** `/admin/config/event_registration/settings`

---

## Option B: Create a new Drupal 10 site (requires PHP + Composer)

### 1. Install PHP and Composer (if needed)

- **PHP 8.1+:** https://windows.php.net/download/  
  Or use **XAMPP** / **WAMP** (they include PHP).
- **Composer:** https://getcomposer.org/download/  
  After install, open a **new** terminal so `composer` and `php` are in PATH.

### 2. Create a Drupal project

In a folder **above** this module (e.g. `c:\Users\asher\Downloads`):

```powershell
composer create-project drupal/recommended-project drupal_site
cd drupal_site
```

### 3. Install the module into the site

Copy the module into Drupal’s custom modules:

```powershell
# From drupal_site folder (e.g. c:\Users\asher\Downloads\drupal_site)
mkdir modules\custom -Force
Copy-Item -Recurse ..\event_registration modules\custom\event_registration
```

### 4. Install Drupal (first time only)

- **With Drush (recommended):**
  ```powershell
  composer require drush/drush
  vendor\bin\drush site:install --db-url=sqlite://sites/default/files/.ht.sqlite
  ```
- **Or in browser:** Run PHP’s built-in server, then open the site and complete the web installer:
  ```powershell
  php -S localhost:8888
  ```
  Then visit **http://localhost:8888** and follow the installer (you’ll need a database).

### 5. Enable the module and set permissions

```powershell
vendor\bin\drush en event_registration -y
vendor\bin\drush cr
```

In Drupal: **People → Permissions** → grant **Administer event registration** to a role.

### 6. Run the site

```powershell
php -S localhost:8888
```

Open **http://localhost:8888** and use the URLs in Option A (step 4).

---

## Quick check: Do you have PHP?

In PowerShell:

```powershell
php -v
```

If you see a version number, PHP is installed. If you get “not recognized,” install PHP (or XAMPP/WAMP) and add it to PATH, then try again.
