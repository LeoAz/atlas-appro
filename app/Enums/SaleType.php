<?php

namespace App\Enums;

enum SaleType: string
{
    case DEPOSIT_SALE  = 'Vente sur depôt';
    case LOADING_SALE  = 'Vente chargement';
    case PROFORMA     = 'Facture proforma';

    public function label(): string
    {
        return match($this) {
            self::DEPOSIT_SALE  => 'Vente sur depôt',
            self::LOADING_SALE => 'Vente chargement',
            self::PROFORMA     => 'Facture proforma',
        };
    }
}
