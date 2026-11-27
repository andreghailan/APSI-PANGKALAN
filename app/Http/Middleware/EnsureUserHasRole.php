<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembagian hak akses. Dokumen (SRS 4.3, TAHAP 2) hanya mendefinisikan satu aktor: pemilik/pengelola.
 * Pelanggan bukan pengguna sistem sehingga tidak ada role, akun, maupun halaman untuk mereka.
 * Pemakaian: ->middleware('role:pemilik')
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
