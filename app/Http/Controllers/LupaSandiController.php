<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\ResetSandi;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Lupa kata sandi (pengganti fitur lama Proyek 1).
 *
 * Proyek 1 dulu langsung menampilkan form ganti sandi setelah email diketik,
 * jadi siapa pun bisa mengganti sandi akun orang lain. Sekarang memakai link
 * berisi token rahasia yang dikirim ke email pemilik akun (berlaku 60 menit, sekali pakai).
 */
class LupaSandiController extends Controller
{
    public function formEmail(): View
    {
        return view('auth.lupa-sandi');
    }

    public function kirimLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email belum benar.',
        ]);

        // Mode laptop (email belum disetel, MAIL_MAILER=log): seperti Proyek 1, email dicek ke tabel user
        // lalu langsung ke form sandi baru. Tetap memakai token di tabel password_reset_tokens (60 menit, sekali pakai).
        if (app()->isLocal() && config('mail.default') === 'log') {
            $user = User::where('email', $data['email'])->first();
            if (! $user) {
                return back()->withInput()->withErrors(['email' => 'Email tidak ditemukan.']);
            }

            $token = Password::broker()->createToken($user);

            return redirect()->route('password.reset', ['token' => $token, 'email' => $user->email])->with('mode_lokal', true);
        }

        // Mode online: link dikirim ke email (maksimal 1 permintaan per menit per email)
        $hasil = Password::sendResetLink($data, function (User $user, string $token) {
            $user->notify(new ResetSandi(route('password.reset', ['token' => $token, 'email' => $user->email])));
        });

        if ($hasil === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors(['email' => 'Tunggu 1 menit sebelum meminta link lagi.']);
        }

        // Mode online: pesan sama untuk email terdaftar / tidak, supaya orang lain tidak bisa menebak email yang terdaftar
        return back()->with('status', 'Kalau email tersebut terdaftar, link untuk membuat kata sandi baru sudah dikirim. Cek kotak masuk / spam.');
    }

    public function formSandiBaru(Request $request, string $token): View
    {
        return view('auth.reset-sandi', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function simpanSandiBaru(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $hasil = Password::reset($data, function (User $user, string $sandi) {
            $user->forceFill([
                'password' => Hash::make($sandi),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($hasil !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Link sudah kedaluwarsa atau tidak valid. Silakan minta link baru.']);
        }

        return redirect()->route('beranda')
            ->with('buka_auth', 'login')
            ->with('auth_notice', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }
}
