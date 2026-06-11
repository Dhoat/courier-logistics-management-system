<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Eloquent\BranchRepository;

use App\Repositories\Contracts\HubRepositoryInterface;
use App\Repositories\Eloquent\HubRepository;

use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Eloquent\CustomerRepository;

use App\Repositories\Contracts\ShipmentRepositoryInterface;
use App\Repositories\Eloquent\ShipmentRepository;

use App\Repositories\Contracts\TrackingHistoryRepositoryInterface;
use App\Repositories\Eloquent\TrackingHistoryRepository;

use App\Repositories\Contracts\ShipmentScanRepositoryInterface;
use App\Repositories\Eloquent\ShipmentScanRepository;

use App\Repositories\Contracts\ManifestRepositoryInterface;
use App\Repositories\Eloquent\ManifestRepository;

use App\Repositories\Contracts\BagRepositoryInterface;
use App\Repositories\Eloquent\BagRepository;

use App\Repositories\Contracts\InvoiceRepositoryInterface;
use App\Repositories\Eloquent\InvoiceRepository;

use App\Repositories\Contracts\SystemSettingRepositoryInterface;
use App\Repositories\Eloquent\SystemSettingRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BranchRepositoryInterface::class, BranchRepository::class);
        $this->app->bind(HubRepositoryInterface::class, HubRepository::class);
        $this->app->bind(CustomerRepositoryInterface::class, CustomerRepository::class);
        $this->app->bind(ShipmentRepositoryInterface::class, ShipmentRepository::class);
        $this->app->bind(TrackingHistoryRepositoryInterface::class, TrackingHistoryRepository::class);
        $this->app->bind(ShipmentScanRepositoryInterface::class, ShipmentScanRepository::class);
        $this->app->bind(ManifestRepositoryInterface::class, ManifestRepository::class);
        $this->app->bind(BagRepositoryInterface::class, BagRepository::class);
        $this->app->bind(InvoiceRepositoryInterface::class, InvoiceRepository::class);
        $this->app->bind(SystemSettingRepositoryInterface::class, SystemSettingRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
