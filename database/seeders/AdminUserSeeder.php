<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $configuredAdminEmail = env('ADMIN_EMAIL');
        $adminEmail = filled($configuredAdminEmail)
            ? $configuredAdminEmail
            : (app()->environment('production') ? null : 'admin@courtbooking.com');
        $configuredAdminPassword = env('ADMIN_DEFAULT_PASSWORD');
        $adminPassword = filled($configuredAdminPassword) ? $configuredAdminPassword : null;

        if (app()->environment('production') && (! $adminEmail || ! $adminPassword)) {
            $this->command?->warn('Admin demo seeding dilewati. Isi ADMIN_EMAIL dan ADMIN_DEFAULT_PASSWORD untuk membuat admin awal.');
            return;
        }

        $adminPassword ??= 'password123'; // Local/testing default only; set a unique secret before production.

        foreach (['admin', 'manager', 'staff_operasional', 'kasir'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $users = app()->environment('production')
            ? [
                ['name' => filled(env('ADMIN_NAME')) ? env('ADMIN_NAME') : 'Super Admin', 'email' => $adminEmail, 'role' => 'admin'],
            ]
            : [
                ['name' => 'Super Admin', 'email' => $adminEmail, 'role' => 'admin'],
                ['name' => 'Manager Venue', 'email' => 'manager@courtbooking.com', 'role' => 'manager'],
                ['name' => 'Staff Operasional', 'email' => 'staff@courtbooking.com', 'role' => 'staff_operasional'],
                ['name' => 'Kasir', 'email' => 'kasir@courtbooking.com', 'role' => 'kasir'],
            ];

        foreach ($users as $attributes) {
            $user = User::firstOrCreate(
                ['email' => $attributes['email']],
                [
                    'name' => $attributes['name'],
                    'password' => Hash::make($adminPassword),
                    'email_verified_at' => now(),
                ],
            );

            $user->assignRole($attributes['role']);
        }
    }
}
