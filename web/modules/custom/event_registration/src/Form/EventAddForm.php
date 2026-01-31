<?php

declare(strict_types=1);

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\event_registration\Service\EventRegistrationRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for adding a new event.
 */
class EventAddForm extends FormBase {

  /**
   * The event registration repository.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationRepository
   */
  protected EventRegistrationRepository $repository;

  /**
   * Constructs an EventAddForm.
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
    return 'event_registration_event_add_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Event Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Category'),
      '#required' => TRUE,
      '#options' => [
        'Online Workshop' => $this->t('Online Workshop'),
        'Hackathon' => $this->t('Hackathon'),
        'Conference' => $this->t('Conference'),
        'One-day Workshop' => $this->t('One-day Workshop'),
      ],
      '#description' => $this->t('Select the event category.'),
    ];

    $form['event_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Event Date'),
      '#required' => TRUE,
      '#date_date_format' => 'Y-m-d',
    ];

    $form['reg_start'] = [
      '#type' => 'date',
      '#title' => $this->t('Registration Start Date'),
      '#required' => TRUE,
      '#date_date_format' => 'Y-m-d',
    ];

    $form['reg_end'] = [
      '#type' => 'date',
      '#title' => $this->t('Registration End Date'),
      '#required' => TRUE,
      '#date_date_format' => 'Y-m-d',
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Event'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $reg_start = $form_state->getValue('reg_start');
    $reg_end = $form_state->getValue('reg_end');
    if ($reg_start && $reg_end && $reg_start > $reg_end) {
      $form_state->setErrorByName('reg_end', $this->t('Registration end date must be after the start date.'));
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    try {
      $this->repository->addEvent([
        'name' => $form_state->getValue('name'),
        'category' => $form_state->getValue('category'),
        'event_date' => $form_state->getValue('event_date'),
        'reg_start' => $form_state->getValue('reg_start'),
        'reg_end' => $form_state->getValue('reg_end'),
      ]);
      $this->messenger()->addStatus($this->t('Event has been created.'));
      $form_state->setRedirect('event_registration.admin_list');
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Unable to save event. Error: @error', ['@error' => $e->getMessage()]));
      // Check if table missing
      if (strpos($e->getMessage(), 'Base table or view not found') !== FALSE) {
        $this->messenger()->addError($this->t('It looks like the database tables are missing. Please uninstall and reinstall the module to create them.'));
      }
    }
  }

}
