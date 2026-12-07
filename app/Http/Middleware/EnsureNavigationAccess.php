<?php

namespace App\Http\Middleware;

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
        $role = $request->user()?->role?->name;
        $routeName = $request->route()?->getName();
        $knownRoles = config('navigation.role_groups.known', []);
        foreach (config('navigation.route_access', []) as $pattern => $accessGroup) {
            if (Str::is($pattern, (string) $routeName)) {
                abort_unless(in_array($role, $knownRoles, true), 403, 'Peran akun tidak memiliki akses ke aplikasi.');
                abort_unless(in_array($role, config('navigation.role_groups.'.$accessGroup, []), true), 403);
            }
        }

        if (in_array($routeName, ['project-selection.index', 'project-selection.open'], true)) {
            abort_unless(in_array($role, $knownRoles, true), 403, 'Peran akun tidak memiliki akses ke aplikasi.');
            $target = (string) $request->route('target');
            $accessGroup = config('navigation.project_selection_targets.'.$target);
            abort_unless($accessGroup !== null, 404);
            abort_unless(in_array($role, config('navigation.role_groups.'.$accessGroup, []), true), 403);
        }

        return $next($request);
    }
}
