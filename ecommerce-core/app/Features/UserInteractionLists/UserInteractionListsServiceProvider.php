<?php

namespace App\Features\UserInteractionLists;

use App\Core\DI\DIContainer;
use App\Features\UserInteractionLists\Domain\ListStorageRepository;
use App\Features\UserInteractionLists\Domain\ListSyncHandler;
use App\Features\UserInteractionLists\Api\UserInteractionListsApiRegistrar;
use App\Features\UserInteractionLists\Api\Controllers\UserInteractionListController;

class UserInteractionListsServiceProvider
{
  public function register(DIContainer $container): void
  {
    $namespace = defined('CUSTOM_REST_API_NAMESPACE')
      ? CUSTOM_REST_API_NAMESPACE
      : 'ecommerce-app/v1';

    // 1. Domain Services
    $container->register('list_storage_repository', function ($c) {
      return new ListStorageRepository(
        $c->get('guest_session_manager'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('list_sync_handler', function ($c) {
      return new ListSyncHandler(
        $c->get('list_storage_repository'),
        $c->get('guest_session_manager')
      );
    });

    // 2. Controllers (Instantiating the Generic Controller with different configs)

    // Wishlist Controller
    $container->register('wishlist_controller', function ($c) use ($namespace) {
      return new UserInteractionListController(
        $namespace,
        'wishlist',              // resourceBase
        'ecommerce_wishlist',    // storageKey
        $c->get('list_storage_repository'),
        $c->get('api_response_builder'),
        0                        // limit (0 = unlimited)
      );
    });

    // Compare Controller
    $container->register('compare_list_controller', function ($c) use ($namespace) {
      return new UserInteractionListController(
        $namespace,
        'compare',               // resourceBase
        'ecommerce_compare_list', // storageKey
        $c->get('list_storage_repository'),
        $c->get('api_response_builder'),
        5                        // limit
      );
    });

    // Saved For Later Controller
    $container->register('saved_for_later_controller', function ($c) use ($namespace) {
      return new UserInteractionListController(
        $namespace,
        'saved-for-later',           // resourceBase
        'ecommerce_saved_for_later', // storageKey
        $c->get('list_storage_repository'),
        $c->get('api_response_builder'),
        0                            // limit
      );
    });

    // 3. API Registrar
    $container->register('user_interaction_lists_api_registrar', function ($c) {
      return new UserInteractionListsApiRegistrar(
        $c->get('wishlist_controller'),
        $c->get('compare_list_controller'),
        $c->get('saved_for_later_controller')
      );
    });
  }
}
