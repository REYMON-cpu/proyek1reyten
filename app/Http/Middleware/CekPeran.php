<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman berdasarkan peran user.
 * Contoh pemakaian di route: ->middleware('role:admin') atau ->middleware('role:dokter,sitter')
 */
class CekPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->peran, $peran, true)) {
            return redirect($user->halamanAwal())
                ->with('status', 'Halaman tersebut tidak tersedia untuk peran akun Anda.');
        }

        return $next($request);
    }
}
