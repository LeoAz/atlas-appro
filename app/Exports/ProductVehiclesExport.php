<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class ProductVehiclesExport implements FromArray, WithHeadings, ShouldAutoSize, WithTitle
{
    /** @var array<int, array<string, mixed>> */
    protected array $rows;

    protected string $title;

    /**
     * @param array<int, array<string, mixed>> $rows Associat   ive rows with keys: date, vehicle, trailer, deposit, product, destination, quantity
     * @param string $title Sheet title
     */
    public function __construct(array $rows, string $title = 'Export')
    {
        $this->rows = $rows;
        $this->title = $title !== '' ? $title : 'Export';
    }

    /**
     * Return a simple array of indexed rows for Excel export
     *
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return array_map(function ($row) {
            return [
                $row['date'] ?? '',
                $row['code'] ?? '',
                $row['vehicle'] ?? '',
                $row['trailer'] ?? '',
                $row['deposit'] ?? '',
                $row['product'] ?? '',
                $row['destination'] ?? '',
                $row['quantity'] ?? '',
            ];
        }, $this->rows);
    }

    public function headings(): array
    {
        return ['Date', 'Code', 'Véhicule', 'Citerne', 'Dépôt', 'Produit', 'Position', 'Quantité'];
    }

    public function title(): string
    {
        return mb_substr($this->title, 0, 31) ?: 'Export';
    }
}
