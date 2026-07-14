<?php

namespace App\Enums;

enum SaleState: string
{
    case PAID  = 'Soldé';
    case UNPAID  = 'Impayé';

    public function label(): string
    {
        return match($this) {
            self::OPENED  => 'Ouvert',
            self::VALIDATED => 'Validé',
        };
    }
}
