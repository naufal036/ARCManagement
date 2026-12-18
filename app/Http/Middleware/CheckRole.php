<?php

namespace App\Http\Middleware;

use App\Support\ProjectAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Pastikan user sudah login
        if (! Auth::check()) {
            return redirect('login');
        }

        // Ambil nama role user yang sedang login
        $userRole = ProjectAccess::roleKey(Auth::user()) ?? '';

        // Cek apakah role user ada di dalam daftar role yang diizinkan ($roles)
        $allowedRoles = array_map(static fn (string $role): ?string => ProjectAccess::normalizeRole($role), $roles);

        if (in_array($userRole, array_filter($allowedRoles), true)) {
            return $next($request);
        }

        // Jika tidak sesuai, tolak akses dan arahkan ke dashboard
        abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
    }
}
