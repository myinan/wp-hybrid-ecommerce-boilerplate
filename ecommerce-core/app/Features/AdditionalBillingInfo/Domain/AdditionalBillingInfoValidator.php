<?php

namespace App\Features\AdditionalBillingInfo\Domain;

use App\Features\AdditionalBillingInfo\Domain\AdditionalBillingValidationException;

/**
 * Domain Validator for Additional Billing Information.
 * Enforces business rules for TCKN and VKN.
 */
class AdditionalBillingInfoValidator
{
  public const TYPE_INDIVIDUAL = 'individual';
  public const TYPE_CORPORATE = 'corporate';

  /**
   * Validates the additional billing info based on customer type and country.
   *
   * @param string $type Customer type ('individual' or 'corporate').
   * @param string $tckn Turkish Identity Number.
   * @param string $vkn Tax Identification Number.
   * @param string $country Billing Country Code (e.g., 'TR').
   * @throws AdditionalBillingValidationException If validation fails.
   */
  public function validate(string $type, string $tckn, string $vkn, string $country = 'TR'): void
  {
    // If the country is NOT Turkey, we skip TCKN/VKN validation entirely.
    if ($country !== 'TR') {
      return;
    }

    if ($type === self::TYPE_INDIVIDUAL) {
      // Check Feature Flag
      $isTcknEnabled = defined('ENABLE_TCKN_FIELD') ? ENABLE_TCKN_FIELD : true;

      // Only validate TCKN if the feature is enabled
      if ($isTcknEnabled) {
        // TCKN is now optional for individuals. 
        // We only validate the format if the user has actually entered something.
        if (!empty($tckn) && !$this->isValidTckn($tckn)) {
          throw new AdditionalBillingValidationException(
            'TC Kimlik Numarası 11 haneli ve sadece rakamlardan oluşmalıdır.',
            'woocommerce_rest_invalid_tckn',
            400
          );
        }
      }
    } elseif ($type === self::TYPE_CORPORATE) {
      if (empty($vkn)) {
        throw new AdditionalBillingValidationException(
          'Vergi Kimlik Numarası zorunludur.',
          'woocommerce_rest_invalid_vkn',
          400
        );
      }
      if (!$this->isValidVkn($vkn)) {
        throw new AdditionalBillingValidationException(
          'Vergi Kimlik Numarası 10 haneli ve sadece rakamlardan oluşmalıdır.',
          'woocommerce_rest_invalid_vkn',
          400
        );
      }
    } else {
      throw new AdditionalBillingValidationException(
        'Geçersiz müşteri tipi.',
        'woocommerce_rest_invalid_billing_type',
        400
      );
    }
  }

  private function isValidTckn(string $tckn): bool
  {
    return preg_match('/^\d{11}$/', $tckn) === 1;
  }

  private function isValidVkn(string $vkn): bool
  {
    return preg_match('/^\d{10}$/', $vkn) === 1;
  }
}
