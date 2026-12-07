<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class ManagerRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roleNameColumn = Schema::hasColumn('roles', 'name') ? 'name' : 'nama_role';

        $roleAttributes = [$roleNameColumn => 'Manager'];
        if (Schema::hasColumn('roles', 'description')) {
            $roleAttributes['description'] = 'Manager proyek';
        }

        Role::query()->updateOrCreate([$roleNameColumn => 'Manager'], $roleAttributes);
    }
}
