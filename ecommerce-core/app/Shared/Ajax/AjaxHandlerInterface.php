<?php

namespace App\Shared\Ajax;

interface AjaxHandlerInterface
{
  /**
   * Get the AJAX action name (e.g., 'submit_contact_form').
   */
  public function getAction(): string;

  /**
   * The main logic for the handler.
   */
  public function handle(): void;
}
