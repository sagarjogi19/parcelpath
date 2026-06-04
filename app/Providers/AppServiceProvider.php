<?php

namespace App\Providers;

use App\Contracts\CarrierRateClientInterface;
use App\Models\AdjustmentUpload;
use App\Models\BulkUpload;
use App\Models\ShipmentAdjustment;
use App\Policies\AdjustmentUploadPolicy;
use App\Policies\BulkUploadPolicy;
use App\Policies\ShipmentAdjustmentPolicy;
use App\Services\Carrier\MockCarrierHttpClient;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CarrierRateClientInterface::class, MockCarrierHttpClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Maatwebsite\Excel\Imports\HeadingRowFormatter::default('none');
        Paginator::defaultView('pagination.simple');
        Paginator::defaultSimpleView('pagination.simple');

        Gate::policy(BulkUpload::class, BulkUploadPolicy::class);
        Gate::policy(AdjustmentUpload::class, AdjustmentUploadPolicy::class);
        Gate::policy(ShipmentAdjustment::class, ShipmentAdjustmentPolicy::class);
    }
}
