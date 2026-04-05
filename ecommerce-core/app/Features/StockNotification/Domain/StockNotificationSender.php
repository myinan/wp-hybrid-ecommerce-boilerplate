<?php

namespace App\Features\StockNotification\Domain;

use App\Features\StockNotification\Repository\StockWaitlistRepository;
use App\Shared\Mail\MailerInterface;
use App\Shared\Mail\Email\EmailFactory;
use App\Shared\Lang\StaticTranslator\StaticTranslatorInterface;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Worker class processed by Action Scheduler.
 * Sends emails to subscribers and cleans up the list.
 */
class StockNotificationSender
{
  private StockWaitlistRepository $repository;
  private MailerInterface $mailer;
  private EmailFactory $emailFactory;
  private StaticTranslatorInterface $translator;
  private LoggerInterface $logger;

  public function __construct(
    StockWaitlistRepository $repository,
    MailerInterface $mailer,
    EmailFactory $emailFactory,
    StaticTranslatorInterface $translator,
    LoggerInterface $logger
  ) {
    $this->repository = $repository;
    $this->mailer = $mailer;
    $this->emailFactory = $emailFactory;
    $this->translator = $translator;
    $this->logger = $logger;

    // Register the worker method to the action hook
    add_action(StockChangeHandler::ACTION_HOOK, [$this, 'processNotifications'], 10, 2);
  }

  public function processNotifications(int $productId, int $variationId = 0): void
  {
    // 1. Fetch Subscribers
    $subscribers = $this->repository->getByProduct($productId, $variationId);

    if (empty($subscribers)) {
      return;
    }

    // 2. Get Product Info
    $product = wc_get_product($variationId ?: $productId);
    if (!$product || !$product->is_in_stock()) {
      $this->logger->notice('StockNotificationSender: Product not in stock or not found during processing.', [
        'product_id' => $productId,
        'variation_id' => $variationId
      ]);
      return;
    }

    $productName = $product->get_name();
    $productLink = $product->get_permalink();

    // Fetch clean Image URL instead of full HTML tag for better email control
    $imageId = $product->get_image_id();
    $imageUrl = $imageId ? wp_get_attachment_image_url($imageId, 'medium') : '';

    // Fetch Site Logo (ACF Option)
    $logoUrl = function_exists('get_field') ? get_field('theme_header_logo', 'option') : '';
    $siteName = get_bloginfo('name');

    // 3. Prepare Email Subject
    $subjectBase = sprintf('[%s] Beklediğiniz Ürün Stokta: %s', $siteName, $productName);
    $subject = apply_filters('ecommerce_core_stock_notification_subject', $subjectBase, $product, $siteName);

    // 4. Construct Styled HTML Body
    // Using a table-like structure with inline CSS for maximum email client compatibility
    $body = "
      <div style='background-color: #f6f7f8; padding: 40px 20px; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; color: #333333;'>
        <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
          
          <!-- Header: Logo -->
          <div style='background-color: #ffffff; padding: 30px 40px; text-align: center; border-bottom: 1px solid #eeeeee;'>
            " . ($logoUrl ? "<img src='{$logoUrl}' alt='{$siteName}' style='max-width: 150px; height: auto; display: block; margin: 0 auto;' />" : "<h2 style='margin:0;'>{$siteName}</h2>") . "
          </div>

          <!-- Body Content -->
          <div style='padding: 40px;'>
            <h2 style='margin-top: 0; color: #111111; font-size: 24px; text-align: center; margin-bottom: 20px;'>Müjde! Ürün Stoklarda.</h2>
            
            <p style='font-size: 16px; line-height: 1.6; text-align: center; color: #555555; margin-bottom: 30px;'>
              Beklediğiniz <strong>{$productName}</strong> ürünü yeniden stoklarımıza girdi. Tükenmeden hemen satın alabilirsiniz.
            </p>

            <!-- Product Image -->
            " . ($imageUrl ? "
            <div style='text-align: center; margin-bottom: 30px;'>
              <a href='{$productLink}' style='text-decoration: none;'>
                <img src='{$imageUrl}' alt='{$productName}' style='width: 100%; max-width: 250px; height: auto; border-radius: 4px; border: 1px solid #eeeeee;' />
              </a>
            </div>
            " : "") . "

            <!-- Call to Action Button -->
            <div style='text-align: center; margin-bottom: 10px;'>
              <a href='{$productLink}' style='background-color: #111111; color: #ffffff; padding: 16px 32px; text-decoration: none; border-radius: 4px; display: inline-block; font-weight: bold; font-size: 16px; transition: background-color 0.3s ease;'>
                Ürünü Görüntüle
              </a>
            </div>
          </div>

          <!-- Footer -->
          <div style='background-color: #fafafa; padding: 20px; text-align: center; border-top: 1px solid #eeeeee;'>
            <p style='margin: 0; font-size: 12px; color: #999999;'>
              © " . date('Y') . " {$siteName}. Tüm hakları saklıdır.<br>
              Bu e-posta, {$siteName} üzerinden oluşturduğunuz stok alarmı talebine istinaden gönderilmiştir.
            </p>
          </div>
        </div>
      </div>
    ";

    // Filter: Allow themes to replace the entire email HTML
    $body = apply_filters('ecommerce_core_stock_notification_email_body', $body, $product, $siteName);

    // 5. Send Emails
    $sentCount = 0;
    foreach ($subscribers as $sub) {

      // Filter: Allow themes to intercept sending logic (e.g. use SMS instead)
      // Return false to skip default email sending for this subscriber
      if (apply_filters('ecommerce_core_send_stock_notification_email', true, $sub, $product)) {
        $emailObj = $this->emailFactory->create()
          ->to($sub['email'])
          ->subject($subject)
          ->body($body)
          ->headers(['Content-Type: text/html; charset=UTF-8']);

        if ($this->mailer->send($emailObj)) {
          $sentCount++;
        }
      }
    }

    $this->logger->info('StockNotificationSender: Batch processed.', [
      'product_id' => $productId,
      'variation_id' => $variationId,
      'emails_sent' => $sentCount,
      'total_subscribers' => count($subscribers)
    ]);

    // 6. Cleanup Database
    // Filter: Prevent deletion if you want to keep the list for logging
    if (apply_filters('ecommerce_core_cleanup_stock_waitlist', true)) {
      $this->repository->deleteByProduct($productId, $variationId);
    }
  }
}
