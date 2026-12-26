<?php
// database/seeders/RolePermissionSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions (idempotent)
        $permissions = [
            'access admin dashboard',
            'access treasurer dashboard',
            'access member dashboard',
            'access collector dashboard',
            'view members',
            'create members',
            'edit members',
            'view savings',
            'record deposits',
            'record withdrawals',
            'view loans',
            'apply for loans',
            'verify loans',
            'approve loans',
            'disburse loans',
            'collect payments',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        // Create roles (idempotent)
        $adminRole = Role::firstOrCreate(
            ['name' => 'admin', 'guard_name' => 'web'],
            ['name' => 'admin', 'guard_name' => 'web']
        );
        $adminRole->givePermissionTo(Permission::all());

        $treasurerRole = Role::firstOrCreate(
            ['name' => 'treasurer', 'guard_name' => 'web'],
            ['name' => 'treasurer', 'guard_name' => 'web']
        );
        $treasurerRole->givePermissionTo([
            'access treasurer dashboard',
            'view members',
            'view savings',
            'record deposits',
            'record withdrawals',
            'view loans',
            'verify loans',
        ]);

        $memberRole = Role::firstOrCreate(
            ['name' => 'member', 'guard_name' => 'web'],
            ['name' => 'member', 'guard_name' => 'web']
        );
        $memberRole->givePermissionTo([
            'access member dashboard',
            'view savings',
            'apply for loans',
            'view loans',
        ]);

        $collectorRole = Role::firstOrCreate(
            ['name' => 'collector', 'guard_name' => 'web'],
            ['name' => 'collector', 'guard_name' => 'web']
        );
        $collectorRole->givePermissionTo([
            'access collector dashboard',
            'view members',
            'view savings',
            'record deposits',
            'record withdrawals',
            'view loans',
            'collect payments',
        ]);

        // The owner of a SACCO: reads its daily report
        Role::firstOrCreate(['name' => 'boss', 'guard_name' => 'web']);

        // Create Super Admin role
        $superAdminRole = Role::firstOrCreate(
            ['name' => 'super_admin', 'guard_name' => 'web'],
            ['name' => 'super_admin', 'guard_name' => 'web']
        );
        $superAdminRole->givePermissionTo(Permission::all());

        // The users below are demo accounts with public passwords: never in production.
        if (app()->isProduction()) {
            $this->command->info('Roles and permissions created. Demo users skipped in production.');

            return;
        }

        // Create users (idempotent)
        $admin = User::firstOrCreate(
            ['email' => 'admin@sacco.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password'),
                'phone_number' => '+256700000001',
                'address' => 'Kampala',
                'national_id' => 'ADMIN001',
                'membership_number' => 'ADMIN-2024-001',
                'membership_date' => now(),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $admin->assignRole('admin');

        $treasurer = User::firstOrCreate(
            ['email' => 'treasurer@sacco.com'],
            [
                'name' => 'John Treasurer',
                'password' => Hash::make('password'),
                'phone_number' => '+256700000002',
                'address' => 'Kampala',
                'national_id' => 'TREAS001',
                'membership_number' => 'TREAS-2024-001',
                'membership_date' => now(),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $treasurer->assignRole('treasurer');

        $member = User::firstOrCreate(
            ['email' => 'alice@ssacco.com'],
            [
                'name' => 'Alice Member',
                'password' => Hash::make('password'),
                'phone_number' => '+256700000003',
                'address' => 'Kampala',
                'national_id' => 'MEM001',
                'membership_number' => 'MEM-2024-001',
                'membership_date' => now(),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $member->assignRole('member');

        $collector = User::firstOrCreate(
            ['email' => 'collector@sacco.com'],
            [
                'name' => 'Jane Collector',
                'password' => Hash::make('password'),
                'phone_number' => '+256700000004',
                'address' => 'Kampala',
                'national_id' => 'COLL001',
                'membership_number' => 'COLL-2024-001',
                'membership_date' => now(),
                'status' => 'active',
                'email_verified_at' => now(),
                'collection_zone' => 'Zone A',
            ]
        );
        $collector->assignRole('collector');

        // Create Super Admin user (guest@adi-digital.com)
        $superAdmin = User::firstOrCreate(
            ['email' => 'guest@adi-digital.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('superadmin123'),
                'phone_number' => '+243000000000',
                'address' => 'ADI Digital',
                'national_id' => 'SUPERADMIN001',
                'membership_number' => 'SUPERADMIN-2024-001',
                'membership_date' => now(),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->assignRole('super_admin');

        $this->command->info('Roles and users created/updated successfully!');
        $this->command->info('Super Admin: guest@adi-digital.com / superadmin123');
    }
}