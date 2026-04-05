<?php

namespace App\Features\Legal;

use App\Core\DI\DIContainer;
use App\Features\Legal\LegalTextsAndAgreementsAdminService;
use App\Features\Legal\LegalAgreements\Order\AgreementGeneratorService;
use App\Features\Legal\LegalAgreements\Api\AgreementsStoreApiExtender;
use App\Features\Legal\LegalAgreements\Api\AgreementsValidationHandler;
use App\Features\Legal\LegalAgreements\AgreementsStoreApiService;
use App\Features\Legal\LegalAgreements\Order\AgreementOrderHandler;
use App\Features\Legal\LegalAgreements\Admin\AgreementsOrderDisplayService;
use App\Features\Legal\LegalAgreements\Order\AgreementsEmailService;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Registers all services related to the Legal features (Agreements, Texts, etc.).
 */
class LegalServiceProvider
{
  public function register(DIContainer $container): void
  {
    // --- 1. Shared Admin Settings (Legal Texts & Agreements) ---
    // Registers the ACF Options Page and Field Groups
    $container->register('legal_texts_and_agreements_admin_service', function ($c) {
      return new LegalTextsAndAgreementsAdminService($c->get('language_manager'));
    });

    // --- 2. Sub-Feature: Legal Agreements (Checkout & Orders) ---

    // Logic for generating HTML from templates
    $container->register('agreement_generator_service', function ($c) {
      return new AgreementGeneratorService();
    });

    // Store API Data Injector (Frontend)
    $container->register('agreements_api_extender', function ($c) {
      return new AgreementsStoreApiExtender(
        $c->get('data_translator'),
        $c->get('logger') // Inject Logger
      );
    });

    // Backend Validation Logic
    $container->register('agreements_validation_handler', function ($c) {
      return new AgreementsValidationHandler();
    });

    // API Glue Service (Validation + Extension)
    $container->register('agreements_store_api_service', function ($c) {
      return new AgreementsStoreApiService(
        $c->get('store_api_registry'),
        $c->get('agreements_api_extender'),
        $c->get('agreements_validation_handler')
      );
    });

    // Order Processing Handler (Saves Snapshots)
    $container->register('agreements_order_handler', function ($c) {
      return new AgreementOrderHandler(
        $c->get('agreement_generator_service'),
        $c->get('logger') // Inject Logger
      );
    });

    // Admin Order View (Displays Snapshots)
    $container->register('agreements_order_display_service', function ($c) {
      return new AgreementsOrderDisplayService();
    });

    // Email Injection Service
    $container->register('agreements_email_service', function ($c) {
      return new AgreementsEmailService();
    });
  }
}
