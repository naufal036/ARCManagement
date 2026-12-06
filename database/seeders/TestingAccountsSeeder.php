<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TestingAccountsSeeder extends Seeder
{
    /**
     * Create development-only accounts when explicitly enabled.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || ! (bool) env('ARC_SEED_TEST_ACCOUNTS', false)) {
            return;
        }

        $accounts = [
            ['email' => 'admin.testing@arcmanagement.local', 'name' => 'Admin Testing', 'role' => 'Admin', 'password' => env('ARC_TEST_ADMIN_PASSWORD')],
            ['email' => 'direktur.testing@arcmanagement.local', 'name' => 'Direktur Testing', 'role' => 'Direktur', 'password' => env('ARC_TEST_DIREKTUR_PASSWORD')],
            ['email' => 'pengawas.testing@arcmanagement.local', 'name' => 'Pengawas Testing', 'role' => 'Pengawas Lapangan', 'password' => env('ARC_TEST_PENGAWAS_PASSWORD')],
            ['email' => 'staff.testing@arcmanagement.local', 'name' => 'Staff Testing', 'role' => 'Staf Teknis', 'password' => env('ARC_TEST_STAFF_PASSWORD')],
        ];

        $roleNameColumn = Schema::hasColumn('roles', 'nama_role') ? 'nama_role' : 'name';

        foreach ($accounts as $account) {
            if (! is_string($account['password']) || $account['password'] === '') {
                throw new \RuntimeException('Setiap ARC_TEST_*_PASSWORD wajib diisi saat ARC_SEED_TEST_ACCOUNTS aktif.');
            }

            $role = Role::query()->where($roleNameColumn, $account['role'])->firstOrFail();

            $userAttributes = [
                'name' => $account['name'],
                'role_id' => $role->getKey(),
                'password' => $account['password'],
                'email_verified_at' => now(),
            ];
            if (User::databaseHasColumn('status')) {
                $userAttributes['status'] = 'active';
            }

            User::query()->firstOrCreate(
                ['email' => $account['email']],
                $userAttributes,
            );
        }
    }
}
