<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Eski denemelerden kalan roller silinir
        Role::whereIn('name', ['admin', 'evaluator', 'user'])->delete();

        foreach (['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim'] as $rol) {
            Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);
        }
    }
}