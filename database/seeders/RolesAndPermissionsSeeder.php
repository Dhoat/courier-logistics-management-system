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
            'users', 'branches', 'hubs', 'customers', 'shipments', 
            'tracking', 'manifests', 'bags', 'invoices', 'reports', 
            'settings', 'drs', 'audit_logs'
        ];

        $actions = ['view', 'create', 'edit', 'delete'];

        // Create CRUD Permissions
        foreach ($entities as $entity) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$action} {$entity}",
                    'guard_name' => 'web',
                ]);
            }
        }

        // Operational Permissions
        $operationalPermissions = [
            'cross_branch_access',
            'scan shipments', 'deliver shipments', 'ndr shipments', 'rto shipments', 'cancel shipments', 'view pod',
            'assign driver', 'assign manifest', 'assign bag', 'create pod',
            'seal manifests', 'dispatch manifests', 'receive manifests', 'cancel manifests', 'add shipment to manifest', 'remove shipment from manifest',
            'seal bags', 'dispatch bags', 'receive bags', 'cancel bags', 'add shipment to bag', 'remove shipment from bag',
            'manage drs', 'dispatch drs', 'close drs'
        ];

        foreach ($operationalPermissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // Roles
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        // Super Admin bypasses everything via Gate

        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->givePermissionTo(Permission::all());
        $admin->revokePermissionTo('delete settings');

        $operationsManager = Role::firstOrCreate(['name' => 'Operations Manager', 'guard_name' => 'web']);
        $operationsManager->givePermissionTo([
            'view branches', 'view hubs', 'view customers',
            'view shipments', 'create shipments', 'edit shipments', 'delete shipments',
            'scan shipments', 'deliver shipments', 'ndr shipments', 'rto shipments', 'cancel shipments', 'view pod',
            'assign driver', 'assign manifest', 'assign bag', 'create pod',
            'view tracking', 'create tracking', 'edit tracking', 'delete tracking',
            'view manifests', 'create manifests', 'edit manifests', 'delete manifests',
            'seal manifests', 'dispatch manifests', 'receive manifests', 'cancel manifests', 'add shipment to manifest', 'remove shipment from manifest',
            'view bags', 'create bags', 'edit bags', 'delete bags',
            'seal bags', 'dispatch bags', 'receive bags', 'cancel bags', 'add shipment to bag', 'remove shipment from bag',
            'view reports', 'create reports', 'edit reports', 'delete reports',
            'view drs', 'create drs', 'edit drs', 'delete drs',
            'manage drs', 'dispatch drs', 'close drs',
            'cross_branch_access', 'view audit_logs'
        ]);

        $hubManager = Role::firstOrCreate(['name' => 'Hub Manager', 'guard_name' => 'web']);
        $hubManager->givePermissionTo([
            'view shipments', 'edit shipments', 'scan shipments', 'view pod',
            'view tracking', 'create tracking', 'edit tracking',
            'view manifests', 'create manifests', 'edit manifests', 'delete manifests',
            'seal manifests', 'dispatch manifests', 'receive manifests', 'cancel manifests', 'add shipment to manifest', 'remove shipment from manifest',
            'view bags', 'create bags', 'edit bags', 'delete bags',
            'seal bags', 'dispatch bags', 'receive bags', 'cancel bags', 'add shipment to bag', 'remove shipment from bag',
            'view reports', 'view drs'
        ]);

        $branchManager = Role::firstOrCreate(['name' => 'Branch Manager', 'guard_name' => 'web']);
        $branchManager->givePermissionTo([
            'view customers', 'create customers', 'edit customers',
            'view shipments', 'create shipments', 'edit shipments', 'scan shipments', 'ndr shipments', 'rto shipments', 'cancel shipments', 'view pod',
            'assign driver', 'assign manifest', 'assign bag', 'create pod',
            'view tracking', 'create tracking', 'edit tracking',
            'view manifests', 'view bags',
            'seal bags', 'dispatch bags', 'receive bags', 'add shipment to bag', 'remove shipment from bag',
            'view reports', 'view drs', 'create drs', 'edit drs', 'manage drs', 'dispatch drs', 'close drs'
        ]);

        $deliveryStaff = Role::firstOrCreate(['name' => 'Delivery Staff', 'guard_name' => 'web']);
        $deliveryStaff->givePermissionTo([
            'scan shipments',
            'deliver shipments',
            'view pod'
        ]);

        $customerSupport = Role::firstOrCreate(['name' => 'Customer Support', 'guard_name' => 'web']);
        $customerSupport->givePermissionTo([
            'view customers', 'view shipments', 'view tracking', 'view reports', 'view pod'
        ]);

        $financeTeam = Role::firstOrCreate(['name' => 'Finance Team', 'guard_name' => 'web']);
        $financeTeam->givePermissionTo([
            'view invoices', 'create invoices', 'edit invoices', 'view reports', 'view customers', 'view shipments'
        ]);

        $auditor = Role::firstOrCreate(['name' => 'Auditor', 'guard_name' => 'web']);
        $auditor->givePermissionTo([
            'view users', 'view branches', 'view hubs', 'view customers', 'view shipments', 
            'view tracking', 'view manifests', 'view bags', 'view invoices', 'view reports', 
            'view settings', 'view drs', 'view audit_logs'
        ]);

        $franchiseOwner = Role::firstOrCreate(['name' => 'Franchise Owner', 'guard_name' => 'web']);
        // Franchise Owner remains permission-less until FranchiseScope is implemented
    }
}
