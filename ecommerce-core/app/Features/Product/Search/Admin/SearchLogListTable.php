<?php

namespace App\Features\Product\Search\Admin;

use App\Features\Product\Search\Domain\SearchLogRepository;

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('WP_List_Table')) {
  require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class SearchLogListTable extends \WP_List_Table
{
  private SearchLogRepository $repository;

  public function __construct(SearchLogRepository $repository)
  {
    parent::__construct([
      'singular' => 'Search Log',
      'plural'   => 'Search Logs',
      'ajax'     => false
    ]);
    $this->repository = $repository;
  }

  public function get_columns()
  {
    return [
      'query'   => 'Aranan Kelime',
      'hits'    => 'Sonuç Sayısı',
      'time'    => 'Tarih',
      'user_id' => 'Kullanıcı'
    ];
  }

  public function get_sortable_columns()
  {
    return [
      'query'   => ['query', false],
      'hits'    => ['hits', false],
      'time'    => ['time', true], // Default sort
    ];
  }

  protected function column_default($item, $column_name)
  {
    switch ($column_name) {
      case 'query':
        return '<strong>' . esc_html($item['query']) . '</strong>';
      case 'hits':
        $count = (int) $item['hits'];
        $style = $count === 0 ? 'color: #d63638; font-weight: bold;' : 'color: #00a32a;';
        return sprintf('<span style="%s">%d</span>', $style, $count);
      case 'time':
        return esc_html($item['time']); // Stored as formatted datetime in Relevanssi
      case 'user_id':
        $uid = (int) $item['user_id'];
        if ($uid === 0) return 'Ziyaretçi';
        $user = get_userdata($uid);
        return $user ? esc_html($user->display_name) : 'Bilinmeyen (ID: ' . $uid . ')';
      default:
        return print_r($item, true);
    }
  }

  public function prepare_items()
  {
    $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns()];

    // Allow themes to change the items per page
    $perPage = apply_filters('ecommerce_core_search_logs_per_page', 50);
    $currentPage = $this->get_pagenum();
    $totalItems = $this->repository->countAll();

    $orderby = !empty($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'time';
    $order = !empty($_GET['order']) ? sanitize_text_field($_GET['order']) : 'DESC';
    $offset = ($currentPage - 1) * $perPage;

    $this->items = $this->repository->getAll($perPage, $offset, $orderby, $order);

    $this->set_pagination_args([
      'total_items' => $totalItems,
      'per_page'    => $perPage,
      'total_pages' => ceil($totalItems / $perPage)
    ]);
  }
}
