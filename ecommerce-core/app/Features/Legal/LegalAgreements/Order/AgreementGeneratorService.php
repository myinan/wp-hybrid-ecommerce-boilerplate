<?php

namespace App\Features\Legal\LegalAgreements\Order;

use WC_Order;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Service responsible for generating the final HTML of legal agreements.
 * This is used exclusively in the backend context when a valid WC_Order exists.
 * 
 * Logic matches the React frontend 'generateAgreementHtml.ts' and Store API 
 * output to ensure consistent price/tax calculation display.
 */
class AgreementGeneratorService
{
  /**
   * Generates the agreement HTML by replacing placeholders.
   */
  public function generate(string $template, WC_Order $order): string
  {
    // 1. Format the template first.
    // Convert database newlines to HTML paragraphs (<p>) and breaks (<br>).
    // This fixes issues where text entered in the "Visual" editor appears as a single block.
    $formattedTemplate = wpautop($template);

    // 2. Decode HTML entities. 
    // This ensures that tags like &lt;h3&gt; are turned back into <h3> 
    // before we perform string replacements.
    $decodedTemplate = html_entity_decode($formattedTemplate, ENT_QUOTES, 'UTF-8');

    $replacements = $this->getReplacements($order);
    $placeholders = array_keys($replacements);
    $values = array_values($replacements);

    return str_replace($placeholders, $values, $decodedTemplate);
  }

  /**
   * Gathers all data points needed for placeholder replacement.
   */
  private function getReplacements(WC_Order $order): array
  {
    // --- 1. Fetch Custom Billing Meta ---
    $customerType = $order->get_meta('_billing_customer_type');
    $tckn = $order->get_meta('_billing_tckn');
    $vkn = $order->get_meta('_billing_vkn');

    // --- 2. Extract Basic Info ---
    $firstName = $order->get_billing_first_name();
    $lastName = $order->get_billing_last_name();
    $fullName = trim("$firstName $lastName");
    $company = $order->get_billing_company();

    // Manual Address Construction
    // Instead of get_formatted_billing_address(), we build it manually
    // to ensure State is always displayed even for countries like Germany.
    $countryCode = $order->get_billing_country();
    $stateCode   = $order->get_billing_state();
    $city        = $order->get_billing_city();
    $postcode    = $order->get_billing_postcode();
    $address1    = $order->get_billing_address_1();
    $address2    = $order->get_billing_address_2();

    // Resolve Country Name
    $countries   = WC()->countries->get_countries();
    $countryName = isset($countries[$countryCode]) ? $countries[$countryCode] : $countryCode;

    // Resolve State Name
    $states      = WC()->countries->get_states($countryCode);
    $stateName   = isset($states[$stateCode]) ? $states[$stateCode] : $stateCode;

    // Build the address string
    $addressParts = [];
    if ($address1) $addressParts[] = $address1;
    if ($address2) $addressParts[] = $address2;

    // Line 3: Postcode City / State
    $line3 = array_filter([$postcode, $city]);
    $line3Str = implode(' ', $line3);
    if ($stateName) {
      $line3Str .= ' / ' . $stateName;
    }
    if ($line3Str) $addressParts[] = $line3Str;

    // Line 4: Country
    if ($countryName) $addressParts[] = $countryName;

    $formattedAddress = implode('<br>', array_map('esc_html', $addressParts));

    // --- 3. Logic for Specific Placeholders & Identity Block ---
    $customerTypeLabel = '';
    $companyNameValue = '';
    $tcknValue = '';
    $vknValue = '';
    $identityBlock = '';
    $buyerNameDisplay = $fullName;

    // Feature Flag
    $isTcknEnabled = defined('ENABLE_TCKN_FIELD') ? ENABLE_TCKN_FIELD : true;

    if ($customerType === 'corporate') {
      $customerTypeLabel = 'Kurumsal';
      $companyNameValue = $company;
      $vknValue = $vkn;

      if (!empty($company)) {
        $buyerNameDisplay = esc_html($company) . ' (Yetkili: ' . esc_html($fullName) . ')';
      } else {
        $buyerNameDisplay = esc_html($fullName);
      }

      $identityBlock = "<strong>Müşteri Tipi:</strong> Kurumsal<br>";
      $identityBlock .= "<strong>Firma Ünvanı:</strong> " . ($company ? esc_html($company) : 'Belirtilmedi') . "<br>";
      $identityBlock .= "<strong>Vergi Kimlik No:</strong> " . ($vkn ? esc_html($vkn) : 'Belirtilmedi');
    } else {
      $customerTypeLabel = 'Bireysel';

      if ($isTcknEnabled) {
        $tcknValue = $tckn;
      }

      $buyerNameDisplay = esc_html($fullName);

      $identityBlock = "<strong>Müşteri Tipi:</strong> Bireysel<br>";

      if ($isTcknEnabled) {
        $identityBlock .= "<strong>TC Kimlik No:</strong> " . ($tckn ? esc_html($tckn) : 'Belirtilmedi');
      }
    }

    // --- 4. Define Replacements ---
    $siteUrl = home_url();
    $siteDomain = parse_url($siteUrl, PHP_URL_HOST);

    $buyerReplacements = [
      '{{buyer_name}}'    => $buyerNameDisplay,
      // Allow HTML in address since we constructed it with br tags and esc_html
      '{{buyer_address}}' => $formattedAddress,
      '{{buyer_phone}}'   => esc_html($order->get_billing_phone()),
      '{{buyer_email}}'   => esc_html($order->get_billing_email()),
      '{{buyer_identity_block}}' => $identityBlock,
      '{{customer_type}}' => esc_html($customerTypeLabel),
      '{{company_name}}'  => esc_html($companyNameValue),
      '{{tckn}}'          => esc_html($tcknValue),
      '{{vkn}}'           => esc_html($vknValue),
    ];
    // Allow themes to append custom buyer fields
    $buyerReplacements = apply_filters('ecommerce_core_agreement_buyer_replacements', $buyerReplacements, $order);

    $sellerReplacements = [
      '{{seller_name}}'    => esc_html(get_field('seller_company_name', 'option') ?: ''),
      '{{seller_address}}' => esc_html(get_field('seller_address', 'option') ?: ''),
      '{{seller_phone}}'   => esc_html(get_field('seller_phone', 'option') ?: ''),
      '{{seller_email}}'   => esc_html(get_field('seller_email', 'option') ?: ''),
      '{{seller_mersis}}'  => esc_html(get_field('seller_mersis', 'option') ?: ''),
      // Site Replacements
      '{{site_url}}'       => esc_url($siteUrl),
      '{{site_domain}}'    => esc_html($siteDomain),
    ];
    $sellerReplacements = apply_filters('ecommerce_core_agreement_seller_replacements', $sellerReplacements);

    $orderReplacements = [
      '{{order_date}}'     => $order->get_date_created() ? esc_html($order->get_date_created()->date('d.m.Y H:i')) : '',
      '{{order_number}}'   => esc_html($order->get_order_number()),
      '{{total_amount}}'   => $order->get_formatted_order_total(),
      '{{payment_method}}' => esc_html($order->get_payment_method_title()),
      '{{order_items_table}}' => $this->generateItemsTableHtml($order),
    ];
    $orderReplacements = apply_filters('ecommerce_core_agreement_order_replacements', $orderReplacements, $order);

    $allReplacements = array_merge($sellerReplacements, $buyerReplacements, $orderReplacements);

    // Final filter for all replacements combined
    return apply_filters('ecommerce_core_agreement_all_replacements', $allReplacements, $order);
  }

  /**
   * Generates the HTML table of products and summary totals.
   */
  private function generateItemsTableHtml(WC_Order $order): string
  {
    $currency = ['currency' => $order->get_currency()];
    $itemsHtml = '';

    // --- 1. Line Items Loop ---
    foreach ($order->get_items() as $item) {
      $productName = esc_html($item->get_name());
      $quantity = $item->get_quantity();

      /**
       * FIX: Individual Line Item Price
       * We use get_total() here which accounts for discounts, and add the total_tax.
       */
      $lineGrossTotal = $item->get_total() + $item->get_total_tax();
      $formattedLinePrice = wc_price($lineGrossTotal, $currency);

      $metaHtml = '';
      if ($item instanceof \WC_Order_Item_Product) {
        $formattedMeta = $item->get_formatted_meta_data();
        if ($formattedMeta) {
          $metaStrings = [];
          foreach ($formattedMeta as $meta) {
            $metaStrings[] = esc_html($meta->display_key) . ': ' . esc_html(strip_tags($meta->display_value));
          }
          if (!empty($metaStrings)) {
            $metaHtml = '<br><small>' . implode(', ', $metaStrings) . '</small>';
          }
        }
      }

      $itemsHtml .= "
        <tr>
          <td style='border: 1px solid #ddd; padding: 8px;'>{$productName}{$metaHtml}</td>
          <td style='border: 1px solid #ddd; padding: 8px; text-align: center;'>{$quantity}</td>
          <td style='border: 1px solid #ddd; padding: 8px; text-align: right;'>{$formattedLinePrice}</td>
        </tr>
      ";
    }

    // --- 2. Summary Rows (Footer) ---
    $footerRows = '';

    // A. Ara Toplam (Sum of items before discount and tax)
    $footerRows .= $this->renderSummaryRow('Ara Toplam', wc_price($order->get_subtotal(), $currency));

    // B. Tax (Vergiler - KDV)
    $tax = $order->get_total_tax();
    if ($tax > 0) {
      $footerRows .= $this->renderSummaryRow('Vergi (KDV)', wc_price($tax, $currency));
    }

    // C. Shipping (Gönderim Ücreti)
    $shipping = $order->get_shipping_total();
    $footerRows .= $this->renderSummaryRow('Gönderim', $shipping > 0 ? wc_price($shipping, $currency) : 'Ücretsiz');

    // D. İndirim (Net)
    $totalDiscount = $order->get_total_discount();
    if ($totalDiscount > 0) {
      $footerRows .= $this->renderSummaryRow('İndirim', '-' . wc_price($totalDiscount, $currency), '#16a34a');
    }

    // E. Payment Method
    $footerRows .= $this->renderSummaryRow('Ödeme Yöntemi', $order->get_payment_method_title());

    // F. Grand Total
    $footerRows .= $this->renderSummaryRow('TOPLAM', '<strong>' . $order->get_formatted_order_total() . '</strong>');

    return "
      <table style='width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 14px;'>
        <thead>
          <tr style='background-color: #f8f8f8;'>
            <th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Ürün</th>
            <th style='border: 1px solid #ddd; padding: 8px; text-align: center;'>Adet</th>
            <th style='border: 1px solid #ddd; padding: 8px; text-align: right;'>Tutar</th>
          </tr>
        </thead>
        <tbody>
          {$itemsHtml}
        </tbody>
        <tfoot>
          {$footerRows}
        </tfoot>
      </table>
    ";
  }

  private function renderSummaryRow(string $label, string $value, string $color = 'inherit'): string
  {
    return "
        <tr>
          <td colspan='2' style='border: 1px solid #ddd; padding: 8px; text-align: right;'><strong>{$label}</strong></td>
          <td style='border: 1px solid #ddd; padding: 8px; text-align: right; color: {$color};'>{$value}</td>
        </tr>
      ";
  }
}
