<?php

namespace App\Shared\Session;

use App\Shared\Logger\LoggerInterface;

/**
 * Manages a parallel guest session using cookies and transients.
 */
class GuestSessionManager
{
  // Default values
  private const DEFAULT_COOKIE_NAME = 'theme_guest_session_id';
  private const DEFAULT_EXPIRATION = 7 * DAY_IN_SECONDS; // 1 week

  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  /**
   * Retrieves configuration with filter overrides.
   */
  private function getConfig(): array
  {
    $config = [
      'cookie_name' => self::DEFAULT_COOKIE_NAME,
      'expiration'  => self::DEFAULT_EXPIRATION,
      'secure'      => is_ssl(),
      'httponly'    => true,
      'samesite'    => 'Lax'
    ];

    // Filter: Allow themes to customize session cookie parameters
    return apply_filters('ecommerce_core_guest_session_config', $config);
  }

  private function getTransientPrefix(): string
  {
    return 'theme_sess_';
  }

  /**
   * Retrieves data for the current guest session.
   *
   * @param string $key The data key (e.g., 'wishlist').
   * @param mixed $default Default value if not found.
   * @return mixed
   */
  public function get(string $key, $default = null)
  {
    $sessionId = $this->getSessionId();
    if (!$sessionId) {
      return $default;
    }

    $transientKey = $this->getTransientKey($sessionId, $key);
    $value = get_transient($transientKey);

    return $value !== false ? $value : $default;
  }

  /**
   * Saves data to the current guest session.
   * Automatically initializes a session if one doesn't exist.
   *
   * @param string $key The data key.
   * @param mixed $value The value to store.
   */
  public function set(string $key, $value): void
  {
    $sessionId = $this->ensureSession();
    $transientKey = $this->getTransientKey($sessionId, $key);
    $config = $this->getConfig();

    set_transient($transientKey, $value, $config['expiration']);
  }

  /**
   * Deletes data from the session.
   *
   * @param string $key The data key.
   */
  public function delete(string $key): void
  {
    $sessionId = $this->getSessionId();
    if ($sessionId) {
      $transientKey = $this->getTransientKey($sessionId, $key);
      delete_transient($transientKey);
    }
  }

  /**
   * Destroys the entire guest session (clears cookie).
   */
  public function destroySession(): void
  {
    $config = $this->getConfig();
    $cookieName = $config['cookie_name'];

    if (isset($_COOKIE[$cookieName])) {
      unset($_COOKIE[$cookieName]);

      if (headers_sent()) {
        $this->logger->warning('GuestSessionManager: Cannot clear cookie, headers already sent.');
        return;
      }

      setcookie($cookieName, '', time() - 3600, '/');
    }
  }

  /**
   * Gets the current Session ID from the cookie, if it exists.
   */
  public function getSessionId(): ?string
  {
    $config = $this->getConfig();
    $cookieName = $config['cookie_name'];

    if (isset($_COOKIE[$cookieName])) {
      return sanitize_text_field($_COOKIE[$cookieName]);
    }
    return null;
  }

  /**
   * Ensures a session ID exists. Creates one if missing.
   */
  private function ensureSession(): string
  {
    $sessionId = $this->getSessionId();

    if (!$sessionId) {
      $sessionId = wp_generate_uuid4();
      $config = $this->getConfig();

      if (headers_sent()) {
        $this->logger->warning('GuestSessionManager: Cannot set session cookie, headers already sent.');
        return $sessionId;
      }

      setcookie(
        $config['cookie_name'],
        $sessionId,
        time() + $config['expiration'],
        '/',
        '',
        $config['secure'],
        $config['httponly']
      );

      // Make it available immediately in global for current request
      $_COOKIE[$config['cookie_name']] = $sessionId;

      // Action: Fire when a new session is created (useful for tracking)
      do_action('ecommerce_core_guest_session_created', $sessionId);
    }

    return $sessionId;
  }

  private function getTransientKey(string $sessionId, string $dataKey): string
  {
    return $this->getTransientPrefix() . md5($sessionId) . '_' . $dataKey;
  }
}
