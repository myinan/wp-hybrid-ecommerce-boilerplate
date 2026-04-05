<?php

namespace App\Core;

// --- DI Container ---
use App\Core\DI\DIContainer;

// --- Core Service Classes ---
use App\Core\EnqueueAssets;
use App\Core\OptimizeWP;
use App\Core\OptimizeWC;
use App\Core\WPRestrictions;
use App\Core\WPSecurity;
use App\Core\View;
use App\Core\ScriptLocalizationService;
use App\Core\Seo\SchemaGeneratorService;
use App\Core\TemplateLoader;

// --- Theme Setup Sub-Services (Now simply Setup) ---
use App\Core\Setup\EnvironmentSetup;
use App\Core\Setup\RoutingService;
use App\Core\Setup\QueryService;
use App\Core\Setup\TemplateService;
use App\Core\Setup\NavigationService;

class CoreServiceProvider
{
  /**
   * Registers the core services of the application.
   *
   * @param DIContainer $container The DI container instance.
   */
  public function register(DIContainer $container): void
  {
    // --- Template Loader ---
    $container->register('template_loader', function ($c) {
      return new TemplateLoader();
    });

    // --- Setup Sub-Services ---
    $container->register('environment_setup', function ($c) {
      return new EnvironmentSetup();
    });

    $container->register('routing_service', function ($c) {
      return new RoutingService(
        $c->get('template_cache_service'),
        $c->get('logger'),
        $c->get('template_loader') // Inject TemplateLoader
      );
    });

    $container->register('query_service', function ($c) {
      return new QueryService();
    });

    $container->register('template_service', function ($c) {
      return new TemplateService(
        $c->get('template_loader') // Inject TemplateLoader
      );
    });

    $container->register('navigation_service', function ($c) {
      return new NavigationService(
        $c->get('template_cache_service')
      );
    });

    // --- Core Theme Services ---
    $container->register('script_localization_service', function ($c) {
      return new ScriptLocalizationService(
        $c->get('language_manager'),
        $c->get('static_translator'),
        $c->get('data_translator'),
        $c->get('template_cache_service'),
        $c->get('payment_gateway_manager'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('enqueue_assets', function ($c) {
      return new EnqueueAssets(
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('optimize_wp', function ($c) {
      return new OptimizeWP();
    });

    $container->register('optimize_wc', function ($c) {
      return new OptimizeWC();
    });

    $container->register('wp_restrictions', function ($c) {
      return new WPRestrictions(
        $c->get('payment_gateway_manager'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('wp_security', function ($c) {
      return new WPSecurity();
    });

    $container->register('view', function ($c) {
      return new View(
        $c->get('static_translator'),
        $c->get('logger'),
        $c->get('template_loader') // Inject TemplateLoader
      );
    });

    // --- SEO Services ---
    $container->register('schema_generator_service', function ($c) {
      return new SchemaGeneratorService();
    });
  }
}
