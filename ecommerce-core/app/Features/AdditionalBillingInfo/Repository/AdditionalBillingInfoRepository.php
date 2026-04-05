<?php

namespace App\Features\AdditionalBillingInfo\Repository;

use App\Shared\Session\GuestSessionManager;
use WC_Order;

/**
 * Repository for accessing and persisting Additional Billing Info (TCKN/VKN).
 * Handles User Meta (Logged in) and Guest Session (Cookie/Transient).
 */
class AdditionalBillingInfoRepository
{
  private GuestSessionManager $guestSession;

  private const SESSION_KEY = 'additional_billing_info';

  private const KEY_TYPE = 'billing_customer_type';
  private const KEY_TCKN = 'billing_tckn';
  private const KEY_VKN  = 'billing_vkn';

  private const ORDER_KEY_TYPE = '_billing_customer_type';
  private const ORDER_KEY_TCKN = '_billing_tckn';
  private const ORDER_KEY_VKN  = '_billing_vkn';

  public function __construct(GuestSessionManager $guestSession)
  {
    $this->guestSession = $guestSession;
  }

  public function sanitize(array $data): array
  {
    $cleanData = [
      'type' => isset($data['customer_type']) && in_array($data['customer_type'], ['individual', 'corporate'])
        ? $data['customer_type']
        : 'individual',
      'tckn' => isset($data['tckn']) ? preg_replace('/[^0-9]/', '', $data['tckn']) : '',
      'vkn'  => isset($data['vkn']) ? preg_replace('/[^0-9]/', '', $data['vkn']) : '',
    ];

    return apply_filters('ecommerce_core_additional_billing_info_sanitized_data', $cleanData, $data);
  }

  public function saveToSession(array $data): void
  {
    $cleanData = $this->sanitize($data);
    $this->guestSession->set(self::SESSION_KEY, $cleanData);
  }

  public function getFromSession(): array
  {
    $data = $this->guestSession->get(self::SESSION_KEY);

    if (!is_array($data)) {
      $data = $this->getDefaults();
    } else {
      // We merge with defaults, but also keep any extra fields that were stored in the session
      $data = array_merge($this->getDefaults(), $data);
    }

    return apply_filters('ecommerce_core_additional_billing_info_from_session', $data);
  }

  public function clearDataFromSession(): void
  {
    $this->guestSession->delete(self::SESSION_KEY);
  }

  public function saveToUser(int $userId, array $data): void
  {
    $cleanData = $this->sanitize($data);

    update_user_meta($userId, self::KEY_TYPE, $cleanData['type']);

    if ($cleanData['type'] === 'individual') {
      update_user_meta($userId, self::KEY_TCKN, $cleanData['tckn']);
      update_user_meta($userId, self::KEY_VKN, '');
    } else {
      update_user_meta($userId, self::KEY_VKN, $cleanData['vkn']);
      update_user_meta($userId, self::KEY_TCKN, '');
    }

    // ACTION HOOK: Allow themes to save custom fields (like age) to user meta
    do_action('ecommerce_core_saved_user_billing_info', $userId, $cleanData, $data);

    $this->clearDataFromSession();
  }

  public function getFromUser(int $userId): array
  {
    $data = [
      'type' => get_user_meta($userId, self::KEY_TYPE, true),
      'tckn' => get_user_meta($userId, self::KEY_TCKN, true),
      'vkn'  => get_user_meta($userId, self::KEY_VKN, true),
    ];

    return apply_filters('ecommerce_core_additional_billing_info_from_user', $data, $userId);
  }

  public function saveToOrder(WC_Order $order, array $data): void
  {
    $cleanData = $this->sanitize($data);

    $order->update_meta_data(self::ORDER_KEY_TYPE, $cleanData['type']);

    if ($cleanData['type'] === 'individual') {
      $order->update_meta_data(self::ORDER_KEY_TCKN, $cleanData['tckn']);
      $order->update_meta_data(self::ORDER_KEY_VKN, '');
    } else {
      $order->update_meta_data(self::ORDER_KEY_VKN, $cleanData['vkn']);
      $order->update_meta_data(self::ORDER_KEY_TCKN, '');
    }

    // ACTION HOOK: Allow themes to save custom fields (like age) to order meta
    do_action('ecommerce_core_saved_order_billing_info', $order, $cleanData, $data);
  }

  public function getFromOrder(WC_Order $order): array
  {
    $data = [
      'type' => $order->get_meta(self::ORDER_KEY_TYPE),
      'tckn' => $order->get_meta(self::ORDER_KEY_TCKN),
      'vkn'  => $order->get_meta(self::ORDER_KEY_VKN),
    ];

    return apply_filters('ecommerce_core_additional_billing_info_from_order', $data, $order);
  }

  public function getEffectiveData(): array
  {
    $data = $this->getDefaults();

    if (is_user_logged_in()) {
      $userData = $this->getFromUser(get_current_user_id());
      $data = array_merge($data, array_filter($userData));
    }

    $sessionData = $this->guestSession->get(self::SESSION_KEY);
    if ($sessionData && is_array($sessionData)) {
      $data = array_merge($data, $sessionData);
    }

    return apply_filters('ecommerce_core_additional_billing_info_effective_data', $data);
  }

  private function getDefaults(): array
  {
    return [
      'type' => 'individual',
      'tckn' => '',
      'vkn'  => '',
    ];
  }
}
