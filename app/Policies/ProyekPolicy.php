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
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Manager'], true)
            || ProjectAssignment::query()->where('project_id', $proyek->getKey())->where('user_id', $user->getKey())->exists();
    }

    public function manageRab(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Admin', 'Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Manager'], true)
            && $this->view($user, $proyek);
    }

    public function submitRab(User $user, Proyek $proyek): bool
    {
        return $this->manageRab($user, $proyek);
    }

    public function validateRab(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Admin', 'Direktur'], true)
            && $this->view($user, $proyek);
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Manager'], true);
    }

    public function update(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Manager'], true);
    }

    public function delete(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis', 'Manager'], true);
    }
}
