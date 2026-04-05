<?php

namespace App\Features\ProductTaxonomy\Category\Api\Controllers;

use App\Shared\Api\Response\ApiResponseBuilder;
use App\Features\ProductTaxonomy\Category\Domain\CategoryTreeService;
use WP_REST_Request;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Controller providing a REST API endpoint for the hierarchical category tree.
 * Implementation is kept thin as core logic and caching are handled by CategoryTreeService.
 */
class CategoryTreeController
{
  private ApiResponseBuilder $response;
  private CategoryTreeService $categoryTreeService;

  public function __construct(
    ApiResponseBuilder $response,
    CategoryTreeService $categoryTreeService
  ) {
    $this->response = $response;
    $this->categoryTreeService = $categoryTreeService;
  }

  /**
   * Returns the unified, translated category hierarchy as a JSON response.
   */
  public function getTree(WP_REST_Request $request)
  {
    // The service internally handles the cache check and build process
    $tree = $this->categoryTreeService->getTree();

    return $this->response->success($tree);
  }
}
