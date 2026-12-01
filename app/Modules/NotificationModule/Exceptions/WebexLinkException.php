<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Exceptions;

use RuntimeException;

// NTF-019: Fallos de verificación de vinculación. Mensajes aptos para el usuario
// final (sin filtrar qué usuario generó el código ni datos internos).
class WebexLinkException extends RuntimeException
{
    public static function invalidCode(): self
    {
        return new self('Código inválido o vencido. Solicita uno nuevo en OPSIS.');
    }

    public static function alreadyLinked(): self
    {
        return new self('Esta cuenta de Webex ya está vinculada a otro usuario.');
    }

    public static function noChallenge(): self
    {
        return new self('No hay ninguna solicitud de vinculación pendiente.');
    }
}
