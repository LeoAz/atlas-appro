<?php

use App\Http\Controllers\Appro\LoadingReportExportController;
use App\Http\Controllers\Appro\LoadingTicketController;
use App\Http\Controllers\Appro\OrderVoucherController;
use App\Http\Controllers\Appro\PurchaseReportExportController;
use App\Http\Controllers\Appro\PurchaseVoucherController;
use App\Http\Controllers\Appro\StorageReportExportController;
use App\Http\Controllers\Appro\StorageReportPdfController;
use App\Http\Controllers\Appro\StorageVoucherController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    //Route::redirect('settings', 'settings/profile');
    Volt::route('/', 'administration.users')->name('users');
    Route::prefix('administration')
        ->name('administration.')
        ->group(function () {
            Volt::route('organisation', 'administration.organisation')->name('organisation');
            Volt::route('users', 'administration.users')->name('users');
            Volt::route('roles', 'administration.roles')->name('roles');
        });

    Route::prefix('exploitation')
        ->name('exploitation.')
        ->group(function () {
            Volt::route('/vehicles', 'exploitation.vehicles')->name('vehicles');
            Volt::route('/products', 'exploitation.products')->name('products');
            Volt::route('/clients', 'exploitation.clients')->name('clients');
            Volt::route('/clients/{client}', 'exploitation.client-details')->name('clients.details');
            Route::get('/clients-print', \App\Http\Controllers\Exploitation\ClientListPrintController::class)
                ->name('clients.list.print');
            Route::get('/clients/{client}/print', \App\Http\Controllers\Exploitation\ClientStatementController::class)
                ->name('clients.print');
            Volt::route('/providers', 'exploitation.providers')->name('providers');
        });

    Route::prefix('operation')
        ->name('operation.')
        ->group(function () {
            Volt::route('/deposit', 'operation.deposits')->name('deposits');
            Volt::route('/deposit/{deposit}', 'operation.deposit-details')->name('deposit-details');
            Volt::route('/inventories', 'operation.inventories')->name('inventories');
        });

    Route::prefix('appro')
        ->name('appro.')
        ->group(function () {
            Volt::route('/loadings', 'appro.loadings')->name('loadings');
            Volt::route('/orders', 'appro.orders')->name('orders');
            Volt::route('/purchases', 'appro.purchases')->name('purchases');
            Volt::route('/purchase-reports', 'appro.purchase-reports')->name('purchase-reports');
            Volt::route('/storage-reports', 'appro.storage-reports')->name('storage-reports');
            Volt::route('/loading-reports', 'appro.loading-reports')->name('loading-reports');
            Volt::route('/purchase-vouchers', 'appro.purchase-vouchers')->name('purchase-vouchers');
            Volt::route('/storages', 'appro.storages')->name('storages');
            Volt::route('/voucher-storages', 'appro.storage-vouchers')->name('storage-vouchers');
            Volt::route('/removals', 'appro.removals')->name('removals');
            Volt::route('/removal-vouchers', 'appro.removal-vouchers')->name('removal-vouchers');
            Volt::route('/loadings/{uuid}/details', 'appro.loading-details')->name('loadings.details');
            Volt::route('/loading-margin-reports', \App\Livewire\Reports\LoadingMarginReport::class)->name('loading-margin-reports');
            Route::get('/loading-margin-reports/print', \App\Http\Controllers\Reports\LoadingMarginReportPrintController::class)->name('loading-margin.print');
            Volt::route('/stock-reports-global', 'appro.stock-reports-global')->name('reports.stock-global');
            Route::get('/loadings/{loading:uuid}/bc', LoadingTicketController::class)
                ->name('loadings.bc');
            Route::get('/stock-reports-global/export', \App\Http\Controllers\Appro\StockReportGlobalExportController::class)
                ->name('reports.stock.export');
            Route::get('/stock-reports-global/pdf', \App\Http\Controllers\Appro\StockReportGlobalPdfController::class)
                ->name('reports.stock.pdf');
            Route::get('/purchase-vouchers/{voucher:uuid}/print', PurchaseVoucherController::class)
                ->name('purchase-vouchers.print');
            Route::get('/order-vouchers/{voucher:uuid}/print', OrderVoucherController::class)
                ->name('orders.voucher');
            Route::get('/removal-vouchers/{voucher:uuid}/print', \App\Http\Controllers\Appro\RemovalVoucherPrintController::class)
                ->name('removal-vouchers.print');
            // Export CSV (Excel compatible) for Purchase Reports
            Route::get('/purchase-reports/export', PurchaseReportExportController::class)
                ->name('purchase-reports.export');
            // Export for Storage Reports
            Route::get('/storage-reports/export', StorageReportExportController::class)
                ->name('storage-reports.export');
            Route::get('/storage-reports/pdf', StorageReportPdfController::class)
                ->name('storage-reports.pdf');
            // Export for Loading Reports
            Route::get('/loading-reports/export', LoadingReportExportController::class)
                ->name('loading-reports.export');
            Route::get('/storage/{voucher:uuid}/print', StorageVoucherController::class)
                ->name('storage-vouchers.print');
        });

    Route::prefix('sale')
        ->name('sale.')
        ->group(function () {
            Volt::route('/deposit-sales', 'sale.deposit-sales')->name('deposit-sales');
            Volt::route('/loading-sales', 'sale.loading-sales')->name('loading-sales');
            Volt::route('/proformas', 'sale.proformas')->name('proformas');
            Volt::route('/payments', 'sale.payments')->name('payments');
            Volt::route('/payments-report', 'sale.payments-report')->name('payments-report');
            Volt::route('/client-statement-report', 'sale.client-statement-report')->name('client-statement-report');
            Volt::route('/turnover-reports', 'sale.turnover-reports')->name('turnover-reports');
            \App\Http\Controllers\Sale\DeliverySlipController::class;
            Route::get('/deliveries/{delivery:uuid}/print', \App\Http\Controllers\Sale\DeliverySlipController::class)
                ->name('deliveries.print');
            // Sales Invoice PDF
            Route::get('/invoices/{sale:uuid}/print', \App\Http\Controllers\Sale\InvoiceController::class)
                ->name('invoices.print');
            // Proforma PDF
            Route::get('/proformas/{sale:uuid}/print', \App\Http\Controllers\Sale\ProformaController::class)
                ->name('proformas.print');
            // Turnover Reports Export
            Route::get('/turnover-reports/export', \App\Http\Controllers\Sale\TurnoverReportExportController::class)
                ->name('turnover-reports.export');
        });

Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
