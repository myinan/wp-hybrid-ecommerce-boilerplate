<?php

namespace App\Features\CookieConsent;

use App\Core\DI\DIContainer;
use App\Features\CookieConsent\Domain\ScriptInjector;
use App\Features\CookieConsent\Admin\CookieConsentAdminService;

class CookieConsentServiceProvider
{
  public function register(DIContainer $container): void
  {
    // 1. Script Injector (Frontend logic)
    $container->register('cookie_consent_script_injector', function ($c) {
      return new ScriptInjector(
        $c->get('logger')
      );
    });

    // 2. Admin Settings (Backend UI)
    if (is_admin()) {
      $container->register('cookie_consent_admin_service', function ($c) {
        return new CookieConsentAdminService(
          $c->get('language_manager')
        );
      });
    }
  }
}
