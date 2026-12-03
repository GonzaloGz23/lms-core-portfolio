<?php

namespace App\Enums;

enum VideoStatus: string
{
    // TODO:: Processing, Ready; Failed con sus valores en minúsculas.
    case Processing = 'processing';
    case Ready      = 'ready';
    case Failed     = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Processing => 'Procesando',
            self::Ready      => 'Listo',
            self::Failed     => 'Falló'
        };
    }
}
