<?php

namespace App\Features\User;

use App\Core\DI\DIContainer;
use App\Features\User\Domain\UserValidator;
use App\Features\User\Api\Controllers\AuthController;
use App\Features\User\Api\Controllers\ProfileController;
use App\Features\User\Api\Controllers\PasswordController;
use App\Features\User\Api\UserApiRegistrar;
use App\Features\User\Admin\UserRoleManagerService;

class UserServiceProvider
{
  public function register(DIContainer $container): void
  {
    $namespace = defined('CUSTOM_REST_API_NAMESPACE')
      ? CUSTOM_REST_API_NAMESPACE
      : 'ecommerce-app/v1';

    $container->register('user_validator', function ($c) {
      return new UserValidator();
    });

    $container->register('auth_controller', function ($c) use ($namespace) {
      return new AuthController(
        $namespace,
        $c->get('user_validator'),
        $c->get('list_sync_handler'),
        $c->get('api_response_builder'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('profile_controller', function ($c) use ($namespace) {
      return new ProfileController(
        $namespace,
        $c->get('user_validator'),
        $c->get('additional_billing_info_repository'),
        $c->get('api_response_builder')
      );
    });

    $container->register('password_controller', function ($c) use ($namespace) {
      return new PasswordController(
        $namespace,
        $c->get('mail_service'),
        $c->get('email_factory'),
        $c->get('template_cache_service'),
        $c->get('static_translator'),
        $c->get('language_manager'),
        $c->get('user_validator'),
        $c->get('api_response_builder')
      );
    });

    $container->register('user_api_registrar', function ($c) {
      return new UserApiRegistrar(
        $c->get('auth_controller'),
        $c->get('profile_controller'),
        $c->get('password_controller')
      );
    });

    if (is_admin()) {
      $container->register('user_role_manager_service', function ($c) {
        return new UserRoleManagerService();
      });
    }
  }
}
