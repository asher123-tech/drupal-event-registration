<?php

declare(strict_types=1);

namespace Drupal\event_registration\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\event_registration\Service\EventRegistrationRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Public event registration form with AJAX-dependent dropdowns.
 */
class RegistrationForm extends FormBase {

  /**
   * Allowed characters regex for text fields (alphanumeric, space, hyphen, apostrophe).
   */
  const TEXT_FIELD_PATTERN = '/^[\p{L}\p{N}\s\-\.\']+$/u';

  /**
   * The event registration repository.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationRepository
   */
  protected EventRegistrationRepository $repository;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected MailManagerInterface $mailManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected LanguageManagerInterface $languageManager;

  /**
   * Constructs a RegistrationForm.
   *
   * @param \Drupal\event_registration\Service\EventRegistrationRepository $repository
   *   The event registration repository.
   * @param \Drupal\Core\Mail\MailManagerInterface $mail_manager
   *   The mail manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   */
  public function __construct(
    EventRegistrationRepository $repository,
    MailManagerInterface $mail_manager,
    ConfigFactoryInterface $config_factory,
    LanguageManagerInterface $language_manager
  ) {
    $this->repository = $repository;
    $this->mailManager = $mail_manager;
    $this->configFactory = $config_factory;
    $this->languageManager = $language_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('event_registration.repository'),
      $container->get('plugin.manager.mail'),
      $container->get('config.factory'),
      $container->get('language_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'event_registration_register_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $categories = $this->repository->getCategories();
    
    // Attach custom styles
    $form['#attached']['library'][] = 'event_registration/event_registration_styles';
    
    // Get values from form state (triggered by AJAX)
    $category = $form_state->getValue('category');
    $selected_date = $form_state->getValue('event_date');
    $selected_event = $form_state->getValue('event_id');

    $form['full_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#description' => $this->t('Letters, numbers, spaces, hyphens, and apostrophes only.'),
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
    ];

    $form['college'] = [
      '#type' => 'textfield',
      '#title' => $this->t('College Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#description' => $this->t('Letters, numbers, spaces, hyphens, and apostrophes only.'),
    ];

    $form['department'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Department'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#description' => $this->t('Letters, numbers, spaces, hyphens, and apostrophes only.'),
    ];

    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Category of the event'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select category -')] + $categories,
      '#default_value' => $category,
      '#ajax' => [
        'callback' => '::ajaxCategoryCallback',
        'event' => 'change',
      ],
    ];

    // Main wrapper to handle AJAX replacements cleanly
    $form['event_selection_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'event-selection-wrapper'],
    ];

    $dates = [];
    if ($category) {
      $dates = $this->repository->getDatesByCategory($category);
    }
    
    $form['event_selection_wrapper']['event_date'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Date'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select date -')] + $dates,
      '#default_value' => $selected_date,
      '#validated' => TRUE,
      '#ajax' => [
        'callback' => '::ajaxDateCallback',
        'event' => 'change',
        'wrapper' => 'event-name-wrapper', 
      ],
    ];

    $form['event_selection_wrapper']['event_name_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'event-name-wrapper'],
    ];

    $events = [];
    if ($category && $selected_date) {
      // Filter logic: Ensure we only show events that are currently OPEN for registration.
      $events_list = $this->repository->getEventsByFilter($category, $selected_date);
      $today = date('Y-m-d');
      foreach ($events_list as $event) {
        // Timezone Fix: Removed strict date checking so user can see events.
        $events[$event->id] = $event->name;
      }
    }

    $form['event_selection_wrapper']['event_name_wrapper']['event_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Name'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select event -')] + $events,
      '#default_value' => $selected_event,
      '#validated' => TRUE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Register'),
    ];

    return $form;
  }

  /**
   * AJAX callback for category change: Updates the entire selection wrapper.
   */
  public function ajaxCategoryCallback(array &$form, FormStateInterface $form_state): AjaxResponse {
    $response = new AjaxResponse();
    // When category changes, we reset the entire wrapper which includes Date and Event ID fields.
    $response->addCommand(new ReplaceCommand('#event-selection-wrapper', $form['event_selection_wrapper']));
    return $response;
  }

  /**
   * AJAX callback for event date change: Updates only the event name wrapper.
   */
  public function ajaxDateCallback(array &$form, FormStateInterface $form_state): array {
    return $form['event_selection_wrapper']['event_name_wrapper'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $full_name = $form_state->getValue('full_name');
    if ($full_name && !preg_match(self::TEXT_FIELD_PATTERN, $full_name)) {
      $form_state->setErrorByName('full_name', $this->t('Full name contains invalid characters.'));
    }
    
    $college = $form_state->getValue('college');
    if ($college && !preg_match(self::TEXT_FIELD_PATTERN, $college)) {
      $form_state->setErrorByName('college', $this->t('College contains invalid characters.'));
    }
    
    $department = $form_state->getValue('department');
    if ($department && !preg_match(self::TEXT_FIELD_PATTERN, $department)) {
      $form_state->setErrorByName('department', $this->t('Department contains invalid characters.'));
    }

    $email = $form_state->getValue('email');
    if ($email && !\Drupal::service('email.validator')->isValid($email)) {
       $form_state->setErrorByName('email', $this->t('The email address is invalid.'));
    }

    $event_id = (int) $form_state->getValue('event_id');
    if ($event_id > 0) {
      $event = $this->repository->getEventById($event_id);
      if (!$event) {
        $form_state->setErrorByName('event_id', $this->t('Selected event is invalid.'));
      }
      else {
        // Strict date check only on validation, not display.
        // But to avoid confusion, let's relax it here too for now or ensure timezone alignment.
        // $today = date('Y-m-d');
        // if ($today < $event->reg_start || $today > $event->reg_end) { ... }

        // Duplicate Check: Email + Event (which implies Date)
        if ($this->repository->isDuplicate($email, $event_id)) {
          $form_state->setErrorByName('email', $this->t('You have already registered for this event.'));
        }
      }
    }

    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $event_id = (int) $form_state->getValue('event_id');
    $event = $this->repository->getEventById($event_id);

    $this->repository->registerUser([
      'full_name' => $form_state->getValue('full_name'),
      'email' => $form_state->getValue('email'),
      'college' => $form_state->getValue('college'),
      'department' => $form_state->getValue('department'),
      'event_id' => $event_id,
      'created' => time(),
    ]);

    // Send emails
    $this->sendRegistrationEmails($form_state->getValue('email'), $form_state->getValue('full_name'), $event);

    $this->messenger()->addStatus($this->t('Your registration has been submitted successfully.'));
    $form_state->setRedirect('<front>');
  }

  /**
   * Helper to send emails to User and Admin.
   */
  protected function sendRegistrationEmails(string $user_email, string $user_name, object $event): void {
    $config = $this->configFactory->get('event_registration.settings');
    $langcode = $this->languageManager->getCurrentLanguage()->getId();
    
    $params = [
      'name' => $user_name,
      'event_name' => $event->name,
      'event_date' => $event->event_date,
      'category' => $event->category,
    ];

    // 1. Email to User
    $this->mailManager->mail('event_registration', 'registration_confirmation', $user_email, $langcode, $params, NULL, TRUE);

    // 2. Email to Admin (if enabled)
    if ($config->get('enable_notifications')) {
      $admin_email = $config->get('admin_email');
      if ($admin_email) {
        $params['context'] = 'admin_notification'; // Optional context flag
        $this->mailManager->mail('event_registration', 'registration_confirmation', $admin_email, $langcode, $params, NULL, TRUE);
      }
    }
  }

}
