<?php

namespace App\Shared\Logger;

interface LoggerInterface
{
  /**
   * Detailed debug information.
   */
  public function debug(string $message, array $context = []): void;

  /**
   * Interesting events.
   */
  public function info(string $message, array $context = []): void;

  /**
   * Normal but significant events.
   */
  public function notice(string $message, array $context = []): void;

  /**
   * Exceptional occurrences that are not errors.
   */
  public function warning(string $message, array $context = []): void;

  /**
   * Runtime errors that do not require immediate action but should typically
   * be logged and monitored.
   */
  public function error(string $message, array $context = []): void;

  /**
   * Critical conditions.
   */
  public function critical(string $message, array $context = []): void;

  /**
   * Action must be taken immediately.
   */
  public function alert(string $message, array $context = []): void;

  /**
   * System is unusable.
   */
  public function emergency(string $message, array $context = []): void;
}
