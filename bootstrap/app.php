<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Middleware cek peran: ->middleware('role:admin')
        $middleware->alias([
            'role' => \App\Http\Middleware\CekPeran::class,
        ]);

        // Midtrans mengirim notifikasi dari server-nya sendiri, jadi tidak membawa token CSRF
        $middleware->validateCsrfTokens(except: ['midtrans/notifikasi']);

        // User yang sudah login lalu membuka /login diarahkan ke beranda
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 419 (token CSRF kedaluwarsa): biasanya form dari tab lama / halaman yang dibuka sebelum login-keluar.
        // Permintaannya TETAP ditolak, tapi user dikembalikan ke halaman yang tepat dengan pesan yang jelas.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            // Keluar dari tab lama: sesi memang sudah berakhir, cukup bawa ke beranda
            if ($request->is('logout')) {
                return redirect()->route('beranda');
            }

            $pesan = 'Halaman sudah kedaluwarsa (sesi berganti di tab lain atau terlalu lama dibuka). Silakan coba lagi.';

            // Form masuk/daftar: buka lagi jendela yang sama di beranda, email tetap terisi
            if ($request->is('login', 'daftar')) {
                return redirect()->route('beranda')
                    ->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->with('buka_auth', $request->is('daftar') ? 'daftar' : 'login')
                    ->with('auth_notice', $pesan);
            }

            return redirect()->back(fallback: route('beranda'))
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('status', $pesan);
        });
    })->create();
