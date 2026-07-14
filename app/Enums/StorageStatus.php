<?php

namespace App\Enums;

enum StorageStatus: string
{
    case PENDING  = 'En attente';
    case VALIDATED  = 'Validé';

    public function label(): string
    {
        return match($this) {
            self::PENDING  => 'En attente',
            self::VALIDATED => 'Validé',
        };
    }
}
