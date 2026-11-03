<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Rol ve izin seeder'ını çalıştır
        $this->call(RoleAndPermissionSeeder::class);

        // Varsayılan Admin Kullanıcısı Oluştur
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@utso.ai'],
            [
                'name' => 'UTSO Admin',
                'password' => Hash::make('password123'), // Canlıya alırken değiştirilecek
                'email_verified_at' => now(),
            ]
        );

        $adminUser->assignRole('super-admin');
    }
}