<?php

namespace App\Policies;

use App\Models\LaporanPengawasan;
use App\Models\Proyek;
use App\Models\User;
use App\Support\ProjectAccess;

class LaporanPengawasanPolicy
{
    public function before(User $user): ?bool
    {
        return ProjectAccess::roleKey($user) === 'admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array(ProjectAccess::roleKey($user), ['direktur', 'staff_administrasi', 'staff_teknis', 'manager', 'pengawas_lapangan'], true);
    }

    public function view(User $user, LaporanPengawasan $laporanPengawasan): bool
    {
        return in_array(ProjectAccess::roleKey($user), ['direktur', 'staff_administrasi', 'staff_teknis', 'manager', 'pengawas_lapangan'], true)
            && $this->hasProjectAccess($user, $laporanPengawasan->proyek);
    }

    public function create(User $user, Proyek $proyek): bool
    {
        return in_array(ProjectAccess::roleKey($user), ['staff_administrasi', 'staff_teknis', 'manager', 'pengawas_lapangan'], true)
            && $this->hasProjectAccess($user, $proyek);
    }

    public function update(User $user, LaporanPengawasan $laporanPengawasan): bool
    {
        return in_array(ProjectAccess::roleKey($user), ['staff_administrasi', 'staff_teknis', 'manager', 'pengawas_lapangan'], true)
            && $this->hasProjectAccess($user, $laporanPengawasan->proyek);
    }

    public function delete(User $user, LaporanPengawasan $laporanPengawasan): bool
    {
        return in_array(ProjectAccess::roleKey($user), ['staff_administrasi', 'staff_teknis', 'manager', 'pengawas_lapangan'], true)
            && $this->hasProjectAccess($user, $laporanPengawasan->proyek);
    }

    private function hasProjectAccess(User $user, ?Proyek $proyek): bool
    {
        return $proyek !== null && ProjectAccess::hasProjectAccess($user, $proyek->getKey());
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
