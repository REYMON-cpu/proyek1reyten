<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tampilan GoPet v2 di atas database Proyek 1.
 *
 * ATURAN: migration ini HANYA MENAMBAH kolom baru (nullable / punya default).
 * Tidak ada kolom lama yang dihapus, diganti nama, atau diubah tipenya,
 * dan tidak ada data lama yang diubah. Setiap kolom dicek dulu (hasColumn),
 * jadi aman dijalankan di database yang strukturnya sedikit berbeda.
 */
return new class extends Migration
{
    /** Tambah kolom hanya kalau belum ada. */
    private function tambah(string $tabel, string $kolom, Closure $definisi): void
    {
        if (Schema::hasTable($tabel) && ! Schema::hasColumn($tabel, $kolom)) {
            Schema::table($tabel, fn (Blueprint $t) => $definisi($t));
        }
    }

    public function up(): void
    {
        // ---------- user (akun) ----------
        $this->tambah('user', 'no_hp', fn ($t) => $t->string('no_hp', 30)->nullable());
        $this->tambah('user', 'alamat', fn ($t) => $t->text('alamat')->nullable());
        $this->tambah('user', 'kota', fn ($t) => $t->string('kota', 100)->nullable());
        $this->tambah('user', 'lat', fn ($t) => $t->decimal('lat', 10, 7)->nullable());
        $this->tambah('user', 'lng', fn ($t) => $t->decimal('lng', 10, 7)->nullable());
        $this->tambah('user', 'remember_token', fn ($t) => $t->string('remember_token', 100)->nullable());
        $this->tambah('user', 'created_at', fn ($t) => $t->timestamp('created_at')->nullable());
        $this->tambah('user', 'updated_at', fn ($t) => $t->timestamp('updated_at')->nullable());

        // ---------- penyedia_jasa (mitra) ----------
        $this->tambah('penyedia_jasa', 'id_user', fn ($t) => $t->integer('id_user')->nullable()->index());
        $this->tambah('penyedia_jasa', 'status_ketersediaan', fn ($t) => $t->string('status_ketersediaan', 30)->default('Tersedia'));
        $this->tambah('penyedia_jasa', 'rating_rata', fn ($t) => $t->decimal('rating_rata', 2, 1)->default(0));
        $this->tambah('penyedia_jasa', 'jumlah_ulasan', fn ($t) => $t->unsignedInteger('jumlah_ulasan')->default(0));
        $this->tambah('penyedia_jasa', 'lokasi_base', fn ($t) => $t->string('lokasi_base', 120)->nullable());
        $this->tambah('penyedia_jasa', 'nama_klinik', fn ($t) => $t->string('nama_klinik')->nullable());
        $this->tambah('penyedia_jasa', 'alamat_klinik', fn ($t) => $t->string('alamat_klinik')->nullable());
        $this->tambah('penyedia_jasa', 'lat', fn ($t) => $t->decimal('lat', 10, 7)->nullable());
        $this->tambah('penyedia_jasa', 'lng', fn ($t) => $t->decimal('lng', 10, 7)->nullable());
        $this->tambah('penyedia_jasa', 'foto', fn ($t) => $t->string('foto')->nullable());
        $this->tambah('penyedia_jasa', 'bio', fn ($t) => $t->text('bio')->nullable());
        $this->tambah('penyedia_jasa', 'created_at', fn ($t) => $t->timestamp('created_at')->nullable());
        $this->tambah('penyedia_jasa', 'updated_at', fn ($t) => $t->timestamp('updated_at')->nullable());

        // ---------- layanan ----------
        $this->tambah('layanan', 'kategori', fn ($t) => $t->string('kategori', 30)->nullable());
        $this->tambah('layanan', 'durasi_menit', fn ($t) => $t->unsignedSmallInteger('durasi_menit')->default(60));

        // ---------- hewan ----------
        $this->tambah('hewan', 'ras', fn ($t) => $t->string('ras', 120)->nullable());
        $this->tambah('hewan', 'berat_kg', fn ($t) => $t->decimal('berat_kg', 5, 2)->nullable());
        $this->tambah('hewan', 'created_at', fn ($t) => $t->timestamp('created_at')->nullable());
        $this->tambah('hewan', 'updated_at', fn ($t) => $t->timestamp('updated_at')->nullable());

        // ---------- pemesanan ----------
        $kolomPesanan = [
            'kode_booking' => fn ($t) => $t->string('kode_booking', 30)->nullable()->unique(),
            'jam' => fn ($t) => $t->string('jam', 20)->nullable(),
            'patokan' => fn ($t) => $t->string('patokan')->nullable(),
            'tujuan_lat' => fn ($t) => $t->decimal('tujuan_lat', 10, 7)->nullable(),
            'tujuan_lng' => fn ($t) => $t->decimal('tujuan_lng', 10, 7)->nullable(),
            'keluhan' => fn ($t) => $t->text('keluhan')->nullable(),
            'tarif_layanan' => fn ($t) => $t->unsignedInteger('tarif_layanan')->default(0),
            'biaya_transport' => fn ($t) => $t->unsignedInteger('biaya_transport')->default(0),
            'biaya_platform' => fn ($t) => $t->unsignedInteger('biaya_platform')->default(0),
            'total_bayar' => fn ($t) => $t->unsignedInteger('total_bayar')->default(0),
            'pajak_persen' => fn ($t) => $t->unsignedTinyInteger('pajak_persen')->default(5),
            'potongan_pajak' => fn ($t) => $t->unsignedInteger('potongan_pajak')->default(0),
            'pendapatan_bersih_mitra' => fn ($t) => $t->unsignedInteger('pendapatan_bersih_mitra')->default(0),
            'status_pencairan' => fn ($t) => $t->string('status_pencairan', 30)->default('Tertahan di Admin'),
            'waktu_pencairan' => fn ($t) => $t->timestamp('waktu_pencairan')->nullable(),
            'sudah_diulas' => fn ($t) => $t->boolean('sudah_diulas')->default(false),
            'alasan_batal' => fn ($t) => $t->text('alasan_batal')->nullable(),
            'dibatalkan_pada' => fn ($t) => $t->timestamp('dibatalkan_pada')->nullable(),
            'mitra_lat' => fn ($t) => $t->decimal('mitra_lat', 10, 7)->nullable(),
            'mitra_lng' => fn ($t) => $t->decimal('mitra_lng', 10, 7)->nullable(),
            'eta_menit' => fn ($t) => $t->unsignedSmallInteger('eta_menit')->default(0),
            'jarak_km' => fn ($t) => $t->decimal('jarak_km', 5, 1)->default(0),
            'rute_waypoints' => fn ($t) => $t->json('rute_waypoints')->nullable(),
            'progress_rute' => fn ($t) => $t->decimal('progress_rute', 4, 3)->default(0),
            'berangkat_pada' => fn ($t) => $t->timestamp('berangkat_pada')->nullable(),
            'gps_asli_pada' => fn ($t) => $t->timestamp('gps_asli_pada')->nullable(),
            'created_at' => fn ($t) => $t->timestamp('created_at')->nullable(),
            'updated_at' => fn ($t) => $t->timestamp('updated_at')->nullable(),
        ];
        foreach ($kolomPesanan as $kolom => $definisi) {
            $this->tambah('pemesanan', $kolom, $definisi);
        }

        // ---------- pembayaran (1 baris per pemesanan, sudah ada di Proyek 1) ----------
        $this->tambah('pembayaran', 'waktu_bayar', fn ($t) => $t->timestamp('waktu_bayar')->nullable());

        // ---------- chat_pesan ----------
        $this->tambah('chat_pesan', 'dibaca', fn ($t) => $t->boolean('dibaca')->default(false));

        // ---------- rekam_medis: hubungkan ke hewan & kunjungan ----------
        $this->tambah('rekam_medis', 'id_hewan', fn ($t) => $t->integer('id_hewan')->nullable()->index());
        $this->tambah('rekam_medis', 'id_pemesanan', fn ($t) => $t->integer('id_pemesanan')->nullable()->unique());

        // ---------- pengajuan_tarif: surat persetujuan klinik ----------
        $this->tambah('pengajuan_tarif', 'asal_klinik', fn ($t) => $t->string('asal_klinik')->nullable());
        $this->tambah('pengajuan_tarif', 'nomor_surat_klinik', fn ($t) => $t->string('nomor_surat_klinik', 100)->nullable());
        $this->tambah('pengajuan_tarif', 'dokumen_nama', fn ($t) => $t->string('dokumen_nama')->nullable());
        $this->tambah('pengajuan_tarif', 'dokumen_ukuran', fn ($t) => $t->string('dokumen_ukuran', 20)->nullable());
        $this->tambah('pengajuan_tarif', 'catatan_admin', fn ($t) => $t->text('catatan_admin')->nullable());

        // ---------- review_ratings: ulasan terhubung ke akun, mitra, dan kunjungan ----------
        $this->tambah('review_ratings', 'id_user', fn ($t) => $t->integer('id_user')->nullable()->index());
        $this->tambah('review_ratings', 'id_penyedia', fn ($t) => $t->integer('id_penyedia')->nullable()->index());
        $this->tambah('review_ratings', 'id_pemesanan', fn ($t) => $t->integer('id_pemesanan')->nullable()->unique());

        // ---------- kontak_pesan ----------
        $this->tambah('kontak_pesan', 'status', fn ($t) => $t->string('status', 20)->default('Baru'));
    }

    public function down(): void
    {
        $hapus = [
            'user' => ['no_hp', 'alamat', 'kota', 'lat', 'lng', 'remember_token', 'created_at', 'updated_at'],
            'penyedia_jasa' => ['id_user', 'status_ketersediaan', 'rating_rata', 'jumlah_ulasan', 'lokasi_base', 'nama_klinik', 'alamat_klinik', 'lat', 'lng', 'foto', 'bio', 'created_at', 'updated_at'],
            'layanan' => ['kategori', 'durasi_menit'],
            'hewan' => ['ras', 'berat_kg', 'created_at', 'updated_at'],
            'pemesanan' => ['kode_booking', 'jam', 'patokan', 'tujuan_lat', 'tujuan_lng', 'keluhan', 'tarif_layanan', 'biaya_transport', 'biaya_platform', 'total_bayar', 'pajak_persen', 'potongan_pajak', 'pendapatan_bersih_mitra', 'status_pencairan', 'waktu_pencairan', 'sudah_diulas', 'alasan_batal', 'dibatalkan_pada', 'mitra_lat', 'mitra_lng', 'eta_menit', 'jarak_km', 'rute_waypoints', 'progress_rute', 'berangkat_pada', 'gps_asli_pada', 'created_at', 'updated_at'],
            'pembayaran' => ['waktu_bayar'],
            'chat_pesan' => ['dibaca'],
            'rekam_medis' => ['id_hewan', 'id_pemesanan'],
            'pengajuan_tarif' => ['asal_klinik', 'nomor_surat_klinik', 'dokumen_nama', 'dokumen_ukuran', 'catatan_admin'],
            'review_ratings' => ['id_user', 'id_penyedia', 'id_pemesanan'],
            'kontak_pesan' => ['status'],
        ];
        foreach ($hapus as $tabel => $kolom) {
            $ada = array_values(array_filter($kolom, fn ($k) => Schema::hasColumn($tabel, $k)));
            if ($ada) {
                Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn($ada));
            }
        }
    }
};
