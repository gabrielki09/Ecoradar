<?php

namespace App\Enum;

enum MailHistoryStatus: string
{
    case ERROR = 'error';
    case SENT = 'sent';
    case NOT_FOUND = 'not_found';
    case NO_CONFIGURED = 'no_configured';
    case TIMEOUT = 'timeout';
    case PENDING = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::SENT => 'E-mail enviado!',
            self::ERROR => 'Erro no envio do e-mail.',
            self::NOT_FOUND => 'E-mail não localizado.',
            self::NO_CONFIGURED => 'E-mail não configurado.',
            self::TIMEOUT => 'Tempo limite para envio excedido, tente novamente mais tarde.',
            self::PENDING => 'Envio pendente.'
        };
    }
}
