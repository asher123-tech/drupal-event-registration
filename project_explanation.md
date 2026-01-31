# Project Architecture & Flow Explanation

Since you are familiar with the **MERN Stack** (MongoDB, Express, React, Node.js), this guide explains your new project by comparing it to what you already know.

## 1. Technology Stack: MERN vs. This Project (Drupal)

Your project is built using **Drupal**, a powerful Content Management System (CMS) and framework built on **PHP**.

| Feature | MERN Stack | Your Project (Drupal) |
| :--- | :--- | :--- |
| **Language** | JavaScript (Node.js) | **PHP** |
| **Backend Framework** | Express.js | **Drupal Core (Symfony-based)** |
| **Database** | MongoDB (NoSQL) | **MySQL / MariaDB (SQL)** |
| **Frontend** | React (Client-side) | **Twig Templates (Server-side)** |
| **Package Manager** | npm / yarn | **Composer** |

---

## 2. Project Directory Structure

Here is a breakdown of the important folders in your workspace:

*   **`composer.json`**: Similar to `package.json`. It lists all the "packages" (modules) your project needs.
*   **`vendor/`**: Similar to `node_modules/`. Contains all the library code downloaded by Composer. **Do not touch this.**
*   **`web/`**: This is the "public" folder. The web server points here.
    *   **`web/core/`**: The "brain" of Drupal (like Node.js + Express framework source code).
    *   **`web/modules/custom/`**: Where YOUR code lives. You have a module here called **`event_registration`**.
    *   **`web/themes/`**: Where frontend design (CSS/HTML) lives.
    *   **`web/sites/default/settings.php`**: The config file connecting your app to the database (like `.env` or `config.js`).

---

## 3. How the "Process" Works (Request Flow)

When a user visits a page on your site, the flow is slightly different from a React Single Page Application (SPA). Drupal typically does **Server-Side Rendering (SSR)**.

### The Flowchart

```mermaid
graph TD
    User[User Browser]
    Server[Web Server (Apache/Nginx)]
    Drupal[Drupal Kernel (index.php)]
    Router[Routing System]
    Controller[Controller / Logic]
    Database[(MySQL Database)]
    Theme[Twig Theme Engine]
    HTML[Final HTML Page]

    User -- 1. Sends Request (URL) --> Server
    Server -- 2. Passes to --> Drupal
    Drupal -- 3. Boots Up & Checks --> Router
    Router -- 4. Finds Matching Code --> Controller
    
    subgraph "Your Code (Module)"
    Controller -- 5. Queries Data --> Database
    Database -- 6. Returns Data --> Controller
    end
    
    Controller -- 7. Sends Data to --> Theme
    Theme -- 8. Renders HTML --> HTML
    HTML -- 9. Returns Response --> User
```

### Detailed Breakdown
1.  **Request**: Examples: `/home` or `/events`.
2.  **Bootstrap**: `web/index.php` starts. This matches `const app = express();` in Express.
3.  **Routing**: Drupal checks its routing table (defined in `*.routing.yml` files inside modules) to find which code handles this URL.
4.  **Controller (Your Logic)**: If the URL matches your `event_registration` module, a specific function (Controller) runs. This is like your Express Route Handler (`app.get('/events', ...)`).
5.  **Database**: The Controller asks the database for content.
6.  **Theming**: Instead of sending JSON to React, Drupal sends the data to a **Twig template**. The template turns it into full HTML.
7.  **Response**: The user receives a fully formed HTML page.

---

## 4. How the Database is Connected

In MERN, you use `mongoose.connect('mongodb://...')`.
In Drupal, the connection is defined in **`web/sites/default/settings.php`**.

### The Mechanism
1.  **Configuration**: The `settings.php` file contains a `$databases` array with the host, database name, username, and password.
2.  **Abstraction Layer**: You rarely write raw SQL (like `SELECT * FROM...`). Instead, Drupal uses a **Database API** (similar to Mongoose logic) or an **Entity API**.

**Example of fetching data in your module:**

```php
// MERN Equivalent: const users = await User.find({ name: 'Asher' });

// Drupal Equivalent:
$users = \Drupal::entityTypeManager()
  ->getStorage('user')
  ->loadByProperties(['name' => 'Asher']);
```

---

## 5. Development Process "Flow"

To build a new feature (e.g., a new "Event" page):

1.  **Create Module**: You create a folder in `web/modules/custom/my_module`.
2.  **Define Route**: Create a `my_module.routing.yml` file (Like defining a route in Express).
3.  **Create Logic**: Write a PHP Controller Class to handle the logic.
4.  **Create Display**: Write a Twig template (HTML + CSS) to show the result.
5.  **Clear Cache**: Drupal caches heavily for performance. You run `drush cr` (like restarting the Node server) to see changes.

## Summary for a Beginner
*   **Don't look for `index.js`**: Logic starts in `web/index.php` but your code lives in **Modules**.
*   **Don't look for React**: Unless configured as "Headless", there is no React. You edit **Twig** (`.html.twig`) files for the UI.
*   **Database**: It's likely **MySQL**. You don't verify schema in code (like Mongoose schemas); you manage content types in the Drupal User Interface (GUI).
