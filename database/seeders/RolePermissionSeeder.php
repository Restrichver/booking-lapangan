<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'view_court_types', 'create_court_types', 'edit_court_types', 'delete_court_types',
            'view_courts', 'create_courts', 'edit_courts', 'delete_courts',
            'view_time_slots', 'create_time_slots', 'edit_time_slots', 'delete_time_slots',
            'view_members', 'create_members', 'edit_members', 'delete_members', 'upgrade_membership',
            'view_bookings', 'create_bookings', 'edit_bookings', 'delete_bookings',
            'confirm_bookings', 'cancel_bookings', 'complete_bookings',
            'view_payments', 'process_payments', 'refund_payments',
            'view_reports', 'export_reports', 'manage_settings', 'manage_users', 'manage_roles',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $permissionsByRole = [
            'admin' => $permissions,
            'manager' => [
                'view_court_types', 'view_courts', 'edit_courts', 'view_time_slots',
                'view_members', 'edit_members', 'upgrade_membership', 'view_bookings',
                'create_bookings', 'edit_bookings', 'confirm_bookings', 'cancel_bookings',
                'complete_bookings', 'view_payments', 'process_payments', 'view_reports', 'export_reports',
            ],
            'staff_operasional' => [
                'view_courts', 'view_time_slots', 'view_members', 'view_bookings',
                'confirm_bookings', 'complete_bookings',
            ],
            'kasir' => ['view_members', 'view_bookings', 'view_payments', 'process_payments'],
            'member' => [],
        ];

        foreach ($permissionsByRole as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
