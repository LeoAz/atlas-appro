<?php

namespace App\Enums;

enum ClientStatus: string
{
    case GOOD = 'bon client';
    case DOUBTFUL = 'client douteux';

    public function label(): string
    {
        return match($this) {
            self::GOOD => 'Bon client',
            self::DOUBTFUL => 'Client douteux',
        };
    }
}
