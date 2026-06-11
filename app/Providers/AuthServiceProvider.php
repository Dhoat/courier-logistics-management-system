<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

use App\Models\User;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\Customer;
use App\Models\Shipment;
use App\Models\TrackingHistory;
use App\Models\Manifest;
use App\Models\Bag;
use App\Models\Invoice;
use App\Models\SystemSetting;

use App\Policies\UserPolicy;
use App\Policies\BranchPolicy;
use App\Policies\HubPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\ShipmentPolicy;
use App\Policies\TrackingPolicy;
use App\Policies\ManifestPolicy;
use App\Policies\BagPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\SettingPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Branch::class => BranchPolicy::class,
        Hub::class => HubPolicy::class,
        Customer::class => CustomerPolicy::class,
        Shipment::class => ShipmentPolicy::class,
        TrackingHistory::class => TrackingPolicy::class,
        Manifest::class => ManifestPolicy::class,
        Bag::class => BagPolicy::class,
        Invoice::class => InvoicePolicy::class,
        SystemSetting::class => SettingPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Spatie Permission Super Admin Bypass
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });
    }
}
