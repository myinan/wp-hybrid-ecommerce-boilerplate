<?php

namespace App\Features\Checkout\StoreApiExtensions\AdditionalBillingInfo;

use App\Features\AdditionalBillingInfo\Repository\AdditionalBillingInfoRepository;
use App\Features\AdditionalBillingInfo\Domain\AdditionalBillingInfoValidator;
use App\Features\AdditionalBillingInfo\Domain\AdditionalBillingValidationException;
use App\Shared\Logger\LoggerInterface;
use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use WP_REST_Request;
use WC_Order;

class AdditionalBillingInfoHandler
{
  private AdditionalBillingInfoRepository $additionalBillingInfoRepository;
  private AdditionalBillingInfoValidator $validator;
  private LoggerInterface $logger;

  public function __construct(
    AdditionalBillingInfoRepository $additionalBillingInfoRepository,
    AdditionalBillingInfoValidator $validator,
    LoggerInterface $logger
  ) {
    $this->additionalBillingInfoRepository = $additionalBillingInfoRepository;
    $this->validator = $validator;
    $this->logger = $logger;
  }

  public function updateSessionFromApiRequest($object, WP_REST_Request $request): void
  {
    if (!apply_filters('ecommerce_core_update_session_billing_info', true, $request, $object)) {
      return;
    }

    $extensions = $request->get_param('extensions');

    if (isset($extensions['additional_billing_info']) && is_array($extensions['additional_billing_info'])) {
      $data = $extensions['additional_billing_info'];
      // Updates session data without persisting to User Meta
      $this->additionalBillingInfoRepository->saveToSession($data);
    }
  }

  public function validateCheckout(WC_Order $order, WP_REST_Request $request): void
  {
    if (!apply_filters('ecommerce_core_validate_checkout_billing_info', true, $order, $request)) {
      return;
    }

    $data = $this->additionalBillingInfoRepository->getFromSession();
    $country = $order->get_billing_country();

    // Fallback: If country is somehow missing at this stage, assume TR.
    // Given Store API flow, address should be present by validation time.
    $country = $country ?: 'TR';

    try {
      $this->validator->validate($data['type'], $data['tckn'], $data['vkn'], $country);
    } catch (AdditionalBillingValidationException $e) {
      // Log validation failure for debugging customer issues
      $this->logger->warning('Checkout Validation Failed: Additional Billing Info', [
        'error_key' => $e->getErrorKey(),
        'message' => $e->getMessage(),
        'data' => $data, // Be careful with PII here, maybe mask TCKN in future
        'order_id' => $order->get_id()
      ]);

      throw new RouteException(
        $e->getErrorKey(),
        $e->getMessage(),
        400
      );
    } catch (\Exception $e) {
      $this->logger->error('Checkout System Error: Additional Billing Info', [
        'message' => $e->getMessage(),
        'order_id' => $order->get_id()
      ]);

      throw new RouteException(
        'woocommerce_rest_invalid_billing_info',
        $e->getMessage(),
        400
      );
    }
  }

  public function saveFieldsToOrder(WC_Order $order): void
  {
    if (!apply_filters('ecommerce_core_save_billing_info_to_order', true, $order)) {
      return;
    }

    $data = $this->additionalBillingInfoRepository->getFromSession();
    $country = $order->get_billing_country();
    $isTcknEnabled = defined('ENABLE_TCKN_FIELD') ? ENABLE_TCKN_FIELD : true;
    $isTcknEnabled = apply_filters('ecommerce_core_enable_tckn_field', $isTcknEnabled);

    // Logic: If Country is NOT Turkey, clear TCKN/VKN fields regardless of session data.
    if ($country !== 'TR') {
      $data['tckn'] = '';
      $data['vkn'] = '';
    }

    // Logic: If TCKN is disabled via config, force it to empty string.
    // This ensures data hygiene even if the API received a value.
    if (!$isTcknEnabled) {
      $data['tckn'] = '';
    }

    $payload = apply_filters('ecommerce_core_order_billing_info_payload', [
      'customer_type' => $data['type'], // We still save customer type (individual/corporate) globally
      'tckn'          => $data['tckn'],
      'vkn'           => $data['vkn']
    ], $order, $data);

    $this->additionalBillingInfoRepository->saveToOrder($order, $payload);
  }

  public function syncUserMetaFromOrder($order_arg): void
  {
    $order = is_object($order_arg) ? $order_arg : wc_get_order($order_arg);

    if (!$order || !$order->get_customer_id()) {
      return;
    }

    if (!apply_filters('ecommerce_core_sync_billing_info_to_user', true, $order)) {
      return;
    }

    $data = $this->additionalBillingInfoRepository->getFromOrder($order);

    $payload = apply_filters('ecommerce_core_user_billing_info_payload', [
      'customer_type' => $data['type'],
      'tckn'          => $data['tckn'],
      'vkn'           => $data['vkn']
    ], $order, $data);

    // Write session (now order) data to user meta
    // Note: The repository's saveToUser method will also clear the session, ensuring a clean state.
    $this->additionalBillingInfoRepository->saveToUser($order->get_customer_id(), $payload);
  }

  /**
   * Clears session data on login/logout events.
   */
  public function clearDataFromSession(): void
  {
    $this->additionalBillingInfoRepository->clearDataFromSession();
  }
}
