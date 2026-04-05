<?php

namespace App\Shared\Mail;

use App\Shared\Mail\Email\Email;

/**
 * Interface for any mailer service within the application.
 *
 * Defines a contract for sending emails, allowing for different implementations
 * (e.g., wp_mail, SendGrid API, etc.) to be used interchangeably.
 */
interface MailerInterface
{
  /**
   * Sends an email represented by an Email object.
   *
   * @param Email $email The email object containing all necessary data.
   * @return bool True if the email was sent successfully, false otherwise.
   */
  public function send(Email $email): bool;
}
