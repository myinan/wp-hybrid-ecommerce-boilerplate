<?php

namespace App\Features\Forms\Api\Controllers;

use WP_REST_Request;
use App\Shared\Api\Response\ApiResponseBuilder;
use App\Shared\Mail\MailerInterface;
use App\Shared\Mail\Email\EmailFactory;
use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Features\Forms\Domain\FormSubmissionRepository;
use App\Shared\Logger\LoggerInterface;

class ContactFormController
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
    // 1. Sanitize & Prepare Data
    $data = $this->sanitizeRequest($request);

    // 2. Security Check (Honeypot & Timing)
    if (!apply_filters('ecommerce_core_skip_form_security_check', false, 'contact')) {
      $securityResult = $this->checkSecurity($data);
      if ($securityResult !== true) {
        return $securityResult;
      }
    }

    // 3. Validation Check (Required Fields & Email)
    $validationResult = $this->validateData($data);
    if ($validationResult !== true) {
      return $validationResult;
    }

    // 4. Send Email
    $sendResult = $this->sendContactEmail($data);
    if (!$sendResult) {
      $this->logger->critical('ContactForm: Email sending failed.', ['email' => $data['email']]);
      return $this->response->error('send_error', 'Failed to send message. Please try again later.', 500);
    }

    // 5. Save to Database
    // Filter allows adding custom fields (e.g. 'department') to be saved in DB
    $metaData = apply_filters('ecommerce_core_contact_form_meta_data', [
      'email'   => $data['email'],
      'subject' => $data['subject'],
    ], $data);

    $this->repository->save(
      'İletişim Formu',
      $data['name'],
      $data['message'],
      $metaData
    );

    $this->logger->info('ContactForm: Submission received.', ['email' => $data['email']]);

    // Action hook for CRM integrations (HubSpot, Zoho, etc.)
    do_action('ecommerce_core_contact_form_submitted', $data);

    return $this->response->success(['message' => 'Message sent successfully.']);
  }

  private function sanitizeRequest(WP_REST_Request $request): array
  {
    $data = [
      'name'      => sanitize_text_field($request->get_param('name')),
      'email'     => sanitize_email($request->get_param('email')),
      'subject'   => sanitize_text_field($request->get_param('subject')),
      'message'   => sanitize_textarea_field($request->get_param('message')),
      'honeypot'  => $request->get_param('nickname'),
      'timestamp' => (int) $request->get_param('form_load_timestamp'),
    ];

    // Filter to capture extra fields from frontend (e.g. 'department')
    return apply_filters('ecommerce_core_contact_form_sanitized_data', $data, $request);
  }

  private function checkSecurity(array $data)
  {
    // A. Honeypot Check
    if (!empty($data['honeypot'])) {
      $this->logger->info('ContactForm: Spam detected (Honeypot).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->success(['message' => 'Message sent successfully.']);
    }

    // B. Timing Guard
    $currentTime = time();
    $timestamp = $data['timestamp'];

    if (empty($timestamp)) {
      $this->logger->info('ContactForm: Invalid session timestamp.', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->error('spam_detected', 'Invalid form session.', 400);
    }

    if (abs($currentTime - $timestamp) < 3) {
      $this->logger->info('ContactForm: Spam detected (Fast Submission).', ['ip' => $_SERVER['REMOTE_ADDR']]);
      return $this->response->error('spam_detected', 'Submission was too fast. Please wait a moment and try again.', 400);
    }

    return true;
  }

  private function validateData(array $data)
  {
    $errors = [];

    if (empty($data['name']) || empty($data['email']) || empty($data['message'])) {
      $errors[] = 'missing_fields';
    }

    if (!is_email($data['email'])) {
      $errors[] = 'invalid_email';
    }

    // Filter to add custom validation rules
    $errors = apply_filters('ecommerce_core_contact_form_validation_errors', $errors, $data);

    if (!empty($errors)) {
      $errorCode = $errors[0];
      $message = ($errorCode === 'missing_fields') ? 'Please fill in all required fields.' : 'Please provide a valid email address.';
      return $this->response->error($errorCode, $message, 400);
    }

    return true;
  }

  private function sendContactEmail(array $data): bool
  {
    // 1. Determine Recipients
    // Start with the WordPress admin email as a baseline fallback
    $defaultRecipients = [get_option('admin_email')];

    // Check if the custom constant from mail.php exists and is valid
    if (defined('DEFAULT_EMAIL_RECEIVER_ADDRESSES')) {
      $constantRecipients = unserialize(DEFAULT_EMAIL_RECEIVER_ADDRESSES);
      if (is_array($constantRecipients) && !empty($constantRecipients)) {
        $defaultRecipients = $constantRecipients;
      }
    }

    // --- Fetch Email from Theme General Settings ---
    if (function_exists('get_field')) {
      $themeEmail = get_field('theme_email_1', 'option');
      // If it exists, is a valid email, and isn't already in our list, add it
      if (!empty($themeEmail) && is_email($themeEmail) && !in_array($themeEmail, $defaultRecipients, true)) {
        $defaultRecipients[] = $themeEmail;
      }
    }

    // Allow the final list to be filtered (e.g., by the thin theme)
    $recipients = apply_filters('ecommerce_core_contact_form_recipients', $defaultRecipients);

    $siteName = get_bloginfo('name');

    // 2. Build the Subject
    $subjectBase = sprintf('[%s İletişim Formu] %s', $siteName, $data['subject'] ?: 'Yeni Mesaj');
    $emailSubject = apply_filters('ecommerce_core_contact_form_subject', $subjectBase, $data);

    // 3. Build the HTML Body
    // Check Language Context
    $currentLang = $this->languageManager->getCurrentLanguageCode();
    $defaultLang = $this->languageManager->getDefaultLanguageCode();

    $body = "<strong>Ad Soyad:</strong> " . esc_html($data['name']) . "<br>";
    $body .= "<strong>E-posta:</strong> " . esc_html($data['email']) . "<br>";
    $body .= "<strong>Konu:</strong> " . esc_html($data['subject']) . "<br>";

    // Inject Preferred Language if the user is browsing in a non-default language
    if ($currentLang !== $defaultLang) {
      $langName = $this->languageManager->getLanguageName($currentLang);
      $body .= "<strong>Tercih Edilen Dil:</strong> {$langName} ({$currentLang})<br>";
    }

    // Filter to allow appending extra fields to the body (e.g. from the theme)
    $body = apply_filters('ecommerce_core_contact_form_email_body_fields', $body, $data);

    $body .= "<br><strong>Mesaj:</strong><br>" . nl2br(esc_html($data['message'])) . "<br>";
    $body .= "<br>--<br>{$siteName} iletişim formu üzerinden gönderildi.";

    // Allow complete override of the final HTML body
    $body = apply_filters('ecommerce_core_contact_form_email_body', $body, $data);

    // 4. Construct and Send Email Object
    $emailObj = $this->emailFactory->create()
      ->to($recipients)
      ->subject($emailSubject)
      ->body($body)
      ->headers([
        'Reply-To: ' . esc_html($data['name']) . ' <' . $data['email'] . '>',
        'Content-Type: text/html; charset=UTF-8'
      ]);

    return $this->mailer->send($emailObj);
  }
}
