<?php

namespace App\Features\Logistics;

use App\Core\DI\DIContainer;

// Delivery Estimation Imports
use App\Features\Logistics\DeliveryEstimation\Domain\EstimationLogic;
use App\Features\Logistics\DeliveryEstimation\Admin\TransitTimeSettings;
use App\Features\Logistics\DeliveryEstimation\Admin\EstimationOrderDisplay;
use App\Features\Logistics\DeliveryEstimation\Api\EstimationStoreApiExtender;
use App\Features\Logistics\DeliveryEstimation\Order\EstimationOrderHandler;
use App\Features\Logistics\DeliveryEstimation\DeliveryEstimationManager;

// Return Availability Imports
use App\Features\Logistics\ReturnAvailability\Domain\ReturnAvailabilityLogic;
use App\Features\Logistics\ReturnAvailability\Api\ReturnAvailabilityStoreApiExtender;
use App\Features\Logistics\ReturnAvailability\ReturnAvailabilityManager;

// Shipment Tracking Imports
use App\Features\Logistics\ShipmentTracking\Domain\ShipmentTrackingRepository;
use App\Features\Logistics\ShipmentTracking\Admin\ShipmentOrderMetaBox;
use App\Features\Logistics\ShipmentTracking\Email\ShipmentTrackingEmailService;

if (!defined('ABSPATH')) {
  exit;
}

class LogisticsServiceProvider
{
  public function register(DIContainer $container): void
  {
    // =========================================================================
    // FEATURE: DELIVERY ESTIMATION
    // =========================================================================

    // 1. Domain Logic
    $container->register('delivery_estimation_logic', function ($c) {
      return new EstimationLogic();
    });

    // 2. Admin UI
    $container->register('transit_time_settings', function ($c) {
      return new TransitTimeSettings();
    });

    if (is_admin()) {
      $container->register('delivery_estimation_admin_display', function ($c) {
        return new EstimationOrderDisplay();
      });
    }

    // 3. API Extender
    $container->register('delivery_estimation_api_extender', function ($c) {
      return new EstimationStoreApiExtender(
        $c->get('delivery_estimation_logic')
      );
    });

    // 4. Order Handler
    $container->register('delivery_estimation_order_handler', function ($c) {
      return new EstimationOrderHandler(
        $c->get('delivery_estimation_logic')
      );
    });

    // 5. Manager
    $container->register('delivery_estimation_manager', function ($c) {
      // Ensure the Order Handler is instantiated so its hooks are active
      $c->get('delivery_estimation_order_handler');

      // Ensure Admin Display is instantiated if in admin context
      if (is_admin()) {
        $c->get('delivery_estimation_admin_display');
      }

      return new DeliveryEstimationManager(
        $c->get('transit_time_settings'),
        $c->get('store_api_registry'),
        $c->get('delivery_estimation_api_extender')
      );
    });

    // =========================================================================
    // FEATURE: RETURN AVAILABILITY
    // =========================================================================

    // 1. Domain Logic
    $container->register('return_availability_logic', function ($c) {
      return new ReturnAvailabilityLogic(
        $c->get('data_translator')
      );
    });

    // 2. API Extender
    $container->register('return_availability_api_extender', function ($c) {
      return new ReturnAvailabilityStoreApiExtender(
        $c->get('return_availability_logic')
      );
    });

    // 3. Manager
    $container->register('return_availability_manager', function ($c) {
      return new ReturnAvailabilityManager(
        $c->get('store_api_registry'),
        $c->get('return_availability_api_extender')
      );
    });

    // =========================================================================
    // FEATURE: SHIPMENT TRACKING
    // =========================================================================

    // 1. Repository
    $container->register('shipment_tracking_repository', function ($c) {
      return new ShipmentTrackingRepository();
    });

    // 2. Admin UI
    if (is_admin()) {
      $container->register('shipment_tracking_admin_ui', function ($c) {
        return new ShipmentOrderMetaBox(
          $c->get('shipment_tracking_repository')
        );
      });
    }

    // 3. Email Service
    $container->register('shipment_tracking_email_service', function ($c) {
      return new ShipmentTrackingEmailService(
        $c->get('shipment_tracking_repository')
      );
    });
  }
}
