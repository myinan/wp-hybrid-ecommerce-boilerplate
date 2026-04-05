<?php

namespace App\Features\Forms\Api\Controllers;

use WP_REST_Request;
use App\Shared\Api\Response\ApiResponseBuilder;
use App\Shared\Mail\MailerInterface;
use App\Shared\Mail\Email\EmailFactory;
use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Features\Forms\Domain\FormSubmissionRepository;
use App\Shared\Logger\LoggerInterface;

class CatalogueFormController
{
  private ApiResponseBuilder $response;
  private MailerInterface $mailer;
  private EmailFactory $emailFactory;
  private LanguageManagerInterface $languageManager;
  private FormSubmissionRepository $repository;
  private LoggerInterface $logger;

  public function __construct(
    ApiResponseBuilder $response,
    MailerInterface $mailer,
    EmailFactory $emailFactory,
    LanguageManagerInterface $languageManager,
    FormSubmissionRepository $repository,
    LoggerInterface $logger
  ) {
    $this->response = $response;
    $this->mailer = $mailer;
    $this->emailFactory = $emailFactory;
    $this->languageManager = $languageManager;
    $this->repository = $repository;
    $this->logger = $logger;
  }

  public function handleSubmit(WP_REST_Request $request)
  {
    $data = $this->sanitizeRequest($request);

    if (!apply_filters('ecommerce_core_skip_form_security_check', false, 'catalogue')) {
      $securityResult = $this->checkSecurity($data);
      if ($securityResult !== true) {
        return $securityResult;
      }
    }

    $validationResult = $this->validateData($data);
    if ($validationResult !== true) {
      return $validationResult;
    }

    $sendResult = $this->sendCatalogueEmail($data);
    if (!$sendResult) {
      $this->logger->critical('CatalogueForm: Email sending failed.', ['email' => $data['email']]);
      return $this->response->error('send_error', 'Mesaj gönderilemedi. Lütfen daha sonra tekrar deneyin.', 500);
    }

    $dbData = apply_filters('ecommerce_core_catalogue_form_meta_data', [
      'email'      => $data['email'],
      'phone'      => $data['phone'],
      'company'    => $data['company'] ?? '',
      'occupation' => $data['occupation'] ?? '',
    ], $data);

    $this->repository->save(
      'Katalog Talebi',
      $data['name'] . ' ' . $data['surname'],
      '', // No user message for catalogue requests
      $dbData
    );

    $this->logger->info('CatalogueForm: Submission received.', ['email' => $data['email']]);

    do_action('ecommerce_core_catalogue_form_submitted', $data);

    return $this->response->success(['message' => 'Talebiniz başarıyla alındı.']);
  }

  private function sanitizeRequest(WP_REST_Request $request): array
  {
    $data = [
      'name'       => sanitize_text_field($request->get_param('name')),
      'surname'    => sanitize_text_field($request->get_param('surname')),
      'email'      => sanitize_email($request->get_param('email')),
      'phone'      => sanitize_text_field($request->get_param('phone')),
      'company'    => sanitize_text_field($request->get_param('company')),
      'occupation' => sanitize_text_field($request->get_param('occupation')),
      'honeypot'   => $request->get_param('nickname'),
      'timestamp'  => (int) $request->get_param('form_load_timestamp'),
    ];

    return apply_filters('ecommerce_core_catalogue_form_sanitized_data', $data, $request);
  }

  private function checkSecurity(array $data)
  {
    if (!empty($data['honeypot'])) {
      $this->logger->info('CatalogueForm: Spam detected (Honeypot).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->success(['message' => 'Success']);
    }

    $currentTime = time();
    if (empty($data['timestamp']) || abs($currentTime - $data['timestamp']) < 3) {
      $this->logger->info('CatalogueForm: Spam detected (Fast/Invalid Submission).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->error('spam_detected', 'Hatalı form oturumu veya çok hızlı gönderim.', 400);
    }

    return true;
  }

  private function validateData(array $data)
  {
    $errors = [];

    if (empty($data['name']) || empty($data['surname']) || empty($data['email']) || empty($data['phone'])) {
      $errors[] = 'missing_fields';
    }

    if (!is_email($data['email'])) {
      $errors[] = 'invalid_email';
    }

    $errors = apply_filters('ecommerce_core_catalogue_form_validation_errors', $errors, $data);

    if (!empty($errors)) {
      $errorCode = $errors[0];
      $message = ($errorCode === 'missing_fields') ? 'Lütfen zorunlu alanları doldurun.' : 'Geçerli bir e-posta adresi girin.';
      return $this->response->error($errorCode, $message, 400);
    }

    return true;
  }

  private function sendCatalogueEmail(array $data): bool
  {
    // 1. Determine Recipients
    $defaultRecipients = [get_option('admin_email')];

    if (defined('DEFAULT_EMAIL_RECEIVER_ADDRESSES')) {
      $constantRecipients = unserialize(DEFAULT_EMAIL_RECEIVER_ADDRESSES);
      if (is_array($constantRecipients)) {
        $defaultRecipients = array_merge($defaultRecipients, $constantRecipients);
      }
    }

    if (function_exists('get_field')) {
      $themeEmail = get_field('theme_email_1', 'option');
      if (!empty($themeEmail) && is_email($themeEmail)) {
        $defaultRecipients[] = $themeEmail;
      }
    }

    $recipients = array_unique(apply_filters('ecommerce_core_catalogue_form_recipients', $defaultRecipients));

    // 2. Build Subject and Body
    $siteName = get_bloginfo('name');
    $subjectBase = sprintf('[%s Katalog Talebi] %s %s', $siteName, $data['name'], $data['surname']);
    $emailSubject = apply_filters('ecommerce_core_catalogue_form_subject', $subjectBase, $data);

    $body = "<strong>Ad:</strong> " . esc_html($data['name']) . "<br>";
    $body .= "<strong>Soyad:</strong> " . esc_html($data['surname']) . "<br>";
    $body .= "<strong>E-posta:</strong> " . esc_html($data['email']) . "<br>";
    $body .= "<strong>Telefon:</strong> " . esc_html($data['phone']) . "<br>";

    if (!empty($data['company'])) {
      $body .= "<strong>Firma:</strong> " . esc_html($data['company']) . "<br>";
    }
    if (!empty($data['occupation'])) {
      $body .= "<strong>Faaliyet Alanı:</strong> " . esc_html($data['occupation']) . "<br>";
    }

    $body = apply_filters('ecommerce_core_catalogue_form_email_body_fields', $body, $data);
    $body .= "<br>--<br>{$siteName} katalog formu üzerinden gönderildi.";
    $body = apply_filters('ecommerce_core_catalogue_form_email_body', $body, $data);

    // 3. Send
    $emailObj = $this->emailFactory->create()
      ->to($recipients)
      ->subject($emailSubject)
      ->body($body)
      ->headers([
        'Reply-To: ' . esc_html($data['name']) . ' ' . esc_html($data['surname']) . ' <' . $data['email'] . '>',
        'Content-Type: text/html; charset=UTF-8'
      ]);

    return $this->mailer->send($emailObj);
  }
}
