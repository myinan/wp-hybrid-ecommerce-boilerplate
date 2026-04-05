<?php

namespace App\Features\UserInteractionLists\Api\Controllers;

use WP_REST_Request;
use App\Features\UserInteractionLists\Domain\ListStorageRepository;
use App\Shared\Api\Response\ApiResponseBuilder;

/**
 * A generic controller for managing user interaction lists (Wishlist, Compare, SavedForLater).
 * It can be instantiated multiple times with different configurations for different lists.
 */
class UserInteractionListController
{
  private string $namespace;
  private string $resourceBase;
  private string $storageKey;
  private int $baseLimit;
  private ListStorageRepository $repository;
  private ApiResponseBuilder $response;

  public function __construct(
    string $namespace,
    string $resourceBase,
    string $storageKey,
    ListStorageRepository $repository,
    ApiResponseBuilder $response,
    int $limit = 0 // 0 means no limit
  ) {
    $this->namespace = $namespace;
    $this->resourceBase = $resourceBase;
    $this->storageKey = $storageKey;
    $this->repository = $repository;
    $this->response = $response;
    $this->baseLimit = $limit;
  }

  public function registerRoutes(): void
  {
    // GET /resource (e.g. /wishlist)
    register_rest_route($this->namespace, '/' . $this->resourceBase, [
      'methods' => \WP_REST_Server::READABLE,
      'callback' => [$this, 'getList'],
      'permission_callback' => '__return_true',
    ]);

    // POST /resource/toggle
    register_rest_route($this->namespace, '/' . $this->resourceBase . '/toggle', [
      'methods' => \WP_REST_Server::CREATABLE,
      'callback' => [$this, 'toggleItem'],
      'permission_callback' => '__return_true',
    ]);

    // POST /resource/add
    register_rest_route($this->namespace, '/' . $this->resourceBase . '/add', [
      'methods' => \WP_REST_Server::CREATABLE,
      'callback' => [$this, 'addItem'],
      'permission_callback' => '__return_true',
    ]);

    // DELETE /resource/{id}
    register_rest_route($this->namespace, '/' . $this->resourceBase . '/(?P<id>[\d]+)', [
      'methods' => \WP_REST_Server::DELETABLE,
      'callback' => [$this, 'removeItem'],
      'permission_callback' => '__return_true',
    ]);
  }

  /**
   * Helper to get the dynamic limit based on the current user context.
   */
  private function getLimit(): int
  {
    // Filter: Allow themes to dynamically change limits (e.g. Premium users get 10 compare slots instead of 5)
    return (int) apply_filters('ecommerce_core_interaction_list_limit', $this->baseLimit, $this->resourceBase);
  }

  public function getList()
  {
    $ids = $this->repository->getItems($this->storageKey);
    return $this->response->success($ids);
  }

  public function toggleItem(WP_REST_Request $request)
  {
    $id = (int) $request->get_param('id');
    if (!$id) return $this->response->error('invalid_id', 'Invalid Product ID', 400);

    $limit = $this->getLimit();

    // Check Limit (only if item is NOT already in list)
    if ($limit > 0) {
      $current = $this->repository->getItems($this->storageKey);
      if (!in_array($id, $current) && count($current) >= $limit) {
        return $this->response->error(
          'limit_reached',
          sprintf('You can only add up to %d items to this list.', $limit),
          400
        );
      }
    }

    $newList = $this->repository->toggleItem($this->storageKey, $id);
    return $this->response->success($newList);
  }

  public function addItem(WP_REST_Request $request)
  {
    $id = (int) $request->get_param('id');
    if (!$id) return $this->response->error('invalid_id', 'Invalid Product ID', 400);

    $limit = $this->getLimit();

    // Check Limit
    if ($limit > 0) {
      $current = $this->repository->getItems($this->storageKey);
      if (!in_array($id, $current) && count($current) >= $limit) {
        return $this->response->error(
          'limit_reached',
          sprintf('You can only add up to %d items to this list.', $limit),
          400
        );
      }
    }

    $newList = $this->repository->addItem($this->storageKey, $id);
    return $this->response->success($newList);
  }

  public function removeItem(WP_REST_Request $request)
  {
    $id = (int) $request->get_param('id');
    if (!$id) return $this->response->error('invalid_id', 'Invalid Product ID', 400);

    $newList = $this->repository->removeItem($this->storageKey, $id);
    return $this->response->success($newList);
  }
}
