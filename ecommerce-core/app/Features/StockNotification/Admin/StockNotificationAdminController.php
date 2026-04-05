<?php

namespace App\Features\StockNotification\Admin;

use App\Features\StockNotification\Repository\StockWaitlistRepository;
use App\Features\StockNotification\Admin\StockNotificationListTable;

if (!defined('ABSPATH')) {
  exit;
}

class StockNotificationAdminController
{
  private StockWaitlistRepository $repository;
  private string $pageSlug = 'ecommerce-stock-notifications';

  public function __construct(StockWaitlistRepository $repository)
  {
    $this->repository = $repository;
    // Standard priority is fine for top-level menus
    add_action('admin_menu', [$this, 'registerMenuPage']);
  }

  public function registerMenuPage(): void
  {
    add_menu_page(
      'Stok Talepleri',           // Page Title
      'Stok Talepleri',           // Menu Title
      'view_stock_notifications', // Capability
      $this->pageSlug,            // Menu Slug
      [$this, 'renderPage'],      // Callback
      'dashicons-bell',           // Icon
      27                          // Position (Below Form Submissions at 26)
    );
  }

  public function renderPage(): void
  {
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;

    if ($action === 'delete' && $id) {
      $this->handleDelete($id);
      return;
    }

    echo '<div class="wrap">';
    echo '<h1 class="wp-heading-inline">Stok Talepleri</h1>';

    $table = new StockNotificationListTable($this->repository);
    $table->prepare_items();

    echo '<form method="post">';
    $table->display();
    echo '</form>';

    echo '</div>';
  }

  private function handleDelete(int $id): void
  {
    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'delete_stock_notification_' . $id)) {
      wp_die('Güvenlik kontrolü başarısız.');
    }

    $this->repository->deleteById($id);

    echo '<script>window.location.href="admin.php?page=' . $this->pageSlug . '";</script>';
    exit;
  }
}
