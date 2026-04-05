<?php

namespace App\Features\User\Domain;

use WP_Error;

/**
 * Validates user input for authentication and profile updates.
 */
class UserValidator
{
  /**
   * Helper to enforce password security rules.
   * Rules: Min 8 chars, at least 1 Uppercase, at least 1 Number.
   *
   * @param string $password
   * @return WP_Error|null Returns WP_Error if invalid, null if valid.
   */
  public function validatePassword(string $password): ?WP_Error
  {
    // Fetch rules, allowing themes to override security stringency
    $rules = apply_filters('ecommerce_core_password_validation_rules', [
      'min_length' => 8,
      'require_uppercase' => true,
      'require_number' => true,
      'error_message' => 'Password must be at least 8 characters long and include at least one uppercase letter and one number.'
    ]);

    $isValid = true;

    if (strlen($password) < $rules['min_length']) {
      $isValid = false;
    }

    if ($rules['require_uppercase'] && !preg_match('/[A-Z]/', $password)) {
      $isValid = false;
    }

    if ($rules['require_number'] && !preg_match('/[0-9]/', $password)) {
      $isValid = false;
    }

    if (!$isValid) {
      return new WP_Error(
        'weak_password',
        $rules['error_message'],
        ['status' => 400]
      );
    }

    return null;
  }
}
