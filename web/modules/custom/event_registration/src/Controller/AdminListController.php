<?php

declare(strict_types=1);

namespace Drupal\event_registration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\event_registration\Service\EventRegistrationRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin controller for CSV export.
 */
class AdminListController extends ControllerBase {

  /**
   * The event registration repository.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationRepository
   */
  protected EventRegistrationRepository $repository;

  /**
   * Constructs an AdminListController.
   *
   * @param \Drupal\event_registration\Service\EventRegistrationRepository $repository
   *   The event registration repository.
   */
  public function __construct(EventRegistrationRepository $repository) {
    $this->repository = $repository;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('event_registration.repository')
    );
  }

  /**
   * Exports registrations as CSV.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request (query params: category, event_date, event_id).
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   Streamed CSV response.
   */
  public function exportCsv(Request $request): Response {
    $category = $request->query->get('category', '');
    $event_date = $request->query->get('event_date', '');
    $event_id = $request->query->get('event_id', '');

    $filters = array_filter([
      'category' => $category,
      'event_date' => $event_date,
      'event_id' => $event_id ? (int) $event_id : NULL,
    ]);

    $repository = $this->repository;

    $response = new StreamedResponse(function () use ($repository, $filters) {
      $handle = fopen('php://output', 'w');
      fputcsv($handle, [
        'Name',
        'Email',
        'Event',
        'Date',
        'College',
        'Department',
        'Timestamp',
      ]);
      $rows = $repository->getAllRegistrations($filters);
      foreach ($rows as $row) {
        fputcsv($handle, [
          $row->full_name,
          $row->email,
          $row->name,
          $row->event_date,
          $row->college ?? '',
          $row->department ?? '',
          $this->dateFormatter()->format($row->created, 'short'),
        ]);
      }
      fclose($handle);
    });

    $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
    $response->headers->set('Content-Disposition', 'attachment; filename="event-registrations.csv"');

    return $response;
  }

}
