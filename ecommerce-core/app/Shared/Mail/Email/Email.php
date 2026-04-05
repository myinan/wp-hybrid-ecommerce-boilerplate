<?php

namespace App\Shared\Mail\Email;

/**
 * A Data Transfer Object (DTO) representing an email.
 * This class uses a fluent interface to make building an email object clear and readable.
 */
class Email
{
  public array $to = [];
  public string $subject = '';
  public string $body = '';
  public array $headers = [];
  public array $attachments = [];

  /**
   * Named constructor for a more expressive way to start building an email.
   *
   * @return self
   */
  public static function create(): self
  {
    return new self();
  }

  /**
   * Sets the recipient(s) of the email.
   *
   * @param string|array $recipients A single email address or an array of email addresses.
   * @return self
   */
  public function to($recipients): self
  {
    $this->to = is_array($recipients) ? $recipients : [$recipients];
    return $this;
  }

  /**
   * Sets the subject of the email.
   *
   * @param string $subject
   * @return self
   */
  public function subject(string $subject): self
  {
    $this->subject = $subject;
    return $this;
  }

  /**
   * Sets the HTML body of the email.
   *
   * @param string $body
   * @return self
   */
  public function body(string $body): self
  {
    $this->body = $body;
    return $this;
  }

  /**
   * Sets the headers for the email.
   *
   * @param array $headers
   * @return self
   */
  public function headers(array $headers): self
  {
    $this->headers = $headers;
    return $this;
  }

  /**
   * Sets the file path attachments for the email.
   *
   * @param array $paths An array of absolute file paths.
   * @return self
   */
  public function attachments(array $paths): self
  {
    $this->attachments = $paths;
    return $this;
  }
}
