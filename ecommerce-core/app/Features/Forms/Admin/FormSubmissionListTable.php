<?php

namespace App\Features\Forms\Admin;

use App\Features\Forms\Domain\FormSubmissionRepository;

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('WP_List_Table')) {
  require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class FormSubmissionListTable extends \WP_List_Table
{
  private FormSubmissionRepository $repository;

  public function __construct(FormSubmissionRepository $repository)
  {
    parent::__construct([
      'singular' => 'Form Başvurusu',
      'plural'   => 'Form Başvuruları',
      'ajax'     => false
    ]);
    $this->repository = $repository;
  }

  public function get_columns()
  {
    return [
      'cb'         => '<input type="checkbox" />',
      'status'     => 'Durum', // Added Status Column
      'form_type'  => 'Form Türü',
      'name'       => 'Ad Soyad',
      'email'      => 'E-posta',
      'created_at' => 'Tarih',
      'actions'    => 'İşlemler'
    ];
  }

  public function get_sortable_columns()
  {
    return [
      'status'     => ['status', false],
      'form_type'  => ['form_type', false],
      'name'       => ['name', false],
      'email'      => ['email', false],
      'created_at' => ['created_at', false]
    ];
  }

  protected function column_default($item, $column_name)
  {
    // Determine if unread to bold text
    $isUnread = $item['status'] === 'new';
    $style = $isUnread ? 'font-weight:700; color:#1d2327;' : 'color:#50575e;';

    switch ($column_name) {
      case 'status':
        if ($isUnread) {
          return '<span class="dashicons dashicons-marker" style="color:#d63638" title="Yeni"></span> <span style="color:#d63638; font-weight:bold;">Yeni</span>';
        }
        return '<span class="dashicons dashicons-yes" style="color:#00a32a" title="Okundu"></span> <span style="color:#00a32a;">Okundu</span>';

      case 'form_type':
        return sprintf('<span style="%s">%s</span>', $style, esc_html($item['form_type']));

      case 'name':
        $viewUrl = add_query_arg(['page' => 'ecommerce-form-submissions', 'action' => 'view', 'id' => $item['id']], admin_url('admin.php'));
        // Always return link, but styling depends on status
        return sprintf(
          '<a href="%s" class="row-title" style="%s">%s</a>',
          esc_url($viewUrl),
          $style,
          esc_html($item['name'])
        );

      case 'email':
        return $item['email'] ? '<a href="mailto:' . esc_attr($item['email']) . '">' . esc_html($item['email']) . '</a>' : '-';

      case 'created_at':
        return esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item['created_at'])));

      case 'actions':
        $viewUrl = add_query_arg(['page' => 'ecommerce-form-submissions', 'action' => 'view', 'id' => $item['id']], admin_url('admin.php'));
        return sprintf('<a href="%s" class="button button-small">Detay</a>', esc_url($viewUrl));

      default:
        return print_r($item, true);
    }
  }

  protected function column_cb($item)
  {
    return sprintf(
      '<input type="checkbox" name="submission[]" value="%s" />',
      $item['id']
    );
  }

  public function prepare_items()
  {
    $columns = $this->get_columns();
    $hidden = [];
    $sortable = $this->get_sortable_columns();

    $this->_column_headers = [$columns, $hidden, $sortable];

    $perPage = 20;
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
