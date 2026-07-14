<?php

namespace App\Enums;

enum SaleStatus: string
{
    case OPENED  = 'Ouvert';
    case VALIDATED  = 'Validé';
    case PAID = 'Payé';

    public function label(): string
    {
        return match($this) {
            self::OPENED  => 'Ouvert',
            self::VALIDATED => 'Validé',
            self::PAID => 'Payé',
        };
    }
}
