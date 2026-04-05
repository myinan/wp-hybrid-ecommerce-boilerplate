<?php

namespace App\Features\Legal\LegalAgreements\Order;

use App\Features\Legal\LegalAgreements\Order\AgreementGeneratorService;
use App\Shared\Logger\LoggerInterface;
use WC_Order;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles the generation and storage of static legal agreements when an order is created.
 */
class AgreementOrderHandler
{
  private AgreementGeneratorService $generator;
  private LoggerInterface $logger;

  public function __construct(AgreementGeneratorService $generator, LoggerInterface $logger)
  {
    $this->generator = $generator;
    $this->logger = $logger;

    // Hook into classic order creation (Fallback)
    add_action('woocommerce_checkout_order_processed', [$this, 'saveAgreementsToOrder'], 10, 1);

    // Hook into Store API order creation (REQUIRED for React Checkout)
    add_action('woocommerce_store_api_checkout_order_processed', [$this, 'saveAgreementsToOrder'], 10, 1);
  }

  /**
   * Generates and saves the static HTML agreements to the order meta.
   *
   * @param int|WC_Order $orderArg The Order ID (classic) or Order Object (Store API).
   */
  public function saveAgreementsToOrder($orderArg): void
  {
    // Handle both ID (int) and Object (WC_Order)
    $order = is_object($orderArg) ? $orderArg : wc_get_order($orderArg);

    if (!$order) {
      $this->logger->error('AgreementOrderHandler: Failed to retrieve order object.', ['arg' => $orderArg]);
      return;
    }

    // Determine current order locale
    $currentLocale = determine_locale();
    // Extract 'tr' from 'tr_TR'
    $langCode = substr($currentLocale, 0, 2);

    // Get default language code
    $defaultLang = defined('DEFAULT_LANGUAGE') ? DEFAULT_LANGUAGE : 'tr';

    // 1. Fetch Raw Templates based on language
    $prelimTemplate = '';
    $salesTemplate = '';

    if ($langCode === $defaultLang) {
      // Use base keys for default language
      $prelimTemplate = get_field('preliminary_info_template', 'option');
      $salesTemplate = get_field('distance_sales_agreement_template', 'option');
    } else {
      // Use suffixed keys for translation languages
      $prelimTemplate = get_field('preliminary_info_template_' . $langCode, 'option');
      $salesTemplate = get_field('distance_sales_agreement_template_' . $langCode, 'option');

      // Fallback to default if specific translation is missing
      if (empty($prelimTemplate)) {
        $prelimTemplate = get_field('preliminary_info_template', 'option');
      }
      if (empty($salesTemplate)) {
        $salesTemplate = get_field('distance_sales_agreement_template', 'option');
      }
    }

    if (empty($prelimTemplate) || empty($salesTemplate)) {
      $this->logger->error('AgreementOrderHandler: Templates missing during order processing.', [
        'order_id' => $order->get_id(),
        'lang' => $langCode
      ]);
      // We continue to try saving whatever we have
    }

    // 2. Generate Static HTML
    try {
      if ($prelimTemplate) {
        $staticPrelimHtml = $this->generator->generate($prelimTemplate, $order);
        $order->update_meta_data('_static_preliminary_info_form_html', $staticPrelimHtml);
      }

      if ($salesTemplate) {
        $staticSalesHtml = $this->generator->generate($salesTemplate, $order);
        $order->update_meta_data('_static_distance_sales_agreement_html', $staticSalesHtml);
      }

      // 3. Save Dispute Resolution Metadata
      $order->update_meta_data('_legal_agreements_timestamp', current_time('mysql'));
      $order->update_meta_data('_legal_agreements_ip', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
      $order->update_meta_data('_legal_agreements_user_agent', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');

      // Allow themes to generate and save custom agreements
      do_action('ecommerce_core_saved_order_agreements', $order, $langCode, $this->generator);

      // 4. Persist changes
      $order->save();
    } catch (\Exception $e) {
      $this->logger->error('AgreementOrderHandler: Error generating or saving agreements.', [
        'order_id' => $order->get_id(),
        'error' => $e->getMessage()
      ]);
    }
  }
}
