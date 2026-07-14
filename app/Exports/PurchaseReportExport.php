<?php

namespace App\Exports;

use App\Models\Appro\Purchase;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class PurchaseReportExport implements FromQuery, WithHeadings, WithMapping, WithEvents, ShouldAutoSize
{
    public function __construct(
        protected ?string $start = null,
        protected ?string $end = null,
        protected ?int $depositId = null,
        protected ?int $productId = null,
        protected ?string $search = null,
    ) {}

    public function query()
    {
        return Purchase::query()
            ->with(['deposit', 'product'])
            ->when($this->search, fn($q) => $q
                ->whereHas('product', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('deposit', fn($b) => $b->where('name', 'like', "%{$this->search}%"))
            )
            ->when($this->depositId, fn($q) => $q->where('deposit_id', $this->depositId))
            ->when($this->productId, fn($q) => $q->where('product_id', $this->productId))
            ->when($this->start && $this->end, fn($q) => $q->whereBetween('date_purchase', [$this->start, $this->end]))
            ->orderBy('date_purchase', 'desc');
    }

    public function headings(): array
    {
        return [
            'Date', 'Dépôt', 'Produit', 'Quantité', 'Prix Unitaire', 'Prix Total'
        ];
    }

    public function map($row): array
    {
        $total = (float)($row->total_price ?? $row->unit_price * $row->quantity);
        return [
            optional($row->date_purchase)->format('d/m/Y'),
            $row->deposit?->name,
            $row->product?->name,
            (float)$row->quantity,
            (float)$row->unit_price,
            (float)$total,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Header styling: bold + colored background
                $headerRange = 'A1:F1';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E0F2FE'); // light blue
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Determine last row with data
                $highestRow = $sheet->getHighestRow();

                // Compute totals from the column values (D = qty, F = total)
                $totalRow = $highestRow + 1;
                $sheet->setCellValue("A{$totalRow}", 'Totaux');
                $sheet->mergeCells("A{$totalRow}:C{$totalRow}");
                $sheet->setCellValue("D{$totalRow}", "=SUM(D2:D{$highestRow})");
                $sheet->setCellValue("F{$totalRow}", "=SUM(F2:F{$highestRow})");

                // Style totals row
                $totalsRange = "A{$totalRow}:F{$totalRow}";
                $sheet->getStyle($totalsRange)->getFont()->setBold(true);
                $sheet->getStyle($totalsRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7'); // light amber

                // Number formats for numeric columns
                $sheet->getStyle("D2:D{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("E2:E{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("F2:F{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');

                // Apply thin borders to the whole table (headers + data + totals)
                $fullRange = "A1:F{$totalRow}";
                $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
