<?php

namespace App\Features\MailingConsent\Admin;

use App\Features\MailingConsent\Repository\MailingConsentRepository;
use App\Features\MailingConsent\Admin\MailingConsentListTable;

if (!defined('ABSPATH')) {
  exit;
}

class MailingConsentAdminController
{
  private MailingConsentRepository $repository;
  private string $pageSlug = 'ecommerce-mailing-consents';

  public function __construct(MailingConsentRepository $repository)
  {
    $this->repository = $repository;
    add_action('admin_menu', [$this, 'registerMenuPage']);
  }

  public function registerMenuPage(): void
  {
    add_menu_page(
      'E-Bülten Aboneleri',
      'E-Bülten Aboneleri',
      'view_mailing_consents',
      $this->pageSlug,
      [$this, 'renderPage'],
      'dashicons-email-alt',
      28
    );
  }

  public function renderPage(): void
  {
    if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
      $id = absint($_GET['id']);
      if (check_admin_referer('delete_subscriber_' . $id)) {
        $this->repository->delete($id);
        echo '<div class="notice notice-success"><p>Kayıt silindi.</p></div>';
      }
    }

    echo '<div class="wrap">';
    echo '<h1 class="wp-heading-inline">E-Bülten / Pazarlama İzinleri</h1>';

    // Hook to add custom buttons (like "Export to CSV" or "Sync to Mailchimp")
    do_action('ecommerce_core_mailing_consent_admin_header');

    $table = new MailingConsentListTable($this->repository);
    $table->prepare_items();

    echo '<form method="post">';
    $table->display();
    echo '</form>';
    echo '</div>';
  }
}
