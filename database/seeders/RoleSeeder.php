<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'view_dashboard',
            'manage_users',
            'index_users',
            'store_users',
            'update_users',
            'destroy_users',
            'manage_inventory',
            'index_inventory',
            'store_inventory',
            'update_inventory',
            'destroy_inventory',
            'view_inventory',
            'update_stock',
            'receive_stock',
            'track_expiry',
            'manage_expiry',
            'index_medications',
            'store_medications',
            'update_medications',
            'destroy_medications',
            'view_medications',
            'edit_medications',
            'import_medications',
            'export_medications',
            'manage_sales',
            'index_sales',
            'store_sales',
            'update_sales',
            'destroy_sales',
            'view_sales',
            'access_retail_pos',
            'manage_customers',
            'index_customers',
            'store_customers',
            'update_customers',
            'destroy_customers',
            'view_billing',
            'manage_procurement',
            'index_procurement',
            'store_procurement',
            'update_procurement',
            'destroy_procurement',
            'create_po',
            'manage_purchase_orders',
            'wholesale_manager',
            'index_wholesale',
            'store_wholesale',
            'manage_wholesale',
            'manage_purchases',
            'manage_suppliers',
            'index_suppliers',
            'store_suppliers',
            'update_suppliers',
            'destroy_suppliers',
            'import_export',
            'manage_returns',
            'process_returns',
            'manage_khata',
            'index_khata',
            'store_khata',
            'update_khata',
            'manage_settings',
            'index_settings',
            'update_settings',
            'view_audit_logs',
            'index_audit_logs',
            'destroy_audit_logs',
            'view_reports',
            'view_analytics',
        ];

        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permission]);
        }

        $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin']);
        $pharmacistRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Pharmacist']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Doctor']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Receptionist']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Patient']);

        // Admin gets all permissions
        $adminRole->syncPermissions($permissions);

        // Pharmacist permissions - Minimal default (just POS)
        $pharmacistRole->syncPermissions([
            'access_retail_pos',
        ]);
    }
}
