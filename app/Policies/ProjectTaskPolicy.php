<?php

namespace App\Policies;

use App\Models\ProjectTask;
use App\Models\User;

class ProjectTaskPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($ability === 'complete') {
            return null;
        }

        return $user->role?->name === 'Admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, ProjectTask $task): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Manager', 'Pengawas Lapangan'], true)
            || $task->projectAssignment?->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager'], true);
    }

    public function update(User $user, ProjectTask $task): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, ProjectTask $task): bool
    {
        return $this->create($user);
    }

    public function complete(User $user, ProjectTask $task): bool
    {
        return $task->projectAssignment?->user_id === $user->getKey();
    }

    public function cancel(User $user, ProjectTask $task): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager', 'Pengawas Lapangan'], true);
    }
}
