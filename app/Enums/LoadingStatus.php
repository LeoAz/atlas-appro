<?php

namespace App\Enums;

enum LoadingStatus: string
{
    // Use code values for storage; provide French labels via label()
    case UNBILLED  = 'UNBILLED';
    case BILLED    = 'BILLED';
    case STORED    = 'STORED';
    case PARTIAL   = 'PARTIAL';

    public function label(): string
    {
        return match($this) {
            self::UNBILLED => 'Non facturé',
            self::BILLED   => 'Facturé',
            self::STORED   => 'Stocker',
            self::PARTIAL  => 'Facture partiel',
        };
    }
}
