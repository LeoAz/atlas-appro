<?php

namespace App\Exports;

use App\Models\Appro\Loading;
use App\Models\Operation\Deposit;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Carbon\Carbon;

class LoadingMarginReportExport implements FromCollection, WithHeadings, WithMapping, WithEvents, ShouldAutoSize
{
    public function __construct(
        protected $startDate,
        protected $endDate,
        protected $depositId = null,
        protected $vehicleId = null
    ) {}

    protected function getStats()
    {
        setlocale(LC_TIME, 'fr_FR.UTF-8');
        Carbon::setLocale('fr');

        $now = now();
        $deposit_id = $this->depositId;
        $vehicle_id = $this->vehicleId;

        // Marge du jour
        $marginDay = $this->calculateMarginForPeriod($now->copy()->startOfDay(), $now->copy()->endOfDay());

        // Marges mensuelles pour l'année en cours
        $monthlyMargins = [];
        $currentMonth = $now->month;
        $year = $now->year;

        for ($m = 1; $m <= $currentMonth; $m++) {
            $startOfMonth = Carbon::create($year, $m, 1)->startOfMonth()->toDateTimeString();
            $endOfMonth = Carbon::create($year, $m, 1)->endOfMonth()->toDateTimeString();

            $query = Loading::query()
                ->whereBetween('date_loading', [$startOfMonth, $endOfMonth]);

            if ($deposit_id) {
                $query->where('deposit_id', $deposit_id);
            }

            if ($vehicle_id) {
                $query->where('vehicle_id', $vehicle_id);
            }

            $margin = $query->get()
                ->sum(function ($loading) {
                    return $loading->margin;
                });

            $monthlyMargins[] = [
                'month_name' => Carbon::create($year, $m, 1)->translatedFormat('F'),
                'margin' => $margin
            ];
        }

        $marginYear = collect($monthlyMargins)->sum('margin');

        return [
            'day' => $marginDay,
            'monthly' => $monthlyMargins,
            'year' => $marginYear,
        ];
    }

    protected function calculateMarginForPeriod($start, $end)
    {
        $query = Loading::query()
            ->whereBetween('date_loading', [$start, $end]);

        if ($this->depositId) {
            $query->where('deposit_id', $this->depositId);
        }

        if ($this->vehicleId) {
            $query->where('vehicle_id', $this->vehicleId);
        }

        return $query->get()
            ->sum(function ($loading) {
                return $loading->margin;
            });
    }

    public function collection()
    {
        $query = Loading::with(['vehicle', 'deposit', 'expenses', 'items', 'lastCity'])
            ->whereBetween('date_loading', [$this->startDate, $this->endDate]);

        if ($this->depositId) {
            $query->where('deposit_id', $this->depositId);
        }

        if ($this->vehicleId) {
            $query->where('vehicle_id', $this->vehicleId);
        }

        return $query->latest('date_loading')->get();
    }

    public function headings(): array
    {
        return [
            ['RAPPORT DES MARGES PAR CHARGEMENT'],
            ['Période du : ' . \Carbon\Carbon::parse($this->startDate)->format('d/m/Y') . ' au ' . \Carbon\Carbon::parse($this->endDate)->format('d/m/Y')],
            [''],
            [
                'Date',
                'Camion',
                'Capacité',
                'Axe',
                'Prix Dépôt',
                'Transport',
                'Droit Douane',
                'Frais Passage',
                'Frais Transit',
                'Autre Charge',
                'Charge Total',
                'Vente',
                'Total Marge'
            ]
        ];
    }

    public function map($loading): array
    {
        return [
            $loading->date_loading?->format('d/m/Y'),
            $loading->vehicle?->registration_number,
            $loading->quantity,
            $loading->lastCity?->name ?? $loading->destination ?? 'N/A',
            $loading->total_purchase_amount,
            $loading->transport_expense,
            $loading->droit_douane_expense,
            $loading->frais_passage_expense,
            $loading->frais_transit_expense,
            $loading->autre_charge_expense,
            $loading->total_expenses,
            $loading->total_sale,
            $loading->margin
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastColumn = 'M';

                // Titre principal
                $sheet->mergeCells('A1:' . $lastColumn . '1');
                $sheet->getStyle('A1')->getFont()->setSize(16)->setBold(true);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Période
                $sheet->mergeCells('A2:' . $lastColumn . '2');
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // En-tête du tableau (Ligne 4)
                $headerRange = 'A4:' . $lastColumn . '4';
                $sheet->getStyle($headerRange)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1E40AF'] // Blue-800
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Données
                $dataRange = 'A5:' . $lastColumn . $lastRow;
                $sheet->getStyle($dataRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                // Formats numériques
                $sheet->getStyle('C5:C' . $lastRow)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('E5:' . $lastColumn . $lastRow)->getNumberFormat()->setFormatCode('#,##0');

                // Bordures
                $sheet->getStyle('A4:' . $lastColumn . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                // Alternance de couleurs pour les lignes
                for ($row = 5; $row <= $lastRow; $row++) {
                    if ($row % 2 == 0) {
                        $sheet->getStyle('A' . $row . ':' . $lastColumn . $row)->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setRGB('F3F4F6');
                    }

                    // Couleur pour la marge (Positive ou Négative)
                    $marginValue = $sheet->getCell('M' . $row)->getValue();
                    if ($marginValue < 0) {
                        $sheet->getStyle('M' . $row)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC2626')); // Red-600
                    } else {
                        $sheet->getStyle('M' . $row)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('16A34A')); // Green-600
                    }
                }

                // Totaux
                $totalRow = $lastRow + 1;
                $sheet->setCellValue('A' . $totalRow, 'TOTAUX');
                $sheet->mergeCells('A' . $totalRow . ':B' . $totalRow);
                $sheet->setCellValue('C' . $totalRow, '=SUM(C5:C' . $lastRow . ')');
                $sheet->setCellValue('E' . $totalRow, '=SUM(E5:E' . $lastRow . ')');
                $sheet->setCellValue('F' . $totalRow, '=SUM(F5:F' . $lastRow . ')');
                $sheet->setCellValue('G' . $totalRow, '=SUM(G5:G' . $lastRow . ')');
                $sheet->setCellValue('H' . $totalRow, '=SUM(H5:H' . $lastRow . ')');
                $sheet->setCellValue('I' . $totalRow, '=SUM(I5:I' . $lastRow . ')');
                $sheet->setCellValue('J' . $totalRow, '=SUM(J5:J' . $lastRow . ')');
                $sheet->setCellValue('K' . $totalRow, '=SUM(K5:K' . $lastRow . ')');
                $sheet->setCellValue('L' . $totalRow, '=SUM(L5:L' . $lastRow . ')');
                $sheet->setCellValue('M' . $totalRow, '=SUM(M5:M' . $lastRow . ')');

                $footerRange = 'A' . $totalRow . ':' . $lastColumn . $totalRow;
                $sheet->getStyle($footerRange)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E5E7EB']
                    ],
                ]);
                $sheet->getStyle('C' . $totalRow . ':' . $lastColumn . $totalRow)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle($footerRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                // Récapitulatif Temporel
                $stats = $this->getStats();
                $statsStartRow = $totalRow + 3;

                $sheet->setCellValue('A' . $statsStartRow, 'RÉCAPITULATIF TEMPOREL');
                $sheet->mergeCells('A' . $statsStartRow . ':C' . $statsStartRow);
                $sheet->getStyle('A' . $statsStartRow)->getFont()->setBold(true)->setSize(12);

                $currentRow = $statsStartRow + 1;
                $sheet->setCellValue('A' . $currentRow, 'Marge du jour :');
                $sheet->setCellValue('C' . $currentRow, $stats['day']);
                $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                if ($stats['day'] < 0) $sheet->getStyle('C' . $currentRow)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC2626'));

                $currentRow++;
                $sheet->setCellValue('A' . $currentRow, 'Détail mensuel (' . now()->year . ')');
                $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true)->setItalic(true);

                foreach ($stats['monthly'] as $monthData) {
                    $currentRow++;
                    $sheet->setCellValue('A' . $currentRow, ucfirst($monthData['month_name']));
                    $sheet->setCellValue('C' . $currentRow, $monthData['margin']);
                    $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                    if ($monthData['margin'] < 0) $sheet->getStyle('C' . $currentRow)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC2626'));
                }

                $currentRow++;
                $sheet->setCellValue('A' . $currentRow, 'Marge cumulée ' . now()->year . ' :');
                $sheet->setCellValue('C' . $currentRow, $stats['year']);
                $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->getFont()->setBold(true);
                $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                if ($stats['year'] < 0) {
                    $sheet->getStyle('C' . $currentRow)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC2626'));
                }

                // Bordures pour le récap
                $sheet->getStyle('A' . $statsStartRow . ':C' . $currentRow)->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
            },
        ];
    }
}
