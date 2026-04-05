<?php

namespace App\Features\User\Api\Controllers;

use WP_REST_Request;
use App\Features\User\Domain\UserValidator;
use App\Shared\Mail\MailerInterface;
use App\Shared\Mail\Email\EmailFactory;
use App\Shared\Cache\Utils\TemplateCacheService;
use App\Shared\Lang\StaticTranslator\StaticTranslatorInterface;
use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Api\Response\ApiResponseBuilder; // Updated import

class PasswordController
{
  private string $namespace;
  private MailerInterface $mailer;
  private EmailFactory $emailFactory;
  private TemplateCacheService $templateCache;
  private StaticTranslatorInterface $translator;
  private LanguageManagerInterface $languageManager;
  private UserValidator $validator;
  private ApiResponseBuilder $response; // Updated type hint

  public function __construct(
    string $namespace,
    MailerInterface $mailer,
    EmailFactory $emailFactory,
    TemplateCacheService $templateCache,
    StaticTranslatorInterface $translator,
    LanguageManagerInterface $languageManager,
    UserValidator $validator,
    ApiResponseBuilder $response // Updated type hint
  ) {
    $this->namespace = $namespace;
    $this->mailer = $mailer;
    $this->emailFactory = $emailFactory;
    $this->templateCache = $templateCache;
    $this->translator = $translator;
    $this->languageManager = $languageManager;
    $this->validator = $validator;
    $this->response = $response;
  }

  public function registerRoutes(): void
  {
    // POST Forgot Password (Send Email)
    register_rest_route($this->namespace, '/user/forgot-password', [
      'methods' => \WP_REST_Server::CREATABLE,
      'callback' => [$this, 'handleForgotPassword'],
      'permission_callback' => '__return_true', // Public
    ]);

    // POST Reset Password (Set new password)
    register_rest_route($this->namespace, '/user/reset-password', [
      'methods' => \WP_REST_Server::CREATABLE,
      'callback' => [$this, 'handleResetPassword'],
      'permission_callback' => '__return_true', // Public
    ]);
  }

  public function handleForgotPassword(WP_REST_Request $request)
  {
    // Honeypot check
    if (!empty($request->get_param('nickname'))) {
      return $this->response->success(['message' => 'If an account exists for this email, a reset link has been sent.']);
    }

    $email = sanitize_email($request->get_param('email'));

    if (empty($email) || !is_email($email)) {
      return $this->response->error('invalid_email', 'Please provide a valid email address.', 400);
    }

    $lang = $request->get_param('lang') ? sanitize_text_field($request->get_param('lang')) : $this->languageManager->getCurrentLanguageCode();

    if (!email_exists($email)) {
      return $this->response->success(['message' => 'If an account exists for this email, a reset link has been sent.']);
    }

    $user = get_user_by('email', $email);
    $key = get_password_reset_key($user);
    if (is_wp_error($key)) {
      return $this->response->error('system_error', 'Could not generate reset key.', 500);
    }

    $resetPageId = $this->templateCache->getPageIdByTemplate('app/templates/user/reset-password.php');

    if (!$resetPageId) {
      return $this->response->error('config_error', 'Reset password page not configured.', 500);
    }

    $urlArgs = [
      'key' => $key,
      'login' => rawurlencode($user->user_login)
    ];

    if ($this->languageManager->isActive() && $lang !== $this->languageManager->getDefaultLanguageCode()) {
      $urlArgs['lang'] = $lang;
    }

    $resetUrl = add_query_arg($urlArgs, get_permalink($resetPageId));
    $siteName = get_bloginfo('name');

    $subject = $this->translator->get('email.passwordReset.subject', ['siteName' => $siteName], $lang);

    $messageBody = $this->translator->get('email.passwordReset.message', [
      'username' => $user->user_login,
      'siteName' => $siteName,
      'resetUrl' => $resetUrl
    ], $lang);

    $htmlContent = "
                  <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                  <h2>{$this->translator->get('email.passwordReset.heading', [],$lang)}</h2>
                  {$messageBody}
                  <p><small>{$this->translator->get('email.passwordReset.ignore', [],$lang)}</small></p>
                  </div>
                  ";

    $emailObj = $this->emailFactory->create()
      ->to($email)
      ->subject($subject)
      ->body($htmlContent)
      ->headers(['Content-Type: text/html; charset=UTF-8']);

    $this->mailer->send($emailObj);

    return $this->response->success(['message' => 'If an account exists for this email, a reset link has been sent.']);
  }

  public function handleResetPassword(WP_REST_Request $request)
  {
    $key = $request->get_param('key');
    $login = $request->get_param('login');
    $password = $request->get_param('password');

    if (empty($key) || empty($login) || empty($password)) {
      return $this->response->error('missing_params', 'Missing required parameters.', 400);
    }

    // --- Security Check ---
    $validationError = $this->validator->validatePassword($password);
    if ($validationError) {
      return $this->response->error(
        $validationError->get_error_code(),
        $validationError->get_error_message(),
        400
      );
    }

    $user = check_password_reset_key($key, $login);

    if (is_wp_error($user)) {
      if ($user->get_error_code() === 'expired_key') {
        return $this->response->error('expired_key', 'The reset link has expired.', 400);
      }
      return $this->response->error('invalid_key', 'Invalid reset link.', 400);
    }

    reset_password($user, $password);

    return $this->response->success(['message' => 'Password reset successfully.']);
  }
}
