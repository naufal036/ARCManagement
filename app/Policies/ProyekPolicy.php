<?php

namespace App\Policies;

use App\Models\Proyek;
use App\Models\User;
use App\Support\ProjectAccess;

class ProyekPolicy
{
    public function before(User $user): ?bool
    {
        return ProjectAccess::roleKey($user) === 'admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, Proyek $proyek): bool
    {
        return ProjectAccess::hasProjectAccess($user, $proyek->getKey());
    }

    public function manageRab(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Admin', 'Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager'], true)
            && $this->view($user, $proyek);
    }

    public function submitRab(User $user, Proyek $proyek): bool
    {
        return $this->manageRab($user, $proyek);
    }

    public function validateRab(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Admin', 'Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis'], true)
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
