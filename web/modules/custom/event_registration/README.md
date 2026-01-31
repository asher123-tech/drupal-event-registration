# Event Registration Module

A custom Drupal 10 module for managing event registrations with AJAX-dependent forms, admin management, and email notifications.

## Installation

1.  Place the `event_registration` folder in `web/modules/custom/`.
2.  Enable the module via Drush or the Admin UI:
    ```bash
    drush en event_registration -y
    ```
3.  The module will automatically create two database tables: `event_registration_events` and `event_registration_data`.

## URLs

*   **Public Registration Form**: `/event/register`
*   **Add Event (Admin)**: `/admin/event_registration/add-event`
*   **Registrations List (Admin)**: `/admin/event_registration/list`
*   **Configuration Settings**: `/admin/config/event_registration/settings` (Admin email setup)

## Database Schema

### `event_registration_events`
Stores the event configuration data.
*   `id`: Primary Key
*   `name`: Name of the event
*   `category`: Category (Workshop, Conference, etc.)
*   `event_date`: Date of the event
*   `reg_start`: Registration start date
*   `reg_end`: Registration end date

### `event_registration_data`
Stores user submissions.
*   `id`: Primary Key
*   `full_name`: User's full name
*   `email`: User's email
*   `college`: user's college
*   `department`: User's department
*   `event_id`: Foreign Key to `event_registration_events`
*   `created`: Timestamp of registration

## Validation Logic

1.  **Duplicate Check**: Prevents a user (Email) from registering for the same Event ID twice.
2.  **Date Validity**: Users can only register if the current date is between the event's `Registration Start Date` and `Registration End Date`.
3.  **Input format**: Text fields (Name, College, Dept) allow only letters, numbers, spaces, hyphens, and apostrophes.
4.  **Email**: Standard Drupal email validation.

## Email Logic

Upon successful registration:
1.  **User Notification**: Sent to the registrant's email with event details.
2.  **Admin Notification**: Sent to the configured Admin Email (if enabled in settings) with the registrant's details.
    *   Uses Drupal's `MailManager` API.
    *   Template key: `registration_confirmation`.

## Technical Details

*   **AJAX**: The Registration Form uses nested AJAX callbacks. Selecting a Category updates the Date dropdown. Selecting a Date updates the Event Name dropdown.
*   **Dependency Injection**: All services (Database, MailManager, ConfigFactory) are injected via `create()` method.
*   **Permissions**: `administer event registration` is required for all admin routes.
