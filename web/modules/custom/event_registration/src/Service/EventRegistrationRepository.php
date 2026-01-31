<?php

declare(strict_types=1);

namespace Drupal\event_registration\Service;

use Drupal\Core\Database\Connection;

/**
 * Repository service for event registration data and events.
 */
class EventRegistrationRepository {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $database;

  /**
   * Constructs an EventRegistrationRepository.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Inserts a new event into event_registration_events.
   *
   * @param array $values
   *   Keys: name, category, event_date, reg_start, reg_end.
   *
   * @return int|string
   *   The inserted row ID.
   */
  public function addEvent(array $values) {
    $query = $this->database->insert('event_registration_events')
      ->fields([
        'name' => $values['name'],
        'category' => $values['category'],
        'event_date' => $values['event_date'],
        'reg_start' => $values['reg_start'],
        'reg_end' => $values['reg_end'],
      ]);
    return $query->execute();
  }

  /**
   * Inserts a new registration into event_registration_data.
   *
   * @param array $values
   *   Keys: full_name, email, college, department, event_id, created.
   *
   * @return int|string
   *   The inserted row ID.
   */
  public function registerUser(array $values) {
    $query = $this->database->insert('event_registration_data')
      ->fields([
        'full_name' => $values['full_name'],
        'email' => $values['email'],
        'college' => $values['college'] ?? '',
        'department' => $values['department'] ?? '',
        'event_id' => $values['event_id'],
        'created' => $values['created'] ?? time(),
      ]);
    return $query->execute();
  }

  /**
   * Checks if a duplicate registration exists for the same email and event.
   *
   * @param string $email
   *   The registrant email.
   * @param int $event_id
   *   The event ID (we check by event, which implies event date).
   *
   * @return bool
   *   TRUE if a registration already exists for this email and event.
   */
  public function isDuplicate(string $email, int $event_id): bool {
    $count = $this->database->select('event_registration_data', 'd')
      ->condition('d.email', $email)
      ->condition('d.event_id', $event_id)
      ->countQuery()
      ->execute()
      ->fetchField();
    return (int) $count > 0;
  }

  /**
   * Returns unique categories from events.
   *
   * @return array
   *   List of category strings, keyed by category.
   */
  public function getCategories(): array {
    $result = $this->database->select('event_registration_events', 'e')
      ->fields('e', ['category'])
      ->distinct()
      ->orderBy('category')
      ->execute();
    $categories = [];
    foreach ($result as $row) {
      $categories[$row->category] = $row->category;
    }
    return $categories;
  }

  /**
   * Returns unique event dates for a given category.
   *
   * @param string $category
   *   The category to filter by.
   *
   * @return array
   *   List of event_date strings (Y-m-d), keyed by date.
   */
  public function getDatesByCategory(string $category): array {
    $result = $this->database->select('event_registration_events', 'e')
      ->fields('e', ['event_date'])
      ->condition('e.category', $category)
      ->distinct()
      ->orderBy('event_date')
      ->execute();
    $dates = [];
    foreach ($result as $row) {
      $dates[$row->event_date] = $row->event_date;
    }
    return $dates;
  }

  /**
   * Returns events matching category and date.
   *
   * @param string|null $category
   *   Optional category filter.
   * @param string|null $date
   *   Optional event_date filter (Y-m-d).
   *
   * @return array
   *   Array of event objects (id, name, category, event_date, reg_start, reg_end).
   */
  public function getEventsByFilter(?string $category = NULL, ?string $date = NULL): array {
    $query = $this->database->select('event_registration_events', 'e')
      ->fields('e', ['id', 'name', 'category', 'event_date', 'reg_start', 'reg_end'])
      ->orderBy('e.event_date')
      ->orderBy('e.name');
    if ($category !== NULL && $category !== '') {
      $query->condition('e.category', $category);
    }
    if ($date !== NULL && $date !== '') {
      $query->condition('e.event_date', $date);
    }
    return $query->execute()->fetchAll();
  }

  /**
   * Fetches all registrations with optional filters (joined with events).
   *
   * @param array $filters
   *   Optional keys: category, event_date, event_id.
   *
   * @return array
   *   Rows with d.id, full_name, email, college, department, event_id, created,
   *   and e.name (event name), e.event_date, e.category.
   */
  public function getAllRegistrations(array $filters = []): array {
    $query = $this->database->select('event_registration_data', 'd');
    $query->join('event_registration_events', 'e', 'd.event_id = e.id');
    $query->fields('d', ['id', 'full_name', 'email', 'college', 'department', 'event_id', 'created']);
    $query->fields('e', ['name', 'event_date', 'category']);
    $query->orderBy('d.created', 'DESC');

    if (!empty($filters['category'])) {
      $query->condition('e.category', $filters['category']);
    }
    if (!empty($filters['event_date'])) {
      $query->condition('e.event_date', $filters['event_date']);
    }
    if (!empty($filters['event_id'])) {
      $query->condition('d.event_id', $filters['event_id']);
    }

    return $query->execute()->fetchAll();
  }

  /**
   * Loads a single event by ID.
   *
   * @param int $event_id
   *   The event ID.
   *
   * @return object|null
   *   The event row or NULL.
   */
  public function getEventById(int $event_id): ?object {
    $result = $this->database->select('event_registration_events', 'e')
      ->fields('e')
      ->condition('e.id', $event_id)
      ->execute()
      ->fetchObject();
    return $result ?: NULL;
  }

}
