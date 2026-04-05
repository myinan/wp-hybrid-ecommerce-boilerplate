<?php

namespace App\Features\StockNotification\Admin;

use App\Features\StockNotification\Repository\StockWaitlistRepository;

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('WP_List_Table')) {
  require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class StockNotificationListTable extends \WP_List_Table
{
  private StockWaitlistRepository $repository;

  public function __construct(StockWaitlistRepository $repository)
  {
    parent::__construct([
      'singular' => 'Stok Talebi',
      'plural'   => 'Stok Talepleri',
      'ajax'     => false
    ]);
    $this->repository = $repository;
  }

  public function get_columns()
  {
    return [
      'cb'           => '<input type="checkbox" />',
      'product_name' => 'Ürün',
      'email'        => 'E-posta',
      'created_at'   => 'Talep Tarihi',
      'status'       => 'Stok Durumu', // Computed column
      'actions'      => 'İşlemler'
    ];
  }

  public function get_sortable_columns()
  {
    return [
      'email'      => ['email', false],
      'created_at' => ['created_at', false],
      'product_name' => ['product_id', false] // Sort by ID effectively groups products
    ];
  }

  protected function column_default($item, $column_name)
  {
    switch ($column_name) {
      case 'product_name':
        $productId = $item['variation_id'] > 0 ? $item['variation_id'] : $item['product_id'];
        $product = wc_get_product($productId);

        if (!$product) {
          return '<span style="color:#d63638;">(Silinmiş Ürün)</span>';
        }

        $editLink = get_edit_post_link($product->get_id());
        $name = $product->get_name();
        if ($item['variation_id'] > 0) {
          $name .= ' <span style="color:#666; font-size:11px;">(Varyasyon)</span>';
        }

        return sprintf('<a href="%s"><strong>%s</strong></a>', esc_url($editLink), $name);

      case 'email':
        return sprintf('<a href="mailto:%1$s">%1$s</a>', esc_attr($item['email']));

      case 'created_at':
        return esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item['created_at'])));

      case 'status':
        $productId = $item['variation_id'] > 0 ? $item['variation_id'] : $item['product_id'];
        $product = wc_get_product($productId);

        if (!$product) return '-';

        return $product->is_in_stock()
          ? '<span style="color:#00a32a; font-weight:bold;">Stokta</span>'
          : '<span style="color:#d63638;">Tükendi</span>';

      case 'actions':
        // Delete action logic
        $deleteLink = wp_nonce_url(
          add_query_arg(['action' => 'delete', 'id' => $item['id']]),
          'delete_stock_notification_' . $item['id']
        );
        return sprintf(
          '<a href="%s" class="button button-small" onclick="return confirm(\'Silmek istediğinize emin misiniz?\');">Sil</a>',
          esc_url($deleteLink)
        );

      default:
        return print_r($item, true);
    }
  }

  protected function column_cb($item)
  {
    return sprintf(
      '<input type="checkbox" name="notification[]" value="%s" />',
      $item['id']
    );
  }

  public function prepare_items()
  {
    $columns = $this->get_columns();
    $hidden = [];
    $sortable = $this->get_sortable_columns();

    $this->_column_headers = [$columns, $hidden, $sortable];

    // Filter: Allow changing per page limit
    $perPage = apply_filters('ecommerce_core_stock_notification_per_page', 20);

    $currentPage = $this->get_pagenum();
    $totalItems = $this->repository->countAll();

    $orderby = !empty($_GET['orderby']) ? $_GET['orderby'] : 'created_at';
    $order = !empty($_GET['order']) ? $_GET['order'] : 'DESC';

    $offset = ($currentPage - 1) * $perPage;

    $this->items = $this->repository->getAll($perPage, $offset, $orderby, $order);

    $this->set_pagination_args([
      'total_items' => $totalItems,
      'per_page'    => $perPage,
      'total_pages' => ceil($totalItems / $perPage)
    ]);
  }
}
