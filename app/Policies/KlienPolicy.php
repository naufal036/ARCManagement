<?php

namespace App\Policies;

use App\Models\Klien;
use App\Models\User;

class KlienPolicy
{
    public function before(User $user): ?bool
    {
        return $user->role?->name === 'Admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, Klien $klien): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Manager'], true);
    }

    public function update(User $user, Klien $klien): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Manager'], true);
    }

    public function delete(User $user, Klien $klien): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis', 'Manager'], true);
    }
}
