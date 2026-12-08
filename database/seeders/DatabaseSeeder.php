<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Admin', 'description' => 'Administrator Sistem'],
            ['name' => 'Direktur', 'description' => 'Direktur Perusahaan'],
            ['name' => 'Manager', 'description' => 'Manager proyek'],
            ['name' => 'Pengawas Lapangan', 'description' => 'Pengawas Lapangan'],
            ['name' => 'Staf Teknis', 'description' => 'Staf Teknis Proyek'],
        ];

        $roleNameColumn = Schema::hasColumn('roles', 'name') ? 'name' : 'nama_role';

        foreach ($roles as $role) {
            $attributes = [$roleNameColumn => $role['name'], 'description' => $role['description']];

            Role::query()->updateOrCreate(
                [$roleNameColumn => $role['name']],
                $attributes,
            );
        }

        $adminRole = Role::query()->where($roleNameColumn, 'Admin')->firstOrFail();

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
