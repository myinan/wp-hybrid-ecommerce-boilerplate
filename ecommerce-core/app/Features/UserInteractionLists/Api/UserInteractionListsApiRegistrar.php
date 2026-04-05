<?php

namespace App\Features\UserInteractionLists\Api;

use App\Features\UserInteractionLists\Api\Controllers\UserInteractionListController;

class UserInteractionListsApiRegistrar
{
  private UserInteractionListController $wishlistController;
  private UserInteractionListController $compareController;
  private UserInteractionListController $savedController;

  public function __construct(
    UserInteractionListController $wishlistController,
    UserInteractionListController $compareController,
    UserInteractionListController $savedController
  ) {
    $this->wishlistController = $wishlistController;
    $this->compareController = $compareController;
    $this->savedController = $savedController;

    add_action('rest_api_init', [$this, 'registerAllRoutes']);
  }

  public function registerAllRoutes(): void
  {
    $this->wishlistController->registerRoutes();
    $this->compareController->registerRoutes();
    $this->savedController->registerRoutes();
  }
}
