<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware peran (Bab 2): satu akun boleh punya banyak peran.
 * Pemakaian: ->middleware('role:admin') atau 'role:guru,wali_kelas'.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Belum login.', [], 401);
        }

        if (empty(array_intersect($roles, $user->roleNames()))) {
            return ApiResponse::error(
                'Peran Anda tidak berhak mengakses bagian ini.',
                ['role' => ['Dibutuhkan salah satu peran: '.implode(', ', $roles).'.']],
                403,
            );
        }

        return $next($request);
    }
}
