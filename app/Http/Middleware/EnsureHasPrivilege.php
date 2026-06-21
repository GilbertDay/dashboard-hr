<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan user yang login punya privilege untuk mengakses route.
 *
 * Penggunaan di route:
 *   ->middleware('privilege:knowledge-base')
 *   ->middleware('privilege:posisi')
 */
class EnsureHasPrivilege
{
    public function handle(Request $request, Closure $next, string $privilegeKey): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Akses ditolak.');
        }

        $hasAccess = DB::table('role_privileges')
            ->join('privileges', 'privileges.id', '=', 'role_privileges.privilege_id')
            ->where('role_privileges.role', $user->role)
            ->where('privileges.key', $privilegeKey)
            ->exists();

        if (! $hasAccess) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
