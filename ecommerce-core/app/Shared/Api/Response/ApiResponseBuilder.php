<?php

namespace App\Shared\Api\Response;

use WP_REST_Response;
use WP_Error;

/**
 * Standardized REST Response Builder.
 *
 * This class replaces the old StoreApiResponseAdapter.
 * It provides helper methods to return consistent JSON structures for success/error
 * states and handles security headers (Nonces) for the custom theme API.
 *
 * It acts as a factory for WP_REST_Response objects, ensuring consistent
 * formatting (e.g., status codes, message envelopes) across all custom controllers.
 */
class ApiResponseBuilder
{
  /**
   * The nonce action used for REST API authentication.
   * 
   * CRITICAL FIX: We must use 'wp_rest' because the frontend sends this 
   * via the standard 'X-WP-Nonce' header. WordPress core automatically 
   * validates this header against 'wp_rest'. Using a custom string here 
   * causes global 403 Forbidden errors on all endpoints.
   */
  public const NONCE_ACTION = 'wp_rest';

  /**
   * Return a standardized success response.
   *
   * @param mixed $data The resource data (array or object).
   * @param string|null $message Optional success message.
   * @param int $status HTTP Status code (default 200).
   * @return WP_REST_Response
   */
  public function success($data = [], ?string $message = null, int $status = 200): WP_REST_Response
  {
    $responsePayload = $data;

    // If a message is provided, ensure it's part of the response payload.
    // This allows the frontend to display toasts directly from API messages.
    if ($message && is_array($responsePayload)) {
      $responsePayload['message'] = $message;
    }

    // Filter: Globally modify the success payload across the entire theme API
    $responsePayload = apply_filters('ecommerce_core_api_success_payload', $responsePayload, $status, $message);

    $response = new WP_REST_Response($responsePayload, $status);
    return $this->addSecurityHeaders($response);
  }

  /**
   * Return a Created (201) response.
   * Useful for resource creation (e.g. registration, adding to list).
   */
  public function created(array $data = [], ?string $message = null): WP_REST_Response
  {
    return $this->success($data, $message, 201);
  }

  /**
   * Return a "No Content" response (e.g. for DELETE).
   */
  public function noContent(): WP_REST_Response
  {
    $response = new WP_REST_Response(null, 204);
    return $this->addSecurityHeaders($response);
  }

  /**
   * Return a standardized error response.
   *
   * @param string $errorCode Machine readable code (e.g., 'invalid_id').
   * @param string $errorMessage Human readable message.
   * @param int $status HTTP Status code (default 400).
   * @param array $extraData Optional extra context data.
   * @return WP_Error
   */
  public function error(string $errorCode, string $errorMessage, int $status = 400, array $extraData = []): WP_Error
  {
    // We follow the WP REST API standard where status is embedded in data.
    // The REST Server automatically converts WP_Error to a JSON response.
    $errorData = array_merge($extraData, ['status' => $status]);

    // Filter: Globally modify error data contexts
    $errorData = apply_filters('ecommerce_core_api_error_data', $errorData, $errorCode, $errorMessage, $status);

    return new WP_Error(
      $errorCode,
      $errorMessage,
      $errorData
    );
  }

  /**
   * Injects security headers into the response.
   *
   * We send a fresh nonce with every response using the standard X-WP-Nonce header.
   * The frontend api.ts middleware captures this to update its state, preventing
   * stale nonce errors in long-lived sessions (SPA).
   */
  private function addSecurityHeaders(WP_REST_Response $response): WP_REST_Response
  {
    $nonce = wp_create_nonce(self::NONCE_ACTION);

    $headers = [
      'X-WP-Nonce' => $nonce
    ];

    // Filter: Allow child themes to inject custom global HTTP headers
    $headers = apply_filters('ecommerce_core_api_response_headers', $headers, $response);

    foreach ($headers as $key => $value) {
      $response->header($key, $value);
    }

    return $response;
  }
}
