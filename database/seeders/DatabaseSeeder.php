<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Admin', 'description' => 'Administrator Sistem'],
            ['name' => 'Manajer', 'description' => 'Manajer Proyek'],
            ['name' => 'Karyawan', 'description' => 'Staf Proyek'],
            ['name' => 'Direktur', 'description' => 'Direktur perusahaan'],
            ['name' => 'Staff Administrasi', 'description' => 'Staf administrasi'],
            ['name' => 'Pengawas Lapangan', 'description' => 'Pengawas lapangan'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['nama_role' => $role['name']],
            );
        }

        $adminRole = Role::query()->where('nama_role', 'Admin')->firstOrFail();

        $userAttributes = [
            'name' => 'Administrator',
            'password' => Hash::make('admin123'),
            'role_id' => $adminRole->getKey(),
            'email_verified_at' => now(),
        ];
        if (User::databaseHasColumn('phone')) {
            $userAttributes['phone'] = '081234567890';
        }
        if (User::databaseHasColumn('status')) {
            $userAttributes['status'] = 'active';
        }

        User::query()->firstOrCreate(
            ['email' => 'admin@gmail.com'],
            $userAttributes,
        );

        $this->call(TestingAccountsSeeder::class);
    }
}
