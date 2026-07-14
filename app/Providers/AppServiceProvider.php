<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load Excel stubs only if the real package isn't available, to avoid fatal errors
        if (!interface_exists(\Maatwebsite\Excel\Concerns\FromQuery::class)) {
            $stubPath = base_path('app/Support/MaatwebsiteExcelStubs.php');
            if (file_exists($stubPath)) {
                require_once $stubPath;
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
