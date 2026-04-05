<?php

namespace App\Features\User\Api\Controllers;

use WP_REST_Request;
use WC_Customer;
use App\Features\User\Domain\UserValidator;
use App\Features\AdditionalBillingInfo\Repository\AdditionalBillingInfoRepository;
use App\Shared\Api\Response\ApiResponseBuilder;

class ProfileController
{
  private string $namespace;
  private UserValidator $validator;
  private AdditionalBillingInfoRepository $additionalBillingInfoRepository;
  private ApiResponseBuilder $response;

  public function __construct(
    string $namespace,
    UserValidator $validator,
    AdditionalBillingInfoRepository $additionalBillingInfoRepository,
    ApiResponseBuilder $response
  ) {
    $this->namespace = $namespace;
    $this->validator = $validator;
    $this->additionalBillingInfoRepository = $additionalBillingInfoRepository;
    $this->response = $response;
  }

  public function registerRoutes(): void
  {
    // GET Profile
    register_rest_route($this->namespace, '/user/profile', [
      'methods' => \WP_REST_Server::READABLE,
      'callback' => [$this, 'getUserProfile'],
      'permission_callback' => fn() => is_user_logged_in(),
    ]);

    // POST Update Profile
    register_rest_route($this->namespace, '/user/profile', [
      'methods' => \WP_REST_Server::CREATABLE,
      'callback' => [$this, 'updateUserProfile'],
      'permission_callback' => fn() => is_user_logged_in(),
    ]);
  }

  public function getUserProfile()
  {
    $userId = get_current_user_id();
    $customer = new WC_Customer($userId);

    // Use Repository to fetch custom data from User Meta
    $additionalInfo = $this->additionalBillingInfoRepository->getFromUser($userId);

    // --- FETCH ORDERS DATA ---
    $ordersData = [];
    if (class_exists('WooCommerce')) {

      $orderQueryArgs = [
        'customer_id' => $userId,
        'limit' => -1,
        // Excluded 'failed' status to keep the history clean for the customer
        'status' => ['pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded'],
      ];

      // Filter: Allow themes to modify the order query (e.g. limit to 10 recent orders)
      $orderQueryArgs = apply_filters('ecommerce_core_user_orders_query_args', $orderQueryArgs, $userId);

      $customerOrders = wc_get_orders($orderQueryArgs);

      foreach ($customerOrders as $order) {
        $ordersData[] = [
          'id' => $order->get_id(),
          'order_number' => $order->get_order_number(),
          'order_key' => $order->get_order_key(),
          'status' => $order->get_status(),
          'date_created' => $order->get_date_created() ? $order->get_date_created()->format('c') : '',
          'total' => $order->get_formatted_order_total(),
          'item_count' => $order->get_item_count(),
          'currency' => $order->get_currency(),
        ];
      }
    }

    $data = [
      'id' => $userId,
      'first_name' => $customer->get_first_name(),
      'last_name' => $customer->get_last_name(),
      'email' => $customer->get_email(),
      'display_name' => $customer->get_display_name(),

      'billing_address' => [
        'first_name' => $customer->get_billing_first_name(),
        'last_name' => $customer->get_billing_last_name(),
        'company' => $customer->get_billing_company(),
        'address_1' => $customer->get_billing_address_1(),
        'address_2' => $customer->get_billing_address_2(),
        'city' => $customer->get_billing_city(),
        'state' => $customer->get_billing_state(),
        'postcode' => $customer->get_billing_postcode(),
        'country' => $customer->get_billing_country(),
        'phone' => $customer->get_billing_phone(),
        'email' => $customer->get_billing_email(),
      ],

      'additional_billing_info' => [
        'customer_type' => $additionalInfo['type'],
        'tckn' => $additionalInfo['tckn'],
        'vkn' => $additionalInfo['vkn'],
      ],

      'shipping_address' => [
        'first_name' => $customer->get_shipping_first_name(),
        'last_name' => $customer->get_shipping_last_name(),
        'company' => $customer->get_shipping_company(),
        'address_1' => $customer->get_shipping_address_1(),
        'address_2' => $customer->get_shipping_address_2(),
        'city' => $customer->get_shipping_city(),
        'state' => $customer->get_shipping_state(),
        'postcode' => $customer->get_shipping_postcode(),
        'country' => $customer->get_shipping_country(),
        'phone' => $customer->get_shipping_phone(),
      ],

      'orders' => $ordersData,
    ];

    // Filter: Allow appending custom user meta to the profile response
    $data = apply_filters('ecommerce_core_user_profile_data', $data, $customer);

    return $this->response->success($data);
  }

  public function updateUserProfile(WP_REST_Request $request)
  {
    $userId = get_current_user_id();
    $customer = new WC_Customer($userId);
    $params = $request->get_json_params();

    // 1. Basic Info
    if (isset($params['first_name'])) $customer->set_first_name(sanitize_text_field($params['first_name']));
    if (isset($params['last_name'])) $customer->set_last_name(sanitize_text_field($params['last_name']));
    if (isset($params['display_name'])) $customer->set_display_name(sanitize_text_field($params['display_name']));
    if (isset($params['email']) && is_email($params['email'])) {
      $customer->set_email($params['email']);
    }

    // 2. Billing Address
    if (isset($params['billing_address']) && is_array($params['billing_address'])) {
      $billing = $params['billing_address'];
      if (isset($billing['first_name'])) $customer->set_billing_first_name(sanitize_text_field($billing['first_name']));
      if (isset($billing['last_name'])) $customer->set_billing_last_name(sanitize_text_field($billing['last_name']));
      if (isset($billing['company'])) $customer->set_billing_company(sanitize_text_field($billing['company']));
      if (isset($billing['address_1'])) $customer->set_billing_address_1(sanitize_text_field($billing['address_1']));
      if (isset($billing['address_2'])) $customer->set_billing_address_2(sanitize_text_field($billing['address_2']));
      if (isset($billing['city'])) $customer->set_billing_city(sanitize_text_field($billing['city']));
      if (isset($billing['state'])) $customer->set_billing_state(sanitize_text_field($billing['state']));
      if (isset($billing['postcode'])) $customer->set_billing_postcode(sanitize_text_field($billing['postcode']));
      if (isset($billing['country'])) $customer->set_billing_country(sanitize_text_field($billing['country']));
      if (isset($billing['phone'])) $customer->set_billing_phone(sanitize_text_field($billing['phone']));
      if (isset($billing['email'])) $customer->set_billing_email(sanitize_email($billing['email']));
    }

    // 3. Additional Billing Info (Custom fields handled by repository)
    if (isset($params['additional_billing_info']) && is_array($params['additional_billing_info'])) {
      $this->additionalBillingInfoRepository->saveToUser($userId, $params['additional_billing_info']);
    }

    // 4. Shipping Address
    if (isset($params['shipping_address']) && is_array($params['shipping_address'])) {
      $shipping = $params['shipping_address'];
      if (isset($shipping['first_name'])) $customer->set_shipping_first_name(sanitize_text_field($shipping['first_name']));
      if (isset($shipping['last_name'])) $customer->set_shipping_last_name(sanitize_text_field($shipping['last_name']));
      if (isset($shipping['company'])) $customer->set_shipping_company(sanitize_text_field($shipping['company']));
      if (isset($shipping['address_1'])) $customer->set_shipping_address_1(sanitize_text_field($shipping['address_1']));
      if (isset($shipping['address_2'])) $customer->set_shipping_address_2(sanitize_text_field($shipping['address_2']));
      if (isset($shipping['city'])) $customer->set_shipping_city(sanitize_text_field($shipping['city']));
      if (isset($shipping['state'])) $customer->set_shipping_state(sanitize_text_field($shipping['state']));
      if (isset($shipping['postcode'])) $customer->set_shipping_postcode(sanitize_text_field($shipping['postcode']));
      if (isset($shipping['country'])) $customer->set_shipping_country(sanitize_text_field($shipping['country']));
      if (isset($shipping['phone'])) $customer->set_shipping_phone(sanitize_text_field($shipping['phone']));
    }

    // 5. Password Change Logic
    if (!empty($params['password_current']) && !empty($params['password_new'])) {
      $user = wp_get_current_user();
      if (!wp_check_password($params['password_current'], $user->user_pass, $user->ID)) {
        return $this->response->error('incorrect_password', 'Current password is incorrect.', 400);
      }

      $validationError = $this->validator->validatePassword($params['password_new']);
      if ($validationError) {
        return $this->response->error(
          $validationError->get_error_code(),
          $validationError->get_error_message(),
          400
        );
      }

      wp_set_password($params['password_new'], $userId);
    }

    $customer->save();

    // Action: Allow themes to capture and save custom profile fields sent in the request
    do_action('ecommerce_core_update_user_profile', $userId, $params);

    // Trigger cart total recalculation in case addresses changed tax calculations
    if (function_exists('WC') && WC()->cart) {
      WC()->cart->calculate_totals();
    }

    return $this->getUserProfile();
  }
}
