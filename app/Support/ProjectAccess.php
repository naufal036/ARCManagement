<?php

namespace App\Support;

use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class ProjectAccess
{
    /** @var array<string, string> */
    private const ROLE_ALIASES = [
        'admin' => 'admin', 'administrator' => 'admin', 'direktur' => 'direktur', 'manager' => 'manager',
        'staff administrasi' => 'staff_administrasi', 'staff teknis' => 'staff_teknis', 'staf teknis' => 'staff_teknis',
        'staff teknik' => 'staff_teknis', 'staf teknik' => 'staff_teknis', 'pengawas lapangan' => 'pengawas_lapangan',
    ];

    public static function roleKey(User $user): ?string
    {
        $role = trim((string) ($user->role?->name ?: $user->role?->nama_role));

        return self::normalizeRole($role);
    }

    public static function normalizeRole(string $role): ?string
    {
        return self::ROLE_ALIASES[mb_strtolower(trim($role))] ?? null;
    }

    public static function hasOperationalAccess(User $user): bool
    {
        return in_array(self::roleKey($user), ['admin', 'direktur', 'manager', 'staff_administrasi', 'staff_teknis'], true);
    }

    public static function hasProjectAccess(User $user, int $projectId): bool
    {
        if (self::hasOperationalAccess($user)) {
            return true;
        }

        return ProjectAssignment::query()->where('project_id', $projectId)->where('user_id', $user->getKey())->where('status', 'active')->exists();
    }

    public static function scopeProjects(Builder $query, User $user): Builder
    {
        if (self::hasOperationalAccess($user)) {
            return $query;
        }

        return $query->whereIn('id', ProjectAssignment::query()->where('user_id', $user->getKey())->where('status', 'active')->select('project_id'));
    }
}
