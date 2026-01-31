# Procedure to Run and Test Event Registration

Follow these steps in order. Run all commands in **PowerShell** (or Command Prompt).

---

## Step 1: Create a Drupal 10 project

Open PowerShell and go to the folder **above** the `event_registration` module (e.g. your Downloads folder):

```powershell
cd C:\Users\asher\Downloads
```

Create a new Drupal 10 site:

```powershell
composer create-project drupal/recommended-project drupal_site --no-interaction
```

This may take a few minutes. When it finishes, you should have a folder `drupal_site`.

---

## Step 2: Copy the Event Registration module into the site

From the same folder (`C:\Users\asher\Downloads`):

```powershell
cd drupal_site
New-Item -ItemType Directory -Force -Path modules\custom
Copy-Item -Recurse ..\event_registration modules\custom\event_registration
```

The module is now at: `drupal_site\modules\custom\event_registration\`

---

## Step 3: Install Drupal (first-time setup)

You need a database. Easiest for testing is **SQLite** (no MySQL/MariaDB needed).

### Option A: Install with Drush + SQLite (recommended for testing)

Still inside `drupal_site`:

```powershell
composer require drush/drush --no-interaction
.\vendor\bin\drush site:install standard --db-url=sqlite://sites/default/files/.ht.sqlite --site-name="Event Registration Test" --account-name=admin --account-pass=admin -y
```

- **Site URL:** you will use `http://localhost:8888` in Step 5.
- **Login:** username `admin`, password `admin` (change after first login).

### Option B: Install via browser (if you have MySQL/MariaDB)

1. Start the PHP built-in server (Step 5 below).
2. Open **http://localhost:8888** in your browser.
3. Follow the Drupal installer: choose language, set database (MySQL/MariaDB or SQLite if available), set site name and admin account.

---

## Step 4: Enable the Event Registration module

From the `drupal_site` folder:

**With Drush:**
```powershell
.\vendor\bin\drush en event_registration -y
.\vendor\bin\drush cr
```

**Or in the browser (if you didn’t use Drush):**
1. Go to **http://localhost:8888/admin/modules**
2. Log in as admin.
3. Find **Event Registration** under "Custom" (or search for it).
4. Check the box and click **Install**.
5. Go to **Configuration → Development → Performance** and click **Clear all caches** (or use Drush: `drush cr`).

---

## Step 5: Grant permission and run the server

### Grant permission (so you can use admin pages)

**With Drush:**
```powershell
.\vendor\bin\drush role:perm:add administrator "administer event registration"
```

**Or in the browser:**
1. Go to **http://localhost:8888/admin/people/permissions**
2. Find **Administer event registration**.
3. Check it for **Administrator** (and any other role you use).
4. Click **Save permissions**.

### Start the PHP built-in server

From the `drupal_site` folder:

```powershell
php -S localhost:8888
```

Leave this window open. The site is now running at **http://localhost:8888**.

---

## Step 6: Test the program

Open a browser and try these URLs (with the server running from Step 5):

| What to test | URL |
|--------------|-----|
| **Public registration form** | http://localhost:8888/event/register |
| **Admin: add event** | http://localhost:8888/admin/event_registration/add-event |
| **Admin: registration list** | http://localhost:8888/admin/event_registration/list |
| **Admin: settings** | http://localhost:8888/admin/config/event_registration/settings |
| **Admin: export CSV** | http://localhost:8888/admin/event_registration/export |

### Suggested test flow

1. **Log in as admin** (e.g. http://localhost:8888/user/login — user `admin`, password `admin` if you used the Drush command above).
2. **Add an event:** go to **Add Event**, fill Event Name, Category, Event Date, Reg Start, Reg End (Reg Start &lt; Reg End), save.
3. **Open registration form:** go to **http://localhost:8888/event/register** (you can log out or use another browser/incognito).
4. **Register:** choose Category → Event Date → Event, fill Name, Email, College, Department, submit.
5. **Check list:** go to **Registration List**, confirm your registration appears; use filters (Category, Date, Event) and **Export CSV**.

---

## Quick reference: start server next time

Whenever you want to test again:

```powershell
cd C:\Users\asher\Downloads\drupal_site
php -S localhost:8888
```

Then open **http://localhost:8888/event/register** (and the admin URLs above).

---

## Troubleshooting

- **"Module not found"** — Make sure the module is at `drupal_site\modules\custom\event_registration\` and that you ran `drush en event_registration -y` and `drush cr`.
- **Permission denied on admin pages** — Grant **Administer event registration** to your role (Step 5).
- **Blank or 404 on /event/register** — Clear cache: `drush cr` (from `drupal_site`).
- **Port 8888 in use** — Use another port, e.g. `php -S localhost:9000`, and open http://localhost:9000/... instead.
