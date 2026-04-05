<?php

namespace App\Features\Legal\LegalAgreements\Admin;

use WC_Order;

if (!defined('ABSPATH')) {
  exit;
}

class AgreementsOrderDisplayService
{
  public function __construct()
  {
    add_action('add_meta_boxes', [$this, 'addMetaBox']);
  }

  public function addMetaBox(): void
  {
    add_meta_box(
      'order_legal_agreements',
      'Yasal Sözleşmeler (Snapshots)',
      [$this, 'renderMetaBox'],
      'shop_order',
      'normal',
      'default'
    );
    add_meta_box(
      'order_legal_agreements',
      'Yasal Sözleşmeler (Snapshots)',
      [$this, 'renderMetaBox'],
      'woocommerce_page_wc-orders',
      'normal',
      'default'
    );
  }

  public function renderMetaBox($post_or_order_object): void
  {
    $order = ($post_or_order_object instanceof WC_Order) ? $post_or_order_object : wc_get_order($post_or_order_object->ID);

    if (!$order) return;

    $prelimHtml = $order->get_meta('_static_preliminary_info_form_html');
    $salesHtml = $order->get_meta('_static_distance_sales_agreement_html');
    $timestamp = $order->get_meta('_legal_agreements_timestamp');

    if (empty($prelimHtml) && empty($salesHtml)) {
      echo '<p>Bu sipariş için kaydedilmiş sözleşme bulunamadı.</p>';
      return;
    }

    echo '<div style="margin-bottom: 15px;"><strong>Oluşturulma Tarihi:</strong> ' . esc_html($timestamp) . '</div>';

    if ($prelimHtml) {
      echo '<details style="margin-bottom: 10px; border: 1px solid #ccc; padding: 10px;">';
      echo '<summary style="cursor: pointer; font-weight: bold;">Ön Bilgilendirme Formu (Görüntüle)</summary>';
      echo '<div style="margin-top: 10px; max-height: 300px; overflow-y: auto; background: #fff; padding: 10px; border: 1px solid #eee;">';
      echo wp_kses_post($prelimHtml);
      echo '</div>';
      echo '</details>';
    }

    if ($salesHtml) {
      echo '<details style="border: 1px solid #ccc; padding: 10px;">';
      echo '<summary style="cursor: pointer; font-weight: bold;">Mesafeli Satış Sözleşmesi (Görüntüle)</summary>';
      echo '<div style="margin-top: 10px; max-height: 300px; overflow-y: auto; background: #fff; padding: 10px; border: 1px solid #eee;">';
      echo wp_kses_post($salesHtml);
      echo '</div>';
      echo '</details>';
    }

    // Allow themes to render custom snapshots in the admin box
    do_action('ecommerce_core_render_order_legal_agreements', $order);
  }
}
