<?php

namespace App\Exports;

use App\Enums\LoadingStatus;
use App\Models\Appro\Loading;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class LoadingReportExport implements FromQuery, WithHeadings, WithMapping, WithEvents, ShouldAutoSize
{
    public function __construct(
        protected ?string $start = null,
        protected ?string $end = null,
        protected ?int $depositId = null,
        protected ?int $vehicleId = null,
    ) {}

    public function query()
    {
        return Loading::query()
            ->with(['vehicle', 'product', 'deposit', 'items.sale.client', 'expenses'])
            ->when($this->depositId, fn($q) => $q->where('deposit_id', $this->depositId))
            ->when($this->vehicleId, fn($q) => $q->where('vehicle_id', $this->vehicleId))
            ->when($this->start && $this->end, fn($q) => $q->whereBetween('date_loading', [$this->start, $this->end]))
            ->orderBy('date_loading', 'desc');
    }

    public function headings(): array
    {
        return ['Date', 'Code', 'Véhicule', 'Produit', 'Quantité (L)', 'Vente (FCFA)', 'Charges (FCFA)', 'Marge (FCFA)', 'Rentabilité', 'État', 'Dépôt', 'Client'];
    }

    public function map($row): array
    {
        $veh = $row->vehicle?->registration_number;
        $client = optional(optional($row->items->first())->sale?->client)->name;
        $marge = $row->margin;
        $status = LoadingStatus::tryFrom($row->status)?->label() ?? $row->status;

        return [
            optional($row->date_loading)->format('d/m/Y'),
            $row->code,
            $veh,
            $row->product?->name,
            (float) $row->quantity,
            (float) $row->total_sale,
            (float) $row->total_expenses,
            (float) $marge,
            $marge >= 0 ? 'Rentable' : 'Perte',
            $status,
            $row->deposit?->name,
            $client,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                // Header styling
                $headerRange = 'A1:L1';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E0F2FE');
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $highestRow = $sheet->getHighestRow();
                $totalRow = $highestRow + 1;
                $sheet->setCellValue("A{$totalRow}", 'Totaux');
                $sheet->mergeCells("A{$totalRow}:D{$totalRow}");

                // Sums for columns E, F, G, H
                $sheet->setCellValue("E{$totalRow}", "=SUM(E2:E{$highestRow})");
                $sheet->setCellValue("F{$totalRow}", "=SUM(F2:F{$highestRow})");
                $sheet->setCellValue("G{$totalRow}", "=SUM(G2:G{$highestRow})");
                $sheet->setCellValue("H{$totalRow}", "=SUM(H2:H{$highestRow})");

                $totalsRange = "A{$totalRow}:L{$totalRow}";
                $sheet->getStyle($totalsRange)->getFont()->setBold(true);
                $sheet->getStyle($totalsRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');

                // Formats
                $sheet->getStyle("E2:E{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("F2:H{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');

                // Conditional formatting for Profitability
                for ($i = 2; $i <= $highestRow; $i++) {
                    $cell = $sheet->getCell("I{$i}");
                    if ($cell->getValue() === 'Perte') {
                        $sheet->getStyle("I{$i}")->getFont()->getColor()->setRGB('EF4444');
                    } else {
                        $sheet->getStyle("I{$i}")->getFont()->getColor()->setRGB('10B981');
                    }
                }

                // Apply thin borders to the whole table
                $fullRange = "A1:L{$totalRow}";
                $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
