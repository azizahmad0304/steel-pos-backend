<?php

namespace App\Providers;

use App\Services\BackupService;
use App\Services\InvoiceService;
use App\Services\ReportService;
use App\Services\StockService;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(StockService::class);
        $this->app->singleton(InvoiceService::class);
        $this->app->singleton(BackupService::class);
        $this->app->singleton(ReportService::class);
    }

    public function boot(): void
    {
        Sanctum::getAccessTokenFromRequestUsing(function ($request) {
            return $request->bearerToken() ?? $request->query('token');
        });
    }
}
