<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage products',
            'manage categories',
            'manage customers',
            'manage suppliers',
            'manage sales',
            'manage purchases',
            'manage returns',
            'manage stock',
            'view reports',
            'manage users',
            'manage roles',
            'manage settings',
            'manage backups',
            'pos access',
            'view dashboard',
            'view customers',
            'view products',
            'view sales',
            'view purchases',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions($permissions);

        $manager = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        $manager->syncPermissions([
            'manage products',
            'manage categories',
            'manage customers',
            'manage suppliers',
            'manage sales',
            'manage purchases',
            'manage returns',
            'manage stock',
            'view reports',
            'view dashboard',
            'pos access',
        ]);

        $salesman = Role::firstOrCreate(['name' => 'salesman', 'guard_name' => 'web']);
        $salesman->syncPermissions([
            'pos access',
            'manage sales',
            'view customers',
            'manage customers',
            'view dashboard',
        ]);
    }
}
