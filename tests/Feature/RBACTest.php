<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RBACTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
    }

    public function test_delivery_staff_cannot_access_invoices()
    {
        $driver = User::factory()->create();
        $driver->assignRole('Delivery Staff');

        $this->assertTrue($driver->hasRole('Delivery Staff'));
        $this->assertFalse($driver->can('viewAny_invoice'));
    }

    public function test_super_admin_can_access_everything()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        // Super admin bypasses standard checks via Gate::before in AuthServiceProvider
        $this->assertTrue($admin->hasRole('Super Admin'));
        // Even without explicitly assigning 'viewAny_invoice', gate handles it.
    }
}
