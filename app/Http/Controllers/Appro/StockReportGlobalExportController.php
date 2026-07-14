<?php

namespace App\Http\Controllers\Appro;

use App\Http\Controllers\Controller;
use App\Models\Operation\Deposit;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StockReportGlobalExportController extends Controller
{
    public function __invoke(Request $request)
    {
        $depositType = $request->query('type');
        $depositId = $request->query('deposit_id');

        $query = Deposit::query()
            ->with(['compartments.product'])
            ->when($depositType, function ($q) use ($depositType) {
                if ($depositType === 'storage') $q->where('is_stokage', true);
                if ($depositType === 'loading') $q->where('is_stokage', false);
            })
            ->when($depositId, fn($q) => $q->where('id', $depositId));

        $deposits = $query->get();

        $rows = collect();
        foreach ($deposits as $deposit) {
            // Ligne de résumé du dépôt
            $rows->push([
                'code' => $deposit->code,
                'deposit_name' => $deposit->name,
                'city' => $deposit->city,
                'type' => $deposit->is_stokage ? 'Stockage' : 'Chargement',
                'compartment' => 'CAPACITÉ TOTALE',
                'product' => '',
                'quantity' => $deposit->capacity,
                'is_total' => true,
            ]);

            foreach ($deposit->compartments as $compartment) {
                $rows->push([
                    'code' => '',
                    'deposit_name' => '',
                    'city' => '',
                    'type' => '',
                    'compartment' => $compartment->name ?: 'Compartiment',
                    'product' => $compartment->product?->name,
                    'quantity' => $compartment->quantity,
                    'is_total' => false,
                ]);
            }

            // Ligne de sous-total stock pour le dépôt
            $rows->push([
                'code' => '',
                'deposit_name' => '',
                'city' => '',
                'type' => '',
                'compartment' => 'STOCK TOTAL',
                'product' => '',
                'quantity' => $deposit->compartments->sum('quantity'),
                'is_total' => true,
            ]);

            // Ligne vide pour séparer les dépôts
            $rows->push([
                'code' => '', 'deposit_name' => '', 'city' => '', 'type' => '', 'compartment' => '', 'product' => '', 'quantity' => '', 'is_total' => false
            ]);
        }

        $export = new class($rows) implements FromCollection, WithHeadings, WithMapping {
            public function __construct(protected $collection) {}
            public function collection() { return $this->collection; }
            public function headings(): array {
                return ['Code Dépôt', 'Dépôt', 'Ville', 'Type', 'Compartiment', 'Produit', 'Stock'];
            }
            public function map($row): array {
                return [
                    $row['code'],
                    $row['deposit_name'],
                    $row['city'],
                    $row['type'],
                    $row['compartment'],
                    $row['product'],
                    $row['quantity'],
                ];
            }
        };

        return Excel::download($export, 'rapport_stock_global_' . now()->format('Ymd_His') . '.xlsx');
    }
}
