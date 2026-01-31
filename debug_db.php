<?php

use Drupal\Core\Database\Database;

$connection = \Drupal::database();
$query = $connection->select('event_registration_events', 'e');
$query->fields('e');
$results = $query->execute()->fetchAll();

echo "\n--- EVENT DATA START ---\n";
if (empty($results)) {
  echo "No events found in table event_registration_events.\n";
}
else {
  foreach ($results as $row) {
    print_r($row);
    echo "Current Date: " . date('Y-m-d') . "\n";
    echo "Is Open? " . ((date('Y-m-d') >= $row->reg_start && date('Y-m-d') <= $row->reg_end) ? "YES" : "NO") . "\n";
    echo "------------------------\n";
  }
}
echo "--- EVENT DATA END ---\n";
