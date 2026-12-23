<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminLayananController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HewanController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\LacakController;
use App\Http\Controllers\LupaSandiController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PemesananController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\SkriningController;
use App\Http\Controllers\UlasanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik (pemilik hewan & tamu)
|--------------------------------------------------------------------------
*/
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/layanan', [BerandaController::class, 'layanan'])->name('layanan');
Route::get('/tentang', [BerandaController::class, 'tentang'])->name('tentang');
Route::post('/kontak', [KontakController::class, 'store'])->name('kontak.store');

/*
|--------------------------------------------------------------------------
| Login, daftar, keluar
|--------------------------------------------------------------------------
*/
// Notifikasi pembayaran dari Midtrans (tanpa login & tanpa CSRF; keasliannya dicek lewat signature_key)
Route::post('/midtrans/notifikasi', [PembayaranController::class, 'notifikasi'])->middleware('throttle:120,1')->name('midtrans.notifikasi');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.proses');
    Route::post('/daftar', [AuthController::class, 'daftar'])->name('daftar.proses');

    // Lupa kata sandi: link bertoken dikirim ke email
    Route::get('/lupa-sandi', [LupaSandiController::class, 'formEmail'])->name('password.request');
    Route::post('/lupa-sandi', [LupaSandiController::class, 'kirimLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-sandi/{token}', [LupaSandiController::class, 'formSandiBaru'])->name('password.reset');
    Route::post('/reset-sandi', [LupaSandiController::class, 'simpanSandiBaru'])->middleware('throttle:6,1')->name('password.update');
});

Route::post('/ganti-peran', [AuthController::class, 'gantiPeranDemo'])->name('demo.ganti-peran');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Khusus pemilik hewan
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:pemilik'])->group(function () {
    Route::post('/ulasan', [UlasanController::class, 'store'])->name('ulasan.store');

    // Pemesanan kunjungan (tahap 2)
    Route::get('/pesan', [PemesananController::class, 'create'])->name('pesan.create');
    Route::post('/pesan', [PemesananController::class, 'store'])->name('pesan.store');
    Route::get('/pesan/{pemesanan}/berhasil', [PemesananController::class, 'berhasil'])->name('pesan.berhasil');

    // Riwayat, invoice, pembatalan, ulasan per pesanan (tahap 2)
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat');
    Route::get('/riwayat/pesanan/{pemesanan}/invoice', [PemesananController::class, 'invoice'])->name('pesanan.invoice');
    Route::post('/riwayat/pesanan/{pemesanan}/batal', [PemesananController::class, 'batal'])->name('pesanan.batal');
    Route::get('/riwayat/pesanan/{pemesanan}/bayar', [PembayaranController::class, 'bayar'])->name('pesanan.bayar');
    Route::get('/riwayat/pesanan/{pemesanan}/bayar/cek', [PembayaranController::class, 'cek'])->middleware('throttle:20,1')->name('pesanan.bayar.cek');
    Route::post('/riwayat/pesanan/{pemesanan}/ulasan', [UlasanController::class, 'storeDariPesanan'])->name('pesanan.ulasan');

    // CRUD profil anabul (tahap 2)
    Route::post('/hewan', [HewanController::class, 'store'])->name('hewan.store');
    Route::put('/hewan/{hewan}', [HewanController::class, 'update'])->name('hewan.update');
    Route::delete('/hewan/{hewan}', [HewanController::class, 'destroy'])->name('hewan.destroy');

    // TAHAP BERIKUTNYA: halaman di bawah ini masih sementara
    Route::get('/cek-luka', [SkriningController::class, 'index'])->name('skrining');
    Route::post('/cek-luka', [SkriningController::class, 'simpan'])->middleware('throttle:20,1')->name('skrining.simpan');
    Route::delete('/cek-luka/{skrining}', [SkriningController::class, 'hapus'])->name('skrining.hapus');

    // Lacak GPS
    Route::get('/lacak-gps', [LacakController::class, 'index'])->name('gps');
    Route::get('/lacak-gps/{pemesanan}/posisi', [LacakController::class, 'posisi'])->name('gps.posisi');
    Route::post('/lacak-gps/{pemesanan}/rute', [LacakController::class, 'simpanRute'])->middleware('throttle:10,1')->name('gps.rute');

    // Link "Chat" biasa → buka jendela chat
    Route::get('/chat', [ChatController::class, 'buka'])->name('chat');
});

/*
|--------------------------------------------------------------------------
| Chat (pemilik & mitra) — dipakai widget chat lewat fetch JSON
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:pemilik,dokter,sitter'])->prefix('api-chat')->name('chat.')->group(function () {
    Route::get('/percakapan', [ChatController::class, 'percakapan'])->name('percakapan');
    Route::get('/{lawan}/pesan', [ChatController::class, 'pesan'])->whereNumber('lawan')->name('pesan');
    Route::post('/{lawan}/pesan', [ChatController::class, 'kirim'])->whereNumber('lawan')->middleware('throttle:30,1')->name('kirim');
});

// Foto profil mitra (publik: tampil di katalog & beranda)
Route::get('/foto-mitra/{mitra}', [MitraController::class, 'fotoPublik'])->name('foto-mitra');

Route::get('/cek-luka/{skrining}/detail', [SkriningController::class, 'detail'])->middleware(['auth', 'role:pemilik,dokter'])->name('skrining.detail');

// Foto Cek Luka: hanya pemiliknya & dokter yang dikirimi hasil skrining
Route::get('/cek-luka/{skrining}/foto', [SkriningController::class, 'foto'])->middleware(['auth', 'role:pemilik,dokter,sitter'])->name('skrining.foto');

/*
|--------------------------------------------------------------------------
| Khusus mitra (dokter hewan & pet sitter)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:dokter,sitter'])->prefix('mitra')->name('mitra.')->group(function () {
    Route::get('/', [MitraController::class, 'dashboard'])->name('dashboard');
    Route::get('/jadwal', [MitraController::class, 'jadwal'])->name('jadwal');
    Route::get('/skrining-pasien', [\App\Http\Controllers\SkriningPasienController::class, 'index'])->middleware('role:dokter')->name('skrining-pasien');
    Route::post('/skrining-pasien/{skrining}/review', [\App\Http\Controllers\SkriningPasienController::class, 'review'])->middleware('role:dokter')->name('skrining-pasien.review');
    Route::get('/rekam-medis', [MitraController::class, 'rekamMedis'])->name('rekam-medis');
    Route::get('/keuangan', [MitraController::class, 'keuangan'])->name('keuangan');
    Route::get('/tarif', [MitraController::class, 'tarif'])->name('tarif');
    Route::get('/profil', [MitraController::class, 'profil'])->name('profil');
    Route::get('/chat', [MitraController::class, 'chat'])->name('chat');

    // Alur pesanan: terima → berangkat → mulai → selesai (+ catatan), atau tolak
    Route::post('/pesanan/{pemesanan}/status', [MitraController::class, 'ubahStatus'])->name('pesanan.status');
    Route::post('/pesanan/{pemesanan}/selesai', [MitraController::class, 'selesaikan'])->name('pesanan.selesai');
    Route::post('/pesanan/{pemesanan}/catatan', [MitraController::class, 'tulisCatatan'])->name('pesanan.catatan');
    Route::post('/pesanan/{pemesanan}/tolak', [MitraController::class, 'tolak'])->name('pesanan.tolak');
    Route::post('/pesanan/{pemesanan}/gps', [MitraController::class, 'kirimGps'])->middleware('throttle:20,1')->name('pesanan.gps');

    Route::post('/ketersediaan', [MitraController::class, 'ubahKetersediaan'])->name('ketersediaan');
    Route::post('/tarif', [MitraController::class, 'ajukanTarif'])->name('tarif.ajukan');
    Route::get('/tarif/{pengajuan}/dokumen', [MitraController::class, 'unduhDokumen'])->name('tarif.dokumen');
    Route::put('/profil', [MitraController::class, 'simpanProfil'])->name('profil.simpan');
    Route::post('/profil/foto', [MitraController::class, 'gantiFoto'])->middleware('throttle:10,1')->name('profil.foto');
    Route::delete('/profil/foto', [MitraController::class, 'hapusFoto'])->name('profil.foto.hapus');
});

/*
|--------------------------------------------------------------------------
| Khusus admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/mitra', [AdminController::class, 'mitra'])->name('mitra');
    Route::get('/pelanggan', [AdminController::class, 'pelanggan'])->name('pelanggan');
    Route::get('/pemesanan', [AdminController::class, 'pemesanan'])->name('pemesanan');
    Route::get('/pesan', [AdminController::class, 'pesan'])->name('pesan');

    Route::post('/mitra/{mitra}/verifikasi', [AdminController::class, 'verifikasiMitra'])->name('mitra.verifikasi');
    Route::post('/mitra/{mitra}/tampil', [AdminController::class, 'tampilMitra'])->name('mitra.tampil');

    // CRUD jenis layanan
    Route::resource('layanan', AdminLayananController::class)->except('show');
    Route::post('/layanan/{layanan}/tampil', [AdminLayananController::class, 'tampil'])->name('layanan.tampil');
    Route::post('/tarif/{pengajuan}/putuskan', [AdminController::class, 'putuskanTarif'])->name('tarif.putuskan');
    Route::get('/tarif/{pengajuan}/dokumen', [AdminController::class, 'dokumenTarif'])->name('tarif.dokumen');
    Route::post('/pemesanan/{pemesanan}/cairkan', [AdminController::class, 'cairkan'])->name('pemesanan.cairkan');
    Route::post('/pemesanan/cairkan-semua', [AdminController::class, 'cairkanSemua'])->name('pemesanan.cairkan-semua');
    Route::post('/pesan/{kontak}/tindak', [AdminController::class, 'tindakPesan'])->name('pesan.tindak');
});

/*
|--------------------------------------------------------------------------
| Alamat lama Proyek 1 → halaman baru (supaya link/bookmark lama tidak 404)
|--------------------------------------------------------------------------
*/
Route::redirect('/dashboard', '/');
Route::redirect('/pilih-dokter', '/layanan');
Route::redirect('/pilih-sitter', '/layanan');
Route::redirect('/register', '/');
Route::redirect('/lupa-password', '/lupa-sandi');
Route::redirect('/login-admin', '/login');
Route::redirect('/dashboard-admin', '/admin');
Route::redirect('/dashboard-dokter', '/mitra');
Route::redirect('/dashboard-sitter', '/mitra');
