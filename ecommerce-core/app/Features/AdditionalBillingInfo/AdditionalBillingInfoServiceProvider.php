<?php

namespace App\Features\AdditionalBillingInfo;

use App\Core\DI\DIContainer;
use App\Features\AdditionalBillingInfo\Domain\AdditionalBillingInfoValidator;
use App\Features\AdditionalBillingInfo\Repository\AdditionalBillingInfoRepository;
use App\Features\AdditionalBillingInfo\Admin\OrderAdminFields;
use App\Features\AdditionalBillingInfo\Admin\UserProfileBillingFields;

class AdditionalBillingInfoServiceProvider
{
  public function register(DIContainer $container): void
  {
    // 1. Register Validator
    $container->register('additional_billing_info_validator', function ($c) {
      return new AdditionalBillingInfoValidator();
    });

    // 2. Register Repository with Guest Session dependency
    $container->register('additional_billing_info_repository', function ($c) {
      return new AdditionalBillingInfoRepository(
        $c->get('guest_session_manager')
      );
    });

    if (is_admin()) {
      $container->register('billing_info_order_admin', function ($c) {
        return new OrderAdminFields(
          $c->get('additional_billing_info_repository')
        );
      });

      $container->register('billing_info_user_admin', function ($c) {
        return new UserProfileBillingFields(
          $c->get('additional_billing_info_repository'),
          $c->get('additional_billing_info_validator')
        );
      });
    }
  }
}
