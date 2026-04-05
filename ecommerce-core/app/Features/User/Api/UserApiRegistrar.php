<?php

namespace App\Features\User\Api;

use App\Features\User\Api\Controllers\AuthController;
use App\Features\User\Api\Controllers\ProfileController;
use App\Features\User\Api\Controllers\PasswordController;

/**
 * Registers routes for User Authentication & Profile management.
 * Replaces the old monolithic UserAuthApiService.
 */
class UserApiRegistrar
{
  private AuthController $authController;
  private ProfileController $profileController;
  private PasswordController $passwordController;

  public function __construct(
    AuthController $authController,
    ProfileController $profileController,
    PasswordController $passwordController
  ) {
    $this->authController = $authController;
    $this->profileController = $profileController;
    $this->passwordController = $passwordController;

    add_action('rest_api_init', [$this, 'registerAllRoutes']);
  }

  public function registerAllRoutes(): void
  {
    $this->authController->registerRoutes();
    $this->profileController->registerRoutes();
    $this->passwordController->registerRoutes();
  }
}
