<?php

namespace App\Features\Product\Search\Admin;

use App\Features\Product\Search\Domain\SearchLogRepository;
use App\Features\Product\Search\Admin\SearchLogListTable;

if (!defined('ABSPATH')) {
  exit;
}

class SearchLogAdminController
{
  private SearchLogRepository $repository;
  private string $pageSlug = 'ecommerce-search-logs';

  public function __construct(SearchLogRepository $repository)
  {
    // Master Kill-Switch: Allow client themes to completely disable this feature
    if (!apply_filters('ecommerce_core_enable_search_feature', true)) {
      return;
    }

    $this->repository = $repository;
    // Set priority to 20 to ensure it runs after Relevanssi registers its menus
    add_action('admin_menu', [$this, 'registerMenuPage'], 20);
  }

  public function registerMenuPage(): void
  {
    // 1. Add our custom optimized search log page under Dashboard (Başlangıç)
    add_submenu_page(
      'index.php',
      'Arama Kayıtları',
      'Arama Kayıtları',
      'view_search_logs',
      $this->pageSlug,
      [$this, 'renderPage']
    );

    // 2. Remove the default Relevanssi "User searches" page to avoid confusion
    remove_submenu_page('index.php', 'relevanssi_user_searches');
  }

  public function renderPage(): void
  {
    // Handle Clear Logs action
    if (isset($_POST['action']) && $_POST['action'] === 'clear_logs' && check_admin_referer('clear_search_logs')) {
      $this->repository->clearLogs();
      echo '<div class="notice notice-success"><p>Tüm arama kayıtları temizlendi.</p></div>';
    }

    $table = new SearchLogListTable($this->repository);
    $table->prepare_items();

    echo '<div class="wrap">';
    echo '<h1 class="wp-heading-inline">Kullanıcı Aramaları</h1>';

    // Clear Logs Button
    echo '<form method="post" style="display:inline-block; margin-left: 10px;">';
    wp_nonce_field('clear_search_logs');
    echo '<input type="hidden" name="action" value="clear_logs">';
    echo '<button type="submit" class="button button-secondary" onclick="return confirm(\'Tüm kayıtları silmek istediğinize emin misiniz?\');">Logları Temizle</button>';
    echo '</form>';

    // Allow themes to add custom buttons here (e.g., Export to CSV)
    do_action('ecommerce_core_search_logs_admin_header');

    echo '<hr class="wp-header-end">';

    echo '<form method="post">';
    $table->display();
    echo '</form>';
    echo '</div>';
  }
}
