<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case AVAILABLE  = 'Disponible';
    case ON_TRIP = 'En voyage';

    public function label(): string
    {
        return match($this) {
            self::AVAILABLE  => 'Disponible',
            self::ON_TRIP => 'En voyage',
        };
    }
}
