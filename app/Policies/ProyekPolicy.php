<?php

namespace App\Policies;

use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\User;

class ProyekPolicy
{
    public function before(User $user): ?bool
    {
        return $user->role?->name === 'Admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis'], true)
            || ProjectAssignment::query()->where('project_id', $proyek->getKey())->where('user_id', $user->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis'], true);
    }

    public function update(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis'], true);
    }

    public function delete(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis'], true);
    }
}
