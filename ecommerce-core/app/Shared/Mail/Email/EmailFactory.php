<?php

namespace App\Shared\Mail\Email;

class EmailFactory
{
  public function create(): Email
  {
    return new Email();
  }
}
