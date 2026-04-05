<?php

namespace App\Features\MailingConsent\Admin;

use App\Features\MailingConsent\Repository\MailingConsentRepository;

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('WP_List_Table')) {
  require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class MailingConsentListTable extends \WP_List_Table
{
  private MailingConsentRepository $repository;

  public function __construct(MailingConsentRepository $repository)
  {
    parent::__construct([
      'singular' => 'Abone',
      'plural'   => 'Aboneler',
      'ajax'     => false
    ]);
    $this->repository = $repository;
  }

  public function get_columns()
  {
    return [
      'cb'         => '<input type="checkbox" />',
      'email'      => 'E-posta',
      'status'     => 'Durum',
      'source'     => 'Kaynak',
      'created_at' => 'Kayıt Tarihi',
      'ip_address' => 'IP Adresi',
    ];
  }

  public function get_sortable_columns()
  {
    return [
      'email'      => ['email', false],
      'status'     => ['status', false],
      'source'     => ['source', false],
      'created_at' => ['created_at', false], // Default sort
    ];
  }

  protected function column_default($item, $column_name)
  {
    switch ($column_name) {
      case 'email':
        return sprintf('<a href="mailto:%1$s"><strong>%1$s</strong></a>', esc_attr($item['email']));

      case 'status':
        if ($item['status'] === 'subscribed') {
          return '<span style="color:#00a32a; font-weight:bold;">Abone</span>';
        }
        return '<span style="color:#d63638;">Ayrıldı</span>';

      case 'source':
        $sourceMap = [
          'checkout' => 'Ödeme Sayfası',
          'registration' => 'Kayıt Formu',
          'footer_form' => 'Footer Formu',
        ];
        return isset($sourceMap[$item['source']]) ? $sourceMap[$item['source']] : esc_html($item['source']);

      case 'created_at':
        return esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item['created_at'])));

      case 'ip_address':
        return esc_html($item['ip_address']);

      default:
        return print_r($item, true);
    }
  }

  protected function column_cb($item)
  {
    return sprintf(
      '<input type="checkbox" name="subscriber[]" value="%s" />',
      $item['id']
    );
  }

  /**
   * Fetch data directly from repository (simulated for now as repo needs this method).
   * We will add `getAll` to the repository in the next step.
   */
  public function prepare_items()
  {
    $columns = $this->get_columns();
    $hidden = [];
    $sortable = $this->get_sortable_columns();

    $this->_column_headers = [$columns, $hidden, $sortable];

    $perPage = 20;
    $currentPage = $this->get_pagenum();

    // We need to add these methods to the Repository in the next step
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
