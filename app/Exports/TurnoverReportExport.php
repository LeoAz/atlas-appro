<?php

namespace App\Exports;

use App\Models\Sale\Sale;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class TurnoverReportExport implements FromQuery, WithHeadings, WithMapping, WithEvents, ShouldAutoSize
{
    public function __construct(
        protected ?string $start = null,
        protected ?string $end = null,
        protected ?int $depositId = null,
        protected ?string $saleType = null,
    ) {}

    public function query()
    {
        return Sale::query()
            ->with(['deposit', 'client'])
            ->when($this->depositId, fn($q) => $q->where('deposit_id', $this->depositId))
            ->when($this->saleType, fn($q) => $q->where('type', $this->saleType))
            ->when($this->start && $this->end, fn($q) => $q->whereBetween('sale_date', [$this->start, $this->end]))
            ->orderBy('sale_date', 'desc');
    }

    public function headings(): array
    {
        return [
            'Code', 'Date', 'Quantité', 'Client', 'P.Unitaire', 'Prix total'
        ];
    }

    public function map($row): array
    {
        $total = (float)($row->sale_total ?? $row->unit_price * $row->quantity);
        return [
            $row->code,
            optional($row->sale_date)->format('d/m/Y'),
            (float)$row->quantity,
            $row->client?->name,
            (float)$row->unit_price,
            (float)$total,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Header styling
                $headerRange = 'A1:F1';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E0F2FE');
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $highestRow = $sheet->getHighestRow();

                // Totals row
                $totalRow = $highestRow + 1;
                $sheet->setCellValue("A{$totalRow}", 'Totaux');
                $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
                $sheet->setCellValue("C{$totalRow}", "=SUM(C2:C{$highestRow})");
                $sheet->setCellValue("F{$totalRow}", "=SUM(F2:F{$highestRow})");

                $totalsRange = "A{$totalRow}:F{$totalRow}";
                $sheet->getStyle($totalsRange)->getFont()->setBold(true);
                $sheet->getStyle($totalsRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');

                // Number formats
                $sheet->getStyle("C2:C{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("E2:E{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("F2:F{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');

                // Borders
                $fullRange = "A1:F{$totalRow}";
                $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
