<?php

namespace App\Features\Legal\LegalAgreements\Order;

if (!defined('ABSPATH')) {
  exit;
}

class AgreementsEmailService
{
  public function __construct()
  {
    add_action('woocommerce_email_customer_details', [$this, 'appendAgreementsToEmail'], 30, 4);
  }

  public function appendAgreementsToEmail($order, $sentToAdmin, $plainText, $email): void
  {
    if ($sentToAdmin || $plainText) {
      return;
    }

    $prelimHtml = $order->get_meta('_static_preliminary_info_form_html');
    $salesHtml = $order->get_meta('_static_distance_sales_agreement_html');

    if (empty($prelimHtml) && empty($salesHtml)) {
      return;
    }

    echo '<div style="margin-top: 40px; padding-top: 20px; border-top: 2px solid #eeeeee;">';
    echo '<h3 style="color: #333333; font-family: sans-serif;">Yasal Bilgilendirme ve Sözleşmeler</h3>';
    echo '<p style="font-size: 12px; color: #666666; font-family: sans-serif;">Bu sözleşmeler sipariş anındaki bilgilerinizle oluşturulmuş kalıcı nüshalardır.</p>';

    if ($prelimHtml) {
      echo '<div style="margin-bottom: 20px; padding: 15px; background-color: #f9f9f9; border: 1px solid #dddddd; font-size: 11px; max-height: 300px; overflow-y: auto;">';
      echo '<strong>Ön Bilgilendirme Formu</strong><hr>' . $prelimHtml;
      echo '</div>';
    }

    if ($salesHtml) {
      echo '<div style="padding: 15px; background-color: #f9f9f9; border: 1px solid #dddddd; font-size: 11px; max-height: 300px; overflow-y: auto;">';
      echo '<strong>Mesafeli Satış Sözleşmesi</strong><hr>' . $salesHtml;
      echo '</div>';
    }

    // Allow themes to append custom agreement HTML to the email block
    do_action('ecommerce_core_email_append_agreements', $order, $sentToAdmin, $plainText, $email);

    echo '</div>';
  }
}
