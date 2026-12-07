<?php

namespace App\Exceptions\MailExceptions;

use Exception;
use Throwable;

class NotConfiguredRequestMailException extends Exception
{
    public function __construct(
        ?Throwable $previous = null
    ) {
        parent::__construct(
            "Envio de e-mail não configurado",
            0,
            $previous
        );
    }   
}
