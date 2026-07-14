<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RecordDailyStockHistory extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:record-daily-stock-history';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enregistre quotidiennement l\'historique des stocks pour tous les dépôts.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $deposits = \App\Models\Operation\Deposit::all();
        $this->info("Enregistrement de l'historique des stocks pour {$deposits->count()} dépôts...");

        foreach ($deposits as $deposit) {
            $deposit->updateStockHistory();
            $this->line("- Dépôt: {$deposit->name} [OK]");
        }

        $this->info("Enregistrement terminé.");
    }
}
