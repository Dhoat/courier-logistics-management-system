<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $entities = [
            'users',
            'branches',
            'hubs',
            'customers',
            'shipments',
            'tracking',
            'manifests',
            'bags',
            'invoices',
            'reports',
            'settings'
        ];

        $actions = ['view', 'create', 'edit', 'delete'];

        // Create Permissions
        foreach ($entities as $entity) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$action} {$entity}"]);
            }
        }

        // Roles
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        // Super Admin bypasses everything, no explicit permissions needed

        $admin = Role::firstOrCreate(['name' => 'Admin']);
        $admin->givePermissionTo(Permission::all());
        $admin->revokePermissionTo('delete settings');

        $operationsManager = Role::firstOrCreate(['name' => 'Operations Manager']);
        $operationsManager->givePermissionTo([
            'view branches', 'view hubs', 'view customers',
            'view shipments', 'create shipments', 'edit shipments', 'delete shipments',
            'view tracking', 'create tracking', 'edit tracking', 'delete tracking',
            'view manifests', 'create manifests', 'edit manifests', 'delete manifests',
            'view bags', 'create bags', 'edit bags', 'delete bags',
            'view reports', 'create reports', 'edit reports', 'delete reports'
        ]);

        $hubManager = Role::firstOrCreate(['name' => 'Hub Manager']);
        $hubManager->givePermissionTo([
            'view shipments', 'edit shipments',
            'view tracking', 'create tracking', 'edit tracking',
            'view manifests', 'create manifests', 'edit manifests', 'delete manifests',
            'view bags', 'create bags', 'edit bags', 'delete bags',
            'view reports'
        ]);

        $branchManager = Role::firstOrCreate(['name' => 'Branch Manager']);
        $branchManager->givePermissionTo([
            'view customers', 'create customers', 'edit customers',
            'view shipments', 'create shipments', 'edit shipments',
            'view tracking', 'create tracking', 'edit tracking',
            'view manifests', 'view bags',
            'view reports'
        ]);

        $deliveryStaff = Role::firstOrCreate(['name' => 'Delivery Staff']);
        $deliveryStaff->givePermissionTo([
            // View Assigned Shipments Only handles via Policy logic
            'view shipments', 
            // Delivery operations
            'create tracking', 'edit tracking'
        ]);

        $customerSupport = Role::firstOrCreate(['name' => 'Customer Support']);
        $customerSupport->givePermissionTo([
            'view customers',
            'view shipments',
            'view tracking',
            'view reports'
        ]);
    }
}
