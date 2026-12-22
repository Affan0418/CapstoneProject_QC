<?php

use App\Http\Controllers\AgencyCustomerController;
use App\Http\Controllers\AgencyDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchCustomerController;
use App\Http\Controllers\BranchCustomerExcelController;
use App\Http\Controllers\BranchDashboardController;
use App\Http\Controllers\QcController;
use App\Http\Controllers\RegionAgencyController;
use App\Http\Controllers\RegionDashboardController;
use App\Http\Controllers\RegionReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', fn () => redirect()->route(auth()->user()->homeRoute()))->name('dashboard');

    Route::middleware('role:region')->prefix('region')->name('region.')->group(function () {
        Route::get('/dashboard', [RegionDashboardController::class, 'index'])->name('dashboard');
        Route::get('/agencies', [RegionAgencyController::class, 'index'])->name('agencies.index');
        Route::get('/reports', [RegionReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [RegionReportController::class, 'exportCsv'])->name('reports.export');

        Route::get('/customers/{customer}/qc', [QcController::class, 'edit'])->name('customers.qc.edit');
        Route::match(['put', 'patch'], '/customers/{customer}/qc', [QcController::class, 'update'])->name('customers.qc.update');
    });

    Route::middleware('role:admin_branch')
        ->prefix('branch')
        ->name('branch.')
        ->group(function () {
            Route::get('/dashboard', [BranchDashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/customers', [BranchCustomerController::class, 'index'])
                ->name('customers.index');

            Route::get('/customers/create', [BranchCustomerController::class, 'create'])
                ->name('customers.create');

            Route::post('/customers', [BranchCustomerController::class, 'store'])
                ->name('customers.store');

            // Import & Export Excel
            Route::get('/customers/import', [BranchCustomerExcelController::class, 'importForm'])
                ->name('customers.import');

            Route::post('/customers/import', [BranchCustomerExcelController::class, 'import'])
                ->name('customers.import.store');

            Route::get('/customers/template', [BranchCustomerExcelController::class, 'downloadTemplate'])
                ->name('customers.template');

            Route::get('/customers/export', [BranchCustomerExcelController::class, 'export'])
                ->name('customers.export');

            Route::get('/customers/{customer}/qc', [QcController::class, 'edit'])
                ->name('customers.qc.edit');

            Route::match(['put', 'patch'], '/customers/{customer}/qc', [QcController::class, 'update'])
                ->name('customers.qc.update');

            Route::get('/customers/{customer}', [BranchCustomerController::class, 'show'])
                ->name('customers.show');
        });

    Route::middleware('role:agency')->prefix('agency')->name('agency.')->group(function () {
        Route::get('/dashboard', [AgencyDashboardController::class, 'index'])->name('dashboard');

        Route::get('/customers', [AgencyCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}/qc', [QcController::class, 'edit'])->name('customers.qc.edit');
        Route::match(['put', 'patch'], '/customers/{customer}/qc', [QcController::class, 'update'])->name('customers.qc.update');
    });
});