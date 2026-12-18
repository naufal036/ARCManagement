<?php

namespace App\Policies;

use App\Models\Contract;
use App\Models\ProjectAssignment;
use App\Models\User;

class ContractPolicy
{
    public function before(User $user): ?bool
    {
        return $user->role?->name === 'Admin' ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager', 'Pengawas Lapangan'], true);
    }

    public function view(User $user, Contract $contract): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager'], true)
            || ProjectAssignment::query()->where('project_id', $contract->project_id)->where('user_id', $user->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager'], true);
    }

    public function update(User $user, Contract $contract): bool
    {
        return in_array($user->role?->name, ['Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager'], true);
    }

    public function delete(User $user, Contract $contract): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis', 'Manager'], true);
    }
}
