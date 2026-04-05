<?php

namespace App\Features\CPTs;

use App\Core\DI\DIContainer;
use App\Features\CPTs\Service\ServiceCPTService;
use App\Features\CPTs\Project\ProjectCPTService;

/**
 * Registers all Custom Post Type services.
 */
class CPTServiceProvider
{
  public function register(DIContainer $container): void
  {
    // --- Service (Hizmet) CPT ---
    $container->register('service_cpt_service', function ($c) {
      return new ServiceCPTService();
    });

    // --- Project (Proje) CPT ---
    $container->register('project_cpt_service', function ($c) {
      return new ProjectCPTService();
    });
  }
}
