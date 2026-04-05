<?php

namespace App\Features\Forms\Api;

use App\Features\Forms\Api\Controllers\ContactFormController;
use App\Features\Forms\Api\Controllers\FranchiseFormController;
use App\Features\Forms\Api\Controllers\CatalogueFormController;
use WP_REST_Server;
use WP_REST_Request;

class FormsApiRegistrar
{
  private ContactFormController $contactController;
  private FranchiseFormController $franchiseController;
  private CatalogueFormController $catalogueController;
  private string $namespace;

  public function __construct(
    ContactFormController $contactController,
    FranchiseFormController $franchiseController,
    CatalogueFormController $catalogueController
  ) {
    $this->contactController = $contactController;
    $this->franchiseController = $franchiseController;
    $this->catalogueController = $catalogueController;
    $this->namespace = defined('CUSTOM_REST_API_NAMESPACE')
      ? CUSTOM_REST_API_NAMESPACE
      : 'ecommerce-app/v1';

    add_action('rest_api_init', [$this, 'registerRoutes']);
  }

  public function registerRoutes(): void
  {
    // Contact Form Route
    register_rest_route($this->namespace, '/forms/contact', [
      [
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => [$this->contactController, 'handleSubmit'],
        'permission_callback' => [$this, 'verifyNonce'],
        'args'                => [
          'name' => [
            'required'          => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
          'email' => [
            'required'          => true,
            'validate_callback' => function ($param) {
              return is_email($param);
            }
          ],
          'message' => [
            'required'          => true,
          ]
        ]
      ],
    ]);

    // Franchise Form Route
    register_rest_route($this->namespace, '/forms/franchise', [
      [
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => [$this->franchiseController, 'handleSubmit'],
        'permission_callback' => [$this, 'verifyNonce'],
        'args'                => [
          'name' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
          'surname' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
          'email' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return is_email($param);
            }
          ],
          'phone' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
          'city' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
          'district' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
        ]
      ],
    ]);

    // Catalogue Form Route
    register_rest_route($this->namespace, '/forms/catalogue', [
      [
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => [$this->catalogueController, 'handleSubmit'],
        'permission_callback' => [$this, 'verifyNonce'],
        'args'                => [
          'name' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
          'surname' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
          'email' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return is_email($param);
            }
          ],
          'phone' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return !empty($param);
            }
          ],
        ]
      ],
    ]);

    // Allow theme to register custom form routes easily
    do_action('ecommerce_core_register_custom_form_routes', $this->namespace, [$this, 'verifyNonce']);
  }

  /**
   * Verifies the 'X-WP-Nonce' header manually.
   * This allows us to secure public forms against direct CURL/Bot attacks 
   * that don't originate from our localized frontend app.
   */
  public function verifyNonce(WP_REST_Request $request): bool
  {
    $nonce = $request->get_header('x_wp_nonce');

    // 'wp_rest' is the action used in ScriptLocalizationService and ApiResponseBuilder
    return wp_verify_nonce($nonce, 'wp_rest');
  }
}
