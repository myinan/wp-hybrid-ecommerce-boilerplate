<?php

namespace App\Features\Forms;

use App\Core\DI\DIContainer;
use App\Features\Forms\Domain\FormSubmissionRepository;
use App\Features\Forms\Domain\FormTableMigration;
use App\Features\Forms\Api\Controllers\ContactFormController;
use App\Features\Forms\Api\Controllers\FranchiseFormController;
use App\Features\Forms\Api\Controllers\CatalogueFormController;
use App\Features\Forms\Api\FormsApiRegistrar;
use App\Features\Forms\Admin\FormSubmissionAdminController;

class FormsServiceProvider
{
  public function register(DIContainer $container): void
  {
    // 1. Register Database Migration Service
    $container->register('form_table_migration', function ($c) {
      return new FormTableMigration();
    });

    // 2. Register Repository
    $container->register('form_submission_repository', function ($c) {
      return new FormSubmissionRepository(
        $c->get('logger') // Inject Logger
      );
    });

    // 3. Register Controllers (API)
    $container->register('contact_form_controller', function ($c) {
      return new ContactFormController(
        $c->get('api_response_builder'),
        $c->get('mail_service'),
        $c->get('email_factory'),
        $c->get('language_manager'),
        $c->get('form_submission_repository'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('franchise_form_controller', function ($c) {
      return new FranchiseFormController(
        $c->get('api_response_builder'),
        $c->get('mail_service'),
        $c->get('email_factory'),
        $c->get('language_manager'),
        $c->get('form_submission_repository'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('catalogue_form_controller', function ($c) {
      return new CatalogueFormController(
        $c->get('api_response_builder'),
        $c->get('mail_service'),
        $c->get('email_factory'),
        $c->get('language_manager'),
        $c->get('form_submission_repository'),
        $c->get('logger') // Inject Logger
      );
    });

    // 4. Register Admin UI Controller (Definition Only)
    if (is_admin()) {
      $container->register('form_submission_admin_controller', function ($c) {
        return new FormSubmissionAdminController(
          $c->get('form_submission_repository')
        );
      });
    }

    // 5. Register API Routes
    $container->register('forms_api_registrar', function ($c) {
      return new FormsApiRegistrar(
        $c->get('contact_form_controller'),
        $c->get('franchise_form_controller'),
        $c->get('catalogue_form_controller')
      );
    });
  }
}
