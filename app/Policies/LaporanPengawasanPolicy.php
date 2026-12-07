<?php

namespace App\Policies;

use App\Models\LaporanPengawasan;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\User;

class LaporanPengawasanPolicy
{
    public function before(User $user): ?bool
    {
        return $user->role?->name === 'Admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, LaporanPengawasan $laporanPengawasan): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Pengawas Lapangan'], true)
            && ($user->role?->name === 'Direktur' || $this->hasProjectAccess($user, $laporanPengawasan->proyek));
    }

    public function create(User $user, Proyek $proyek): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis', 'Pengawas Lapangan'], true)
            && $this->hasProjectAccess($user, $proyek);
    }

    public function update(User $user, LaporanPengawasan $laporanPengawasan): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis', 'Pengawas Lapangan'], true)
            && $this->hasProjectAccess($user, $laporanPengawasan->proyek);
    }

    public function delete(User $user, LaporanPengawasan $laporanPengawasan): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis', 'Pengawas Lapangan'], true)
            && $this->hasProjectAccess($user, $laporanPengawasan->proyek);
    }

    private function hasProjectAccess(User $user, ?Proyek $proyek): bool
    {
        return $proyek !== null
            && ProjectAssignment::query()->where('project_id', $proyek->id)->where('user_id', $user->id)->exists();
    }

    public function restore(User $user, LaporanPengawasan $laporanPengawasan): bool
    {
        return false;
    }

    public function forceDelete(User $user, LaporanPengawasan $laporanPengawasan): bool
    {
        return false;
    }
}
