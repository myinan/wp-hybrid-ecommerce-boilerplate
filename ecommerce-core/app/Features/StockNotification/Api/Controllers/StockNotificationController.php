<?php

namespace App\Features\StockNotification\Api\Controllers;

use App\Features\StockNotification\Repository\StockWaitlistRepository;
use App\Shared\Api\Response\ApiResponseBuilder;
use App\Shared\Logger\LoggerInterface;
use WP_REST_Request;

class StockNotificationController
{
  private StockWaitlistRepository $repository;
  private ApiResponseBuilder $response;
  private LoggerInterface $logger;

  public function __construct(
    StockWaitlistRepository $repository,
    ApiResponseBuilder $response,
    LoggerInterface $logger
  ) {
    $this->repository = $repository;
    $this->response = $response;
    $this->logger = $logger;
  }

  public function subscribe(WP_REST_Request $request)
  {
    $email = sanitize_email($request->get_param('email'));
    $productId = (int) $request->get_param('product_id');
    $variationId = (int) $request->get_param('variation_id'); // Optional, defaults to 0

    // Security fields
    $honeypot = $request->get_param('nickname');
    $timestamp = (int) $request->get_param('form_load_timestamp');

    // 1. Security Check (Honeypot & Timing)
    // Filter: Allow themes to skip security checks (e.g., for automated testing)
    if (!apply_filters('ecommerce_core_skip_stock_notification_security_check', false)) {
      $securityCheck = $this->checkSecurity($honeypot, $timestamp);
      if ($securityCheck !== true) {
        return $securityCheck;
      }
    }

    // 2. Validation
    if (!is_email($email)) {
      return $this->response->error('invalid_email', 'Lütfen geçerli bir e-posta adresi giriniz.', 400);
    }

    if (!$productId) {
      return $this->response->error('invalid_product', 'Ürün bulunamadı.', 400);
    }

    // Verify product existence
    $product = wc_get_product($variationId ?: $productId);
    if (!$product) {
      return $this->response->error('not_found', 'Ürün mevcut değil.', 404);
    }

    // 3. Logic: Ensure correct ID mapping
    // If user passed a variation ID, ensure productId is actually the parent
    if ($variationId > 0) {
      $variation = wc_get_product($variationId);
      if ($variation && $variation->is_type('variation')) {
        $productId = $variation->get_parent_id();
      }
    }

    // 4. Save to Repository
    $success = $this->repository->add($email, $productId, $variationId);

    if ($success) {
      return $this->response->success(['message' => 'Stok bildirimi başarıyla oluşturuldu.']);
    }

    return $this->response->error('db_error', 'Kayıt sırasında bir hata oluştu.', 500);
  }

  /**
   * Performs honeypot and timing checks.
   */
  private function checkSecurity(?string $honeypot, int $timestamp)
  {
    // A. Honeypot Check
    // If the hidden field is filled, it's likely a bot. Return fake success.
    if (!empty($honeypot)) {
      $this->logger->info('StockNotification: Spam detected (Honeypot).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->success(['message' => 'Success']);
    }

    // B. Timing Guard
    $currentTime = time();

    // Ensure timestamp exists
    if (empty($timestamp)) {
      $this->logger->info('StockNotification: Spam detected (Missing Timestamp).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->error('spam_detected', 'Invalid form session.', 400);
    }

    // Check if submission is too fast (e.g., < 2 seconds)
    // This prevents automated scripts that fill and submit instantly
    if (abs($currentTime - $timestamp) < 2) {
      $this->logger->info('StockNotification: Spam detected (Fast Submission).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->error('spam_detected', 'Submission was too fast.', 400);
    }

    return true;
  }
}
