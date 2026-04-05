<?php

namespace App\Shared\Ajax;

use App\Shared\Logger\LoggerInterface;

abstract class AbstractAjaxHandler implements AjaxHandlerInterface
{
  protected LoggerInterface $logger;

  public function setLogger(LoggerInterface $logger): void
  {
    $this->logger = $logger;
  }

  protected function verifyNonce(string $nonceValue, string $nonceAction): bool
  {
    $isValid = wp_verify_nonce(sanitize_text_field($nonceValue), $nonceAction);

    if (!$isValid && isset($this->logger)) {
      $this->logger->warning('AjaxHandler: Nonce verification failed.', [
        'action' => $this->getAction(),
        'nonce_action' => $nonceAction,
        'user_id' => get_current_user_id()
      ]);
    }

    return (bool) $isValid;
  }

  /**
   * Gets a sanitized value from the $_POST superglobal.
   *
   * @param string $key The key in the $_POST array.
   * @param callable|null $sanitizer A callable function for sanitization. Defaults to sanitize_text_field.
   * @return mixed|null The sanitized value, or null if the key is not set.
   */
  protected function getPostValue(string $key, ?callable $sanitizer = null)
  {
    if (!isset($_POST[$key])) {
      return null;
    }

    // If no sanitizer is provided, default to sanitize_text_field.
    $sanitizerToUse = $sanitizer ?? 'sanitize_text_field';

    // Additional check to ensure the default string is a valid function
    if (!is_callable($sanitizerToUse)) {
      // Fallback to a safe default if an invalid callable was somehow passed
      $sanitizerToUse = 'sanitize_text_field';
    }

    return $sanitizerToUse(wp_unslash($_POST[$key]));
  }

  protected function sendSuccess(array $data = []): void
  {
    $action = $this->getAction();

    // Filter specifically for this action
    $filteredData = apply_filters("ecommerce_core_ajax_success_data_{$action}", $data);
    // Global filter for all AJAX success responses
    $filteredData = apply_filters('ecommerce_core_ajax_success_data_global', $filteredData, $action);

    wp_send_json_success($filteredData);
  }

  protected function sendError(array $data = []): void
  {
    $action = $this->getAction();

    // Filter specifically for this action
    $filteredData = apply_filters("ecommerce_core_ajax_error_data_{$action}", $data);
    // Global filter for all AJAX error responses
    $filteredData = apply_filters('ecommerce_core_ajax_error_data_global', $filteredData, $action);

    wp_send_json_error($filteredData);
  }
}
