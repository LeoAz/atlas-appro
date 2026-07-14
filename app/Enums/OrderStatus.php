<?php

namespace App\Enums;

enum OrderStatus: string
{
    case VALIDATED  = 'Validé';
    case NOT_VALIDATED  = 'Non validé';
    case PENDING = 'En cours';

    public function label(): string
    {
        return match($this) {
            self::VALIDATED  => 'Validé',
            self::NOT_VALIDATED => 'Non Validé',
            self::PENDING => 'En cours',
        };
    }
}
