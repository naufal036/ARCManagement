<?php

namespace App\Policies;

use App\Models\KategoriDokumen;
use App\Models\User;

class KategoriDokumenPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return in_array($user->role?->name, ['Admin', 'Direktur'], true) ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->role?->name === 'Staff Administrasi';
    }

    public function create(User $user): bool
    {
        return $user->role?->name === 'Staff Administrasi';
    }

    public function update(User $user, KategoriDokumen $kategoriDokumen): bool
    {
        return $user->role?->name === 'Staff Administrasi';
    }

    public function delete(User $user, KategoriDokumen $kategoriDokumen): bool
    {
        return $user->role?->name === 'Staff Administrasi';
    }
}
