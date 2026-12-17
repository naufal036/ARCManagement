<?php

namespace App\Http\Middleware;

use App\Support\ProjectAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureNavigationAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $role = $request->user() ? ProjectAccess::roleKey($request->user()) : null;
        $routeName = $request->route()?->getName();
        $knownRoles = array_filter(array_map(ProjectAccess::normalizeRole(...), config('navigation.role_groups.known', [])));
        foreach (config('navigation.route_access', []) as $pattern => $accessGroup) {
            if (Str::is($pattern, (string) $routeName)) {
                abort_unless(in_array($role, $knownRoles, true), 403, 'Peran akun tidak memiliki akses ke aplikasi.');
                $allowedRoles = array_filter(array_map(ProjectAccess::normalizeRole(...), config('navigation.role_groups.'.$accessGroup, [])));
                abort_unless(in_array($role, $allowedRoles, true), 403);
            }
        }

        if (in_array($routeName, ['project-selection.index', 'project-selection.open'], true)) {
            abort_unless(in_array($role, $knownRoles, true), 403, 'Peran akun tidak memiliki akses ke aplikasi.');
            $target = (string) $request->route('target');
            $accessGroup = config('navigation.project_selection_targets.'.$target);
            abort_unless($accessGroup !== null, 404);
            $allowedRoles = array_filter(array_map(ProjectAccess::normalizeRole(...), config('navigation.role_groups.'.$accessGroup, [])));
            abort_unless(in_array($role, $allowedRoles, true), 403);
        }

        return $next($request);
    }
}
