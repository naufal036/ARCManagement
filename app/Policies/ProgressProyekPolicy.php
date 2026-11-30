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
        return true;
    }

    public function view(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->canAccessProject($user, $progressProyek);
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis', 'Pengawas Lapangan'], true);
    }

    public function update(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->create($user) && $this->canAccessProject($user, $progressProyek);
    }

    public function delete(User $user, ProgressProyek $progressProyek): bool
    {
        return $this->create($user) && $this->canAccessProject($user, $progressProyek);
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
        if ($user->role?->name === 'Direktur') {
            return true;
        }

        return ProjectAssignment::query()
            ->where('project_id', $progressProyek->proyek_id)
            ->where('user_id', $user->getKey())
            ->exists();
    }
}
