<?php

namespace App\Shared\Ajax;

use App\Shared\Logger\LoggerInterface;

class AjaxRegistry
{
  private array $handlers = [];
  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  public function add(AjaxHandlerInterface $handler): void
  {
    // Inject logger if the handler supports it via our base class logic
    if ($handler instanceof AbstractAjaxHandler) {
      $handler->setLogger($this->logger);
    }
    $this->handlers[] = $handler;
  }

  public function registerHooks(): void
  {
    // Filter: Allow client themes to modify the handlers array before WordPress registration
    $this->handlers = apply_filters('ecommerce_core_ajax_handlers', $this->handlers);

    foreach ($this->handlers as $handler) {
      $action = $handler->getAction();
      add_action("wp_ajax_{$action}", [$handler, 'handle']);
      add_action("wp_ajax_nopriv_{$action}", [$handler, 'handle']);
    }

    // Action: Fired after all AJAX routes are successfully bound
    do_action('ecommerce_core_ajax_handlers_registered', $this->handlers);
  }
}
