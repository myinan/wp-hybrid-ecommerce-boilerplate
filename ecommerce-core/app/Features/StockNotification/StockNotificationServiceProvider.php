<?php

namespace App\Features\StockNotification;

use App\Core\DI\DIContainer;
use App\Features\StockNotification\Domain\StockTableMigration;
use App\Features\StockNotification\Repository\StockWaitlistRepository;
use App\Features\StockNotification\Api\Controllers\StockNotificationController;
use App\Features\StockNotification\Api\StockNotificationApiRegistrar;
use App\Features\StockNotification\Domain\StockChangeHandler;
use App\Features\StockNotification\Domain\StockNotificationSender;
use App\Features\StockNotification\Admin\StockNotificationAdminController;

class StockNotificationServiceProvider
{
  public function register(DIContainer $container): void
  {
    // --- Domain: Database & Repository ---
    $container->register('stock_table_migration', function ($c) {
      return new StockTableMigration();
    });

    $container->register('stock_waitlist_repository', function ($c) {
      return new StockWaitlistRepository(
        $c->get('logger') // Inject Logger
      );
    });

    // --- API Layer ---
    $container->register('stock_notification_controller', function ($c) {
      return new StockNotificationController(
        $c->get('stock_waitlist_repository'),
        $c->get('api_response_builder'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('stock_notification_api_registrar', function ($c) {
      return new StockNotificationApiRegistrar(
        $c->get('stock_notification_controller')
      );
    });

    // --- Business Logic: Scheduler & Sender ---
    // Only register these if WooCommerce is active
    if (class_exists('WooCommerce')) {
      $container->register('stock_change_handler', function ($c) {
        return new StockChangeHandler();
      });

      $container->register('stock_notification_sender', function ($c) {
        return new StockNotificationSender(
          $c->get('stock_waitlist_repository'),
          $c->get('mail_service'),
          $c->get('email_factory'),
          $c->get('static_translator'),
          $c->get('logger') // Inject Logger
        );
      });
    }

    // --- Admin UI ---
    if (is_admin()) {
      $container->register('stock_notification_admin_controller', function ($c) {
        return new StockNotificationAdminController(
          $c->get('stock_waitlist_repository')
        );
      });
    }
  }
}
