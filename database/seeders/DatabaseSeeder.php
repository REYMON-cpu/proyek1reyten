<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data awal untuk instalasi BARU (database kosong): akun & mitra bawaan Proyek 1.
 * Jangan dijalankan di database yang sudah berisi data (pakai `php artisan migrate` saja).
 *
 * Semua akun: kata sandi 12345678 (disimpan sebagai hash).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = Hash::make('12345678');
        $sekarang = now();

        $akun = [
            ['nama' => 'Admin Utama', 'email' => 'admin@gmail.com', 'role' => 'Admin', 'jenis' => 'Admin'],
            ['nama' => 'Budi Pemilik', 'email' => 'pemilik@gmail.com', 'role' => 'Pemilik Hewan', 'jenis' => 'Pemilik Hewan'],
            ['nama' => 'Drh. Sarah', 'email' => 'dokter@gmail.com', 'role' => 'Penyedia Jasa', 'jenis' => 'dokter'],
            ['nama' => 'Sitter Rian', 'email' => 'sitter@gmail.com', 'role' => 'Penyedia Jasa', 'jenis' => 'sitter'],
        ];
        $idAkun = [];
        foreach ($akun as $a) {
            $idAkun[$a['email']] = DB::table('user')->insertGetId($a + ['password' => $sandi, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }

        // Layanan lama Proyek 1 — disimpan tapi disembunyikan dari katalog (layanan GoPet v2 sudah ditambahkan oleh migration)
        foreach ([
            ['Home Visit & Check-up', 150000, 'Dokter Hewan', 45, 'Pemeriksaan kesehatan anabul kesayangan Anda langsung di rumah oleh dokter hewan atau pet sitter profesional.'],
            ['Pet Boarding / Penitipan', 100000, 'Pet Sitter', 120, 'Penitipan hewan peliharaan dengan fasilitas nyaman dan perawatan berkala.'],
        ] as [$nama, $harga, $kategori, $durasi, $deskripsi]) {
            DB::table('layanan')->updateOrInsert(['nama_layanan' => $nama], compact('harga', 'kategori', 'deskripsi') + ['durasi_menit' => $durasi, 'tampil' => false]);
        }

        // Tidak ada mitra bawaan: katalog dimulai kosong. Mitra mendaftar sendiri, mengisi profil,
        // lalu diverifikasi admin. (Akun dokter@ / sitter@ otomatis dibuatkan profil "Menunggu Verifikasi" saat pertama login.)
    }
}
