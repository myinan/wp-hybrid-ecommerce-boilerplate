<?php

namespace App\Shared\Mail;

use App\Shared\Mail\Email\Email;
use App\Shared\Logger\LoggerInterface;

/**
 * A mailer implementation that uses the standard WordPress wp_mail() function.
 */
class WpMailMailer implements MailerInterface
{
  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  /**
   * Sends an email using the data provided in the Email DTO.
   *
   * @param Email $email The email object to be sent.
   * @return bool True on success, false on failure.
   */
  public function send(Email $email): bool
  {
    // Filter: Allow themes to modify the Email object before sending (e.g. add BCC, modify subject prefix)
    $email = apply_filters('ecommerce_core_pre_send_email', $email);

    if (empty($email->to)) {
      $this->logger->warning('WpMailMailer: No recipients provided.');
      return false;
    }

    $allSuccessful = true;
    foreach ($email->to as $recipient) {
      $trimmedRecipient = trim($recipient);
      if (is_email($trimmedRecipient)) {

        // Action: Fire before individual send
        do_action('ecommerce_core_before_mail_send', $trimmedRecipient, $email);

        $result = wp_mail($trimmedRecipient, $email->subject, $email->body, $email->headers, $email->attachments);

        if (!$result) {
          $phpmailerError = isset($GLOBALS['phpmailer']) && is_object($GLOBALS['phpmailer']) ? $GLOBALS['phpmailer']->ErrorInfo : 'N/A';

          $this->logger->error('WpMailMailer: Failed to send email.', [
            'to' => $trimmedRecipient,
            'subject' => $email->subject,
            'phpmailer_error' => $phpmailerError,
            'hint' => 'Check the "SMTP Transcript" logs (if SMTP_DEBUG_LOGGING is true) for the detailed server response.'
          ]);

          // Action: Fire on failure (e.g. for external monitoring)
          do_action('ecommerce_core_mail_failed', $trimmedRecipient, $email, $phpmailerError);

          $allSuccessful = false;
        } else {
          // Action: Fire on success
          do_action('ecommerce_core_mail_sent', $trimmedRecipient, $email);
        }
      } else {
        $this->logger->warning('WpMailMailer: Invalid recipient email.', ['recipient' => $trimmedRecipient]);
        $allSuccessful = false;
      }
    }
    return $allSuccessful;
  }
}
