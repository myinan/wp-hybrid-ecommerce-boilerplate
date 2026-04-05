<?php

namespace App\Features\MailingConsent\Api;

use App\Features\MailingConsent\Repository\MailingConsentRepository;
use WP_REST_Request;

if (!defined('ABSPATH')) {
  exit;
}

class MailingConsentHandler
{
  private MailingConsentRepository $repository;

  public function __construct(MailingConsentRepository $repository)
  {
    $this->repository = $repository;
  }

  /**
   * Captures consent from the Store API Checkout payload.
   */
  public function handleStoreApiCheckout($order, WP_REST_Request $request): void
  {
    if (!apply_filters('ecommerce_core_capture_checkout_mailing_consent', true, $order, $request)) {
      return;
    }

    $extensions = $request->get_param('extensions');

    if (isset($extensions['mailing_consent']['subscribed']) && $extensions['mailing_consent']['subscribed'] === true) {
      $billingEmail = $order->get_billing_email();

      if ($billingEmail && is_email($billingEmail)) {
        $this->repository->subscribe($billingEmail, 'checkout');
      }
    }
  }

  /**
   * Captures consent from the custom User Registration endpoint.
   */
  public function handleUserRegistration($userId, $consentData): void
  {
    if (!apply_filters('ecommerce_core_capture_registration_mailing_consent', true, $userId, $consentData)) {
      return;
    }

    if (isset($consentData['subscribed']) && $consentData['subscribed'] === true) {
      $user = get_userdata($userId);
      if ($user) {
        $this->repository->subscribe($user->user_email, 'registration');
      }
    }
  }
}
