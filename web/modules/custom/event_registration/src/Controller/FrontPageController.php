<?php

declare(strict_types=1);

namespace Drupal\event_registration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\Core\Link;

/**
 * Provides a landing page for the Event Registration site.
 */
class FrontPageController extends ControllerBase {

  /**
   * Returns the front page content.
   */
  public function content() {
    $current_user = \Drupal::currentUser();
    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['event-front-page']],
    ];

    $build['welcome_text'] = [
      '#type' => 'markup',
      '#markup' => '<h1>Welcome to the Event Registration Portal</h1><p>Register for upcoming workshops, hackathons, and conferences.</p>',
    ];

    // Button Container
    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['front-page-actions'], 'style' => 'margin-top: 20px; display: flex; gap: 15px;'],
    ];

    // 1. Event Registration Link (Public)
    $build['actions']['register_link'] = [
        '#type' => 'link',
        '#title' => $this->t('Register for an Event'),
        '#url' => Url::fromRoute('event_registration.register'),
        '#attributes' => [
            'class' => ['button', 'button--primary'],
            'style' => 'padding: 10px 20px; background-color: #4f46e5; color: white; text-decoration: none; border-radius: 6px; font-weight: bold;',
        ],
    ];

    // 2. Authentication Links
    if ($current_user->isAnonymous()) {
      $build['actions']['login_link'] = [
        '#type' => 'link',
        '#title' => $this->t('Login'),
        '#url' => Url::fromRoute('user.login'),
        '#attributes' => [
          'class' => ['button'],
          'style' => 'padding: 10px 20px; background-color: #f3f4f6; color: #1f2937; text-decoration: none; border-radius: 6px; border: 1px solid #d1d5db;',
        ],
      ];
    }
    else {
      $build['actions']['account_link'] = [
        '#type' => 'link',
        '#title' => $this->t('My Account (@user)', ['@user' => $current_user->getDisplayName()]),
        '#url' => Url::fromRoute('user.page'),
        '#attributes' => [
          'class' => ['button'],
          'style' => 'padding: 10px 20px; background-color: #f3f4f6; color: #1f2937; text-decoration: none; border-radius: 6px; border: 1px solid #d1d5db;',
        ],
      ];
      $build['actions']['logout_link'] = [
        '#type' => 'link',
        '#title' => $this->t('Logout'),
        '#url' => Url::fromRoute('user.logout'),
        '#attributes' => [
          'class' => ['button'],
          'style' => 'padding: 10px 20px; background-color: #fee2e2; color: #991b1b; text-decoration: none; border-radius: 6px; border: 1px solid #fecaca;',
        ],
      ];
    }

    // Admin Links (Only for those with permission)
    if ($current_user->hasPermission('administer event registration')) {
      $build['admin_link'] = [
        '#type' => 'markup',
        '#markup' => '<div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee;"><p><strong>Admin Controls:</strong> <a href="/admin/event_registration/list">View Registrations</a> | <a href="/admin/event_registration/add-event">Add Event</a></p></div>',
      ];
    }

    return $build;
  }

}
