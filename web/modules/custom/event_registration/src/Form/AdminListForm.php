<?php

declare(strict_types=1);

namespace Drupal\event_registration\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\event_registration\Service\EventRegistrationRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin form for registration list with AJAX filters.
 */
class AdminListForm extends FormBase {

  /**
   * The event registration repository.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationRepository
   */
  protected EventRegistrationRepository $repository;

  /**
   * Constructs an AdminListForm.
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
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'event_registration_admin_list_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $category = $form_state->getValue('category', '');
    $event_date = $form_state->getValue('event_date', '');
    $event_id = $form_state->getValue('event_id', '');

    // 1. Filters Section
    $form['filters'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['container-inline']],
    ];

    $categories = ['' => $this->t('- All categories -')] + $this->repository->getCategories();
    $form['filters']['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Category'),
      '#options' => $categories,
      '#default_value' => $category,
      '#ajax' => [
        'callback' => '::ajaxFilterCallback',
        'wrapper' => 'admin-list-wrapper',
        'event' => 'change',
      ],
    ];

    $dates = ['' => $this->t('- All dates -')];
    if ($category) {
      $dates += $this->repository->getDatesByCategory($category);
    }
    $form['filters']['event_date'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Date'),
      '#options' => $dates,
      '#default_value' => $event_date,
      '#validated' => TRUE,
      '#ajax' => [
        'callback' => '::ajaxFilterCallback',
        'wrapper' => 'admin-list-wrapper',
        'event' => 'change',
      ],
    ];

    $events = ['' => $this->t('- All events -')];
    if ($category && $event_date) {
      $events_list = $this->repository->getEventsByFilter($category, $event_date);
      foreach ($events_list as $e) {
        $events[$e->id] = $e->name;
      }
    }
    $form['filters']['event_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Name'),
      '#options' => $events,
      '#default_value' => $event_id,
      '#validated' => TRUE,
      '#ajax' => [
        'callback' => '::ajaxFilterCallback',
        'wrapper' => 'admin-list-wrapper',
        'event' => 'change',
      ],
    ];

    // 2. Data Wrapper (Table + Stats)
    $form['data_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'admin-list-wrapper'],
    ];

    $filters = [
      'category' => $category,
      'event_date' => $event_date,
      'event_id' => $event_id ? (int) $event_id : NULL,
    ];
    $rows = $this->repository->getAllRegistrations(array_filter($filters));
    
    // Stats: "Display the total number of participants for the selected date and event name"
    // We display total count based on current filters.
    $form['data_wrapper']['count'] = [
      '#markup' => $this->t('<p><strong>Total Participants: @count</strong></p>', ['@count' => count($rows)]),
    ];

    $header = [
      $this->t('Name'),
      $this->t('Email'),
      $this->t('Event'),
      $this->t('Date'),
      $this->t('College'),
      $this->t('Department'),
      $this->t('Submission Date'),
    ];

    $table_rows = [];
    foreach ($rows as $row) {
      $table_rows[] = [
        $row->full_name,
        $row->email,
        $row->name,
        $row->event_date,
        $row->college,
        $row->department,
        date('d/m/Y H:i', (int) $row->created),
      ];
    }

    $form['data_wrapper']['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $table_rows,
      '#empty' => $this->t('No registrations found.'),
    ];

    // Export Link
    $form['data_wrapper']['export'] = [
      '#type' => 'link',
      '#title' => $this->t('Export CSV'),
      '#url' => \Drupal\Core\Url::fromRoute('event_registration.export', [], [
        'query' => array_filter($filters),
      ]),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];

    return $form;
  }

  /**
   * Combined AJAX callback for all filters.
   * 
   * Updates only the data wrapper (stats + table + export link).
   * Note: We don't need to rebuild the filters themselves in this specific requirement flow, 
   * BUT the filters (Date/Event) depend on each other. 
   * If Category changes, Date options change.
   * So we should return the ENTIRE form or at least the commands to update both filters and table.
   */
  public function ajaxFilterCallback(array &$form, FormStateInterface $form_state): AjaxResponse {
    $response = new AjaxResponse();
    // Update the filters container (because Date options depend on Category, Event depends on Date)
    $response->addCommand(new ReplaceCommand('.container-inline', $form['filters']));
    // Update the data table
    $response->addCommand(new ReplaceCommand('#admin-list-wrapper', $form['data_wrapper']));
    return $response;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // No action needed really, AJAX handles it.
    $form_state->setRebuild();
  }

}
