# Drupal Event Registration Project

This repository contains a Drupal 10 project with a custom **Event Registration** module.

## Project Contents

1.  **Custom Module**: Located at `/web/modules/custom/event_registration/`
2.  **Database Dump**: `event_registration_tables.sql` (Contains custom tables schema and data)
3.  **Dependencies**: Managed via `composer.json` and `composer.lock`

## Requirements provided in the Custom Module

*   **Installation Steps**: See `web/modules/custom/event_registration/README.md`
*   **URLs**:
    *   Front Page: `/home`
    *   Registration: `/event/register`
    *   Admin List: `/admin/event_registration/list`
*   **Database**: Custom tables `event_registration_events` and `event_registration_data`.
*   **Logic**: Full validation (Duplicate check, Date range) and Email notifications implemented.

## How to Set Up

1.  Clone this repository.
2.  Run `composer install` to install dependencies.
3.  Configure your database in `web/sites/default/settings.php`.
4.  Import the custom tables:
    *   You can import `event_registration_tables.sql` into your database.
    *   **OR** simply enable the module `drush en event_registration`, which effectively creates the empty tables via the install hook.
5.  Start the server (e.g., `drush serve` or using XAMPP/WAMP).
