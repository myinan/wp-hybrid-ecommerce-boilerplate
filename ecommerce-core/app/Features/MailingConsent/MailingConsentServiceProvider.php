<?php

namespace App\Features\MailingConsent;

use App\Core\DI\DIContainer;
use App\Features\MailingConsent\Domain\MailingConsentTableMigration;
use App\Features\MailingConsent\Repository\MailingConsentRepository;
use App\Features\MailingConsent\Api\MailingConsentStoreApiExtender;
use App\Features\MailingConsent\Api\MailingConsentHandler;
use App\Features\MailingConsent\Admin\MailingConsentAdminController;
use App\Features\MailingConsent\MailingConsentService;

class MailingConsentServiceProvider
{
  /**
   * Registers all Mailing Consent related services.
   *
   * @param DIContainer $container The DI container instance.
   */
  public function register(DIContainer $container): void
  {
    // 1. Database Migration (Handles custom table creation)
    $container->register('mailing_consent_table_migration', function ($c) {
      return new MailingConsentTableMigration();
    });

    // 2. Repository (Handles DB CRUD operations)
    $container->register('mailing_consent_repository', function ($c) {
      return new MailingConsentRepository(
        $c->get('logger')
      );
    });

    // 3. Store API Extender (Defines the schema for checkout extensions)
    $container->register('mailing_consent_api_extender', function ($c) {
      return new MailingConsentStoreApiExtender();
    });

    // 4. Handler (Logic to process requests from checkout and registration)
    $container->register('mailing_consent_handler', function ($c) {
      return new MailingConsentHandler(
        $c->get('mailing_consent_repository')
      );
    });

    // 5. Main Feature Service (Wires up API extensions and Hooks)
    $container->register('mailing_consent_service', function ($c) {
      return new MailingConsentService(
        $c->get('store_api_registry'),
        $c->get('mailing_consent_api_extender'),
        $c->get('mailing_consent_handler')
      );
    });

    // 6. Admin UI Controller (Registered only in admin context)
    if (is_admin()) {
      $container->register('mailing_consent_admin_controller', function ($c) {
        return new MailingConsentAdminController(
          $c->get('mailing_consent_repository')
        );
      });
    }
  }
}
