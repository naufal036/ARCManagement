<?php

namespace App\Policies;

use App\Models\ProgressProyek;
use App\Models\ProjectAssignment;
use App\Models\User;

class ProgressProyekPolicy
{
    public function before(User $user): ?bool
    {
        return $user->role?->name === 'Admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->canAccessProject($user, $progressProyek);
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function update(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->canManage($user, $progressProyek);
    }

    public function delete(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->canManage($user, $progressProyek);
    }

    public function submit(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->canManage($user, $progressProyek);
    }

    public function review(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->canAccessProject($user, $progressProyek)
            && in_array($user->role?->name, ['Admin', 'Direktur', 'Staff Administrasi'], true);
    }

    public function uploadDocumentation(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->create($user) && $this->canAccessProject($user, $progressProyek);
    }

    public function viewDocumentation(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->canAccessProject($user, $progressProyek);
    }

    private function canAccessProject(User $user, ProgressProyek $progressProyek): bool
    {
        if (! in_array($user->role?->name, ['Admin', 'Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Manager', 'Pengawas Lapangan'], true)) {
            return false;
        }

        if (in_array($user->role?->name, ['Admin', 'Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Manager'], true)) {
            return true;
        }

        return ProjectAssignment::query()
            ->where('project_id', $progressProyek->proyek_id)
            ->where('user_id', $user->getKey())
            ->exists();
    }

    private function canManage(User $user, ProgressProyek $progressProyek): bool
    {
        if (! $this->canAccessProject($user, $progressProyek)) {
            return false;
        }

        return $progressProyek->user_id === $user->getKey()
            || in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Manager'], true);
    }
}
