<?php

namespace App\Shared\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use App\Shared\Logger\LoggerInterface;

/**
 * Configures the WordPress mailer to use SMTP settings.
 * This service's constructor registers the necessary WordPress hooks.
 */
class SmtpConfigurator
{
  private LoggerInterface $logger;

  /**
   * Public constructor. Registers the PHPMailer configuration hook.
   * 
   * @param LoggerInterface $logger Injected logger to capture verbose SMTP outputs
   */
  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;

    add_action('phpmailer_init', [$this, 'configureSmtp']);

    // Hook into WP filters to set defaults BEFORE PHPMailer is initialized.
    add_filter('wp_mail_from', [$this, 'setFromAddress']);
    add_filter('wp_mail_from_name', [$this, 'setFromName']);

    // Catch core WordPress mailing failures (e.g., bad email format before SMTP even starts)
    add_action('wp_mail_failed', [$this, 'logWpMailFailed']);
  }

  /**
   * Helper to get configuration with overrides.
   */
  private function getSmtpConfig(): array
  {
    $defaults = [
      'host'       => defined('SMTP_HOST') ? SMTP_HOST : '',
      'port'       => defined('SMTP_PORT') ? SMTP_PORT : '',
      'username'   => defined('SMTP_USERNAME') ? SMTP_USERNAME : '',
      'password'   => defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '',
      'secure'     => defined('SMTP_SECURE') ? SMTP_SECURE : '',
      'from_email' => defined('SMTP_FROM') ? SMTP_FROM : '',
      'from_name'  => defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : '',
      'debug'      => defined('SMTP_DEBUG_LOGGING') ? SMTP_DEBUG_LOGGING : false,
    ];

    // Filter: Allow themes to inject credentials dynamically (e.g. from DB options)
    return apply_filters('ecommerce_core_smtp_config', $defaults);
  }

  public function setFromAddress(string $original_email): string
  {
    $config = $this->getSmtpConfig();
    if (!empty($config['from_email']) && is_email($config['from_email'])) {
      return $config['from_email'];
    }
    return $original_email;
  }

  public function setFromName(string $original_name): string
  {
    $config = $this->getSmtpConfig();
    if (!empty($config['from_name'])) {
      return $config['from_name'];
    }
    return $original_name;
  }

  /**
   * Initialize PHPMailer with SMTP settings defined in constants.
   *
   * @param PHPMailer $phpmailer The PHPMailer instance passed by the 'phpmailer_init' hook.
   */
  public function configureSmtp(PHPMailer $phpmailer): void
  {
    $config = $this->getSmtpConfig();

    // Only configure if minimum requirements are met
    if (!empty($config['host']) && !empty($config['port'])) {
      $phpmailer->isSMTP();
      $phpmailer->Host = $config['host'];
      $phpmailer->Port = $config['port'];

      // Check if authentication is needed
      if (!empty($config['username']) && !empty($config['password'])) {
        $phpmailer->SMTPAuth = true;
        $phpmailer->Username = $config['username'];
        $phpmailer->Password = $config['password'];
      } else {
        $phpmailer->SMTPAuth = false;
      }

      // Check for SMTPSecure setting
      if (!empty($config['secure'])) {
        $phpmailer->SMTPSecure = $config['secure'];
      }

      // Force charset to UTF-8
      $phpmailer->CharSet = 'UTF-8';

      // --- NEW: Verbose Logging Interception ---
      if (!empty($config['debug'])) {
        // Level 3 = Connection, TLS handshake, and DNS details
        $phpmailer->SMTPDebug = 3;

        // Intercept output so it doesn't echo to the screen and break REST API JSON responses
        $phpmailer->Debugoutput = function ($str, $level) {
          // Write the transcript directly to the WooCommerce log files
          $this->logger->debug('SMTP Transcript', [
            'level' => $level,
            'message' => trim($str)
          ]);
        };
      }
    }
  }

  /**
   * Catches errors generated natively by wp_mail() before or during the send process.
   */
  public function logWpMailFailed(\WP_Error $error): void
  {
    $this->logger->error('wp_mail() failed natively.', [
      'error_code'    => $error->get_error_code(),
      'error_message' => $error->get_error_message(),
      'error_data'    => $error->get_error_data(),
    ]);
  }
}
