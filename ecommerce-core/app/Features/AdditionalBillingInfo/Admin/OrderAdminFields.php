<?php

namespace App\Features\AdditionalBillingInfo\Admin;

use App\Features\AdditionalBillingInfo\Repository\AdditionalBillingInfoRepository;
use WC_Order;

class OrderAdminFields
{
  private AdditionalBillingInfoRepository $repository;

  public function __construct(AdditionalBillingInfoRepository $repository)
  {
    $this->repository = $repository;
    add_action('woocommerce_admin_order_data_after_billing_address', [$this, 'render'], 10, 1);
  }

  public function render(WC_Order $order): void
  {
    // Allow client themes to completely bypass the rendering of these fields
    if (!apply_filters('ecommerce_core_render_order_admin_billing_info', true, $order)) {
      return;
    }

    $data = $this->repository->getFromOrder($order);

    if (empty($data['type']) && empty($data['tckn']) && empty($data['vkn'])) {
      return;
    }

    $isTcknEnabled = defined('ENABLE_TCKN_FIELD') ? ENABLE_TCKN_FIELD : true;
    $isTcknEnabled = apply_filters('ecommerce_core_enable_tckn_field', $isTcknEnabled);

    // Allow client themes to translate or modify the labels
    $labels = apply_filters('ecommerce_core_order_admin_billing_labels', [
      'title'         => 'Ek Fatura Bilgileri',
      'customer_type' => 'Müşteri Tipi',
      'individual'    => 'Bireysel',
      'corporate'     => 'Kurumsal',
      'tckn'          => 'TCKN',
      'vkn'           => 'VKN',
    ]);

    echo '<div class="order_data_column" style="margin-top: 1rem; clear: both; width: 100%;">';
    echo '<h4>' . esc_html($labels['title']) . '</h4>';

    if (!empty($data['type'])) {
      $displayType = $data['type'] === 'individual' ? $labels['individual'] : $labels['corporate'];
      echo '<p><strong>' . esc_html($labels['customer_type']) . ':</strong> ' . esc_html($displayType) . '</p>';
    }

    if ($isTcknEnabled && !empty($data['tckn'])) {
      echo '<p><strong>' . esc_html($labels['tckn']) . ':</strong> ' . esc_html($data['tckn']) . '</p>';
    }

    if (!empty($data['vkn'])) {
      echo '<p><strong>' . esc_html($labels['vkn']) . ':</strong> ' . esc_html($data['vkn']) . '</p>';
    }

    echo '</div>';
  }
}
