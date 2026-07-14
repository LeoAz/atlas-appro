<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class LoadingsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithTitle
{
    protected $query;

    public function __construct($query)
    {
        $this->query = $query;
    }

    public function collection()
    {
        return $this->query->get();
    }

    public function headings(): array
    {
        return [
            'Date',
            'Code',
            'Véhicule',
            'Citerne',
            'Produit',
            'Dépôt',
            'Position',
            'Quantité (L)',
            'Statut',
            'Clôturé',
        ];
    }

    public function map($loading): array
    {
        return [
            $loading->date_loading ? $loading->date_loading->format('d/m/Y') : '',
            $loading->code,
            $loading->vehicle?->registration_number,
            $loading->vehicle?->trailer_number,
            $loading->product?->name,
            $loading->deposit?->name,
            $loading->lastCity?->name ?? $loading->destination,
            $loading->quantity,
            $loading->status,
            $loading->is_closed ? 'Oui' : 'Non',
        ];
    }

    public function title(): string
    {
        return 'Liste des chargements';
    }
}
