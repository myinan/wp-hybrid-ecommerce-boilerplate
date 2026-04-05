<?php

namespace App\Features\Legal\LegalAgreements\Api;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use WP_REST_Request;
use WC_Order;

if (!defined('ABSPATH')) {
  exit;
}

class AgreementsValidationHandler
{
  public function validateAgreements(WC_Order $order, WP_REST_Request $request): void
  {
    // Allow themes to bypass agreement validation (e.g. for B2B wholesale users)
    if (apply_filters('ecommerce_core_skip_legal_agreements_validation', false, $order, $request)) {
      return;
    }

    $extensions = $request->get_param('extensions');

    if (!isset($extensions['legal_agreements']['agreed']) || $extensions['legal_agreements']['agreed'] !== true) {
      throw new RouteException(
        'woocommerce_rest_legal_agreements_required',
        'Devam etmek için Ön Bilgilendirme Formu ve Mesafeli Satış Sözleşmesini kabul etmelisiniz.',
        400
      );
    }
  }
}
