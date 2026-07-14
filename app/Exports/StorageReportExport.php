<?php

namespace App\Exports;

use App\Models\Appro\Storage;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class StorageReportExport implements FromQuery, WithHeadings, WithMapping, WithEvents, ShouldAutoSize
{
    public function __construct(
        protected ?string $start = null,
        protected ?string $end = null,
        protected ?int $depositId = null,
        protected ?string $search = null,
        protected ?string $depositType = null,
    ) {}

    public function query()
    {
        return Storage::query()
            ->with(['deposit', 'loading.product', 'loading.vehicle'])
            ->when($this->depositId, fn($q) => $q->where('deposit_id', $this->depositId))
            ->when($this->depositType, function ($q) {
                if ($this->depositType === 'storage') {
                    $q->whereHas('deposit', fn($dq) => $dq->where('is_stokage', true));
                } elseif ($this->depositType === 'loading') {
                    $q->whereHas('deposit', fn($dq) => $dq->where('is_stokage', false));
                }
            })
            ->when($this->start && $this->end, fn($q) => $q->whereBetween('storage_date', [$this->start, $this->end]))
            ->orderBy('storage_date', 'desc');
    }

    public function headings(): array
    {
        // Date, Véhicule / Citerne, Quantité, Produit, Dépôt
        return ['Date', 'Véhicule / Citerne', 'Quantité', 'Produit', 'Dépôt'];
    }

    public function map($row): array
    {
        $veh = optional($row->loading?->vehicle)->registration_number;
        $trl = optional($row->loading?->vehicle)->trailer_number;
        $vehLabel = trim(($veh ?? '') . ($trl ? ' / ' . $trl : ''));
        return [
            optional($row->storage_date)->format('d/m/Y'),
            $vehLabel,
            (float) $row->quantity,
            optional($row->loading?->product)->name,
            $row->deposit?->name,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                // Header styling: bold and light blue
                $headerRange = 'A1:E1';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E0F2FE');
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $highestRow = $sheet->getHighestRow();
                $totalRow = $highestRow + 1;
                $sheet->setCellValue("A{$totalRow}", 'Totaux');
                $sheet->mergeCells("A{$totalRow}:C{$totalRow}");
                // Quantity column is column C
                $sheet->setCellValue("C{$totalRow}", "=SUM(C2:C{$highestRow})");

                $totalsRange = "A{$totalRow}:E{$totalRow}";
                $sheet->getStyle($totalsRange)->getFont()->setBold(true);
                $sheet->getStyle($totalsRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');

                // Number format for quantity column
                $sheet->getStyle("C2:C{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');

                // Apply thin borders to the whole table
                $fullRange = "A1:E{$totalRow}";
                $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
