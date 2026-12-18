<?php

namespace App\Policies;

use App\Models\ProjectAssignment;
use App\Models\User;

class ProjectAssignmentPolicy
{
    public function before(User $user): ?bool
    {
        return $user->role?->name === 'Admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, ProjectAssignment $assignment): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager'], true);
    }

    public function update(User $user, ProjectAssignment $assignment): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, ProjectAssignment $assignment): bool
    {
        return $this->create($user);
    }
}
