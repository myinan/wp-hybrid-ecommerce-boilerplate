<?php

namespace App\Features\AdditionalBillingInfo\Domain;

use Exception;

/**
 * Custom Exception for Additional Billing Info Validation.
 */
class AdditionalBillingValidationException extends Exception
{
  protected string $errorKey;

  public function __construct(string $message, string $errorKey, int $code = 400)
  {
    $this->errorKey = $errorKey;
    parent::__construct($message, $code);
  }

  public function getErrorKey(): string
  {
    return $this->errorKey;
  }
}
