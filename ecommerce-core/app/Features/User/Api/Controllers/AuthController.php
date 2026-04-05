<?php

namespace App\Features\User\Api\Controllers;

use WP_REST_Request;
use App\Features\User\Domain\UserValidator;
use App\Features\UserInteractionLists\Domain\ListSyncHandler;
use App\Shared\Api\Response\ApiResponseBuilder;
use App\Shared\Logger\LoggerInterface;

class AuthController
{
  private string $namespace;
  private UserValidator $validator;
  private ListSyncHandler $listsSyncHandler;
  private ApiResponseBuilder $response;
  private LoggerInterface $logger;

  public function __construct(
    string $namespace,
    UserValidator $validator,
    ListSyncHandler $listsSyncHandler,
    ApiResponseBuilder $response,
    LoggerInterface $logger
  ) {
    $this->namespace = $namespace;
    $this->validator = $validator;
    $this->listsSyncHandler = $listsSyncHandler;
    $this->response = $response;
    $this->logger = $logger;
  }

  public function registerRoutes(): void
  {
    // POST Login
    register_rest_route($this->namespace, '/user/login', [
      'methods' => \WP_REST_Server::CREATABLE,
      'callback' => [$this, 'handleLogin'],
      'permission_callback' => '__return_true', // Public
    ]);

    // POST Register
    register_rest_route($this->namespace, '/user/register', [
      'methods' => \WP_REST_Server::CREATABLE,
      'callback' => [$this, 'handleRegister'],
      'permission_callback' => '__return_true', // Public
      'args' => [
        'marketing_optin' => [
          'validate_callback' => function ($param) {
            return is_bool($param) || $param === 'true' || $param === 'false';
          },
          'sanitize_callback' => function ($param) {
            return filter_var($param, FILTER_VALIDATE_BOOLEAN);
          }
        ]
      ]
    ]);

    // POST Logout
    register_rest_route($this->namespace, '/user/logout', [
      'methods' => \WP_REST_Server::CREATABLE,
      'callback' => [$this, 'handleLogout'],
      'permission_callback' => fn() => is_user_logged_in(),
    ]);
  }

  public function handleLogin(WP_REST_Request $request)
  {
    // Honeypot check
    if (!empty($request->get_param('nickname'))) {
      $this->logger->info('AuthController: Spam login attempt blocked (Honeypot).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->success(['message' => 'Login successful']);
    }

    // 1. Capture Guest Lists (Wishlist, Compare, SavedForLater) from GuestSession
    $guestListsData = $this->listsSyncHandler->captureGuestLists();

    $username = sanitize_user($request->get_param('username'));
    $password = $request->get_param('password');
    $remember = $request->get_param('remember') === true || $request->get_param('remember') === 'true';

    $creds = [
      'user_login' => $username,
      'user_password' => $password,
      'remember' => $remember,
    ];

    $is_ssl = is_ssl();
    $user = wp_signon($creds, $is_ssl);

    if (is_wp_error($user)) {
      $this->logger->warning('AuthController: Failed login attempt.', [
        'username' => $username,
        'error_code' => $user->get_error_code(),
        'ip' => $_SERVER['REMOTE_ADDR']
      ]);

      return $this->response->error(
        $user->get_error_code(),
        $user->get_error_message(),
        401
      );
    }

    // Set current user for the remainder of this request
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, $remember, $is_ssl);

    // 2. Merge Lists (Wishlist, Compare, SavedForLater) and clear guest session.
    if (!empty($guestListsData)) {
      $this->listsSyncHandler->mergeListsToUser($user->ID, $guestListsData);
    }

    // Action: Allow themes to run logic after successful login (e.g., ERP sync)
    do_action('ecommerce_core_after_login', $user->ID, $request);

    return $this->response->success([
      'message' => 'Login successful',
      'user' => [
        'id' => $user->ID,
        'email' => $user->user_email,
        'display_name' => $user->display_name
      ]
    ]);
  }

  public function handleRegister(WP_REST_Request $request)
  {
    // Honeypot check
    if (!empty($request->get_param('nickname'))) {
      $this->logger->info('AuthController: Spam registration attempt blocked (Honeypot).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->success(['message' => 'Registration successful']);
    }

    // 1. Capture Guest Lists
    $guestListsData = $this->listsSyncHandler->captureGuestLists();

    $email = $request->get_param('email');
    $password = $request->get_param('password');
    $username = $request->get_param('username') ?: '';

    // --- Capture Consent ---
    $isSubscribed = $request->get_param('marketing_optin');

    if (empty($email) || !is_email($email)) {
      return $this->response->error(
        'invalid_email_format',
        'Invalid email address.',
        400
      );
    }

    $validationError = $this->validator->validatePassword($password);
    if ($validationError) {
      return $this->response->error(
        $validationError->get_error_code(),
        $validationError->get_error_message(),
        400
      );
    }

    $customerId = wc_create_new_customer($email, $username, $password);

    if (is_wp_error($customerId)) {
      $this->logger->warning('AuthController: Registration failed.', [
        'email' => $email,
        'error_code' => $customerId->get_error_code()
      ]);

      return $this->response->error(
        $customerId->get_error_code(),
        $customerId->get_error_message(),
        400
      );
    }

    // Filter: Allow themes to disable auto-login (e.g. for manual account approval)
    $autoLogin = apply_filters('ecommerce_core_auto_login_after_register', true, $customerId);

    if ($autoLogin) {
      wp_set_current_user($customerId);
      wp_set_auth_cookie($customerId, true, is_ssl());

      // 2. Merge Lists
      if (!empty($guestListsData)) {
        $this->listsSyncHandler->mergeListsToUser($customerId, $guestListsData);
      }
    }

    // --- Fire Consent Action ---
    if ($isSubscribed === true) {
      do_action('ecommerce_theme_user_register_consent', $customerId, ['subscribed' => true]);
    }

    // Action: Allow themes to save custom registration fields (e.g. Company Name)
    do_action('ecommerce_core_after_registration', $customerId, $request);

    return $this->response->created([
      'message' => 'Registration successful'
    ]);
  }

  public function handleLogout()
  {
    wp_logout();
    return $this->response->success(['message' => 'Logged out successfully']);
  }
}
