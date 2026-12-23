<?php

namespace App\Http\Controllers;

use App\Models\PenyediaJasa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Tidak ada halaman login terpisah: login tampil sebagai jendela (modal) di atas halaman.
     * Jadi /login cukup mengarahkan ke beranda sambil membuka modal + pesan alasannya.
     */
    public function showLogin(Request $request): RedirectResponse
    {
        $tujuan = parse_url((string) $request->session()->get('url.intended'), PHP_URL_PATH) ?? '';

        $alasan = match (true) {
            str_starts_with($tujuan, '/cek-luka') => 'untuk menggunakan fitur Cek Luka.',
            str_starts_with($tujuan, '/lacak-gps') => 'untuk melacak posisi dokter atau pet sitter secara langsung.',
            str_starts_with($tujuan, '/riwayat') => 'untuk melihat riwayat pesanan dan rekam medis anabul.',
            str_starts_with($tujuan, '/pesan') => 'untuk memesan kunjungan dokter hewan atau pet sitter.',
            str_starts_with($tujuan, '/chat') => 'untuk chat langsung dengan dokter atau pet sitter.',
            default => 'untuk melanjutkan.',
        };

        return redirect()->route('beranda')
            ->with('buka_auth', 'login')
            ->with('auth_notice', 'Masuk atau daftar akun GoPet terlebih dahulu '.$alasan);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email belum benar.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $this->sandiCocok($user, $data['password'])) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->withInput($request->only('email', 'auth_tab'));
        }

        Auth::login($user, $request->boolean('ingat'));
        $request->session()->regenerate();

        // Halaman yang tadinya mau dibuka hanya dipakai kalau memang boleh untuk peran akun ini
        $tujuan = $request->session()->pull('url.intended');
        $user = Auth::user();
        $bolehTujuan = $tujuan && match (true) {
            $user->isAdmin() => str_contains($tujuan, '/admin'),
            $user->isMitra() => str_contains($tujuan, '/mitra') || str_contains($tujuan, '/api-chat'),
            default => ! str_contains($tujuan, '/admin') && ! str_contains($tujuan, '/mitra'),
        };

        return redirect($bolehTujuan ? $tujuan : $user->halamanAwal());
    }

    /**
     * Cek kata sandi.
     * Akun Proyek 1 menyimpan sandi sebagai teks biasa. Begitu login berhasil,
     * sandinya langsung diganti dengan versi hash (bcrypt), jadi berikutnya sudah aman.
     */
    private function sandiCocok(User $user, string $sandi): bool
    {
        $tersimpan = (string) $user->getAuthPassword();
        $sudahHash = password_get_info($tersimpan)['algo'] !== null;

        if ($sudahHash) {
            if (! Hash::check($sandi, $tersimpan)) {
                return false;
            }
            if (Hash::needsRehash($tersimpan)) {
                $user->forceFill(['password' => Hash::make($sandi)])->save();
            }

            return true;
        }

        if (! hash_equals($tersimpan, $sandi)) {
            return false;
        }

        $user->forceFill(['password' => Hash::make($sandi)])->save();

        return true;
    }

    public function daftar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:user,email'],
            'password' => ['required', 'string', 'min:6'],
            // Admin tidak bisa daftar sendiri, hanya dibuat lewat seeder/database
            'role' => ['required', 'in:pemilik,dokter,sitter'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar, silakan masuk.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'peran' => $data['role'],
            ]);

            // Mitra baru otomatis punya profil yang menunggu verifikasi admin
            if ($user->isMitra()) {
                PenyediaJasa::create([
                    'id_user' => $user->id,
                    'nama' => $user->name,
                    'jenis' => $user->peran,
                    'no_hp' => '-',
                    'spesialis' => $user->peran === 'sitter' ? 'Pet Sitter' : 'Dokter Hewan',
                    'pengalaman' => 0,
                    'tarif' => 0,
                    'status' => PenyediaJasa::STATUS_MENUNGGU,
                    'status_ketersediaan' => 'Tidak Tersedia',
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($user->halamanAwal())->with('status', 'Akun berhasil dibuat. Selamat datang di GoPet, '.$user->namaDepan().'!');
    }

    /** Tombol "Ganti Peran Cepat" (hanya aktif saat GOPET_DEMO=true). */
    public function gantiPeranDemo(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('local') && config('gopet.demo'), 404);

        $peran = $request->validate(['role' => ['required', 'in:pemilik,dokter,sitter,admin']])['role'];
        $user = User::where('email', config("gopet.akun_demo.$peran"))->first();

        if (! $user) {
            return back()->with('status', 'Akun demo untuk peran ini belum ada di database. Cek email akun di config/gopet.php.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($user->halamanAwal());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }
}
