<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Mengisi KOLOM BARU (dari migration sebelumnya) memakai data yang sudah ada.
 * Kolom & nilai lama tidak diubah. Baris baru hanya ditambahkan ke tabel layanan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->hubungkanMitraKeAkun();
        $this->lengkapiLayanan();

        // Pesan chat lama dianggap sudah dibaca (supaya tidak muncul notifikasi palsu)
        DB::table('chat_pesan')->update(['dibaca' => true]);

        // Beberapa database Proyek 1 punya kolom review_ratings.penyedia_jasa_id → salin ke kolom baru
        if (Schema::hasColumn('review_ratings', 'penyedia_jasa_id')) {
            DB::table('review_ratings')->whereNull('id_penyedia')->update(['id_penyedia' => DB::raw('penyedia_jasa_id')]);
        }
        // ...dan pemesanan.waktu_pemesanan → created_at
        if (Schema::hasColumn('pemesanan', 'waktu_pemesanan')) {
            DB::table('pemesanan')->whereNull('created_at')->update(['created_at' => DB::raw('waktu_pemesanan')]);
        }

        // Rating rata-rata mitra dihitung dari ulasan yang sudah terhubung
        foreach (DB::table('review_ratings')->whereNotNull('id_penyedia')->whereNotNull('rating')->select('id_penyedia', DB::raw('AVG(rating) as rata'), DB::raw('COUNT(*) as jumlah'))->groupBy('id_penyedia')->get() as $r) {
            DB::table('penyedia_jasa')->where('id_penyedia', $r->id_penyedia)->update(['rating_rata' => round($r->rata, 1), 'jumlah_ulasan' => $r->jumlah]);
        }
    }

    /**
     * Proyek 1 tidak menyimpan hubungan akun ↔ penyedia_jasa (dulu dicocokkan lewat nama saat login).
     * Di sini dicocokkan sekali saja: nama sama persis dulu, lalu nama tanpa gelar ("Drh.", "Sitter") yang hanya cocok ke satu mitra.
     */
    private function hubungkanMitraKeAkun(): void
    {
        $bersih = fn ($nama) => trim(preg_replace('/\s+/', ' ', preg_replace('/^(drh\.?|dr\.?|dokter|sitter|pet sitter)\s+/i', '', Str::lower(trim((string) $nama)))));

        $akunMitra = DB::table('user')->where('role', 'Penyedia Jasa')->get();
        $sudahDipakai = DB::table('penyedia_jasa')->whereNotNull('id_user')->pluck('id_user')->all();

        foreach ($akunMitra as $akun) {
            if (in_array($akun->id_user, $sudahDipakai)) {
                continue;
            }
            $kandidat = DB::table('penyedia_jasa')->whereNull('id_user')->get();

            // 1) nama sama persis (tanpa beda huruf besar/kecil)
            $cocok = $kandidat->filter(fn ($m) => Str::lower(trim($m->nama)) === Str::lower(trim($akun->nama)));
            // 2) nama tanpa gelar terkandung di nama mitra, jenis sama, dan hanya satu kandidat
            if ($cocok->count() !== 1) {
                $inti = $bersih($akun->nama);
                $cocok = $kandidat->filter(fn ($m) => $inti !== '' && $m->jenis === $akun->jenis && Str::contains(Str::lower($m->nama), $inti));
            }

            if ($cocok->count() === 1) {
                DB::table('penyedia_jasa')->where('id_penyedia', $cocok->first()->id_penyedia)->update(['id_user' => $akun->id_user]);
                $sudahDipakai[] = $akun->id_user;
            }
        }
    }

    /** Beri kategori ke layanan lama & tambahkan layanan GoPet v2 yang belum ada. */
    private function lengkapiLayanan(): void
    {
        foreach (DB::table('layanan')->whereNull('kategori')->get() as $l) {
            $sitter = Str::contains(Str::lower($l->nama_layanan), ['boarding', 'penitipan', 'sitter', 'sitting', 'walking']);
            DB::table('layanan')->where('id_layanan', $l->id_layanan)->update([
                'kategori' => $sitter ? 'Pet Sitter' : 'Dokter Hewan',
                'durasi_menit' => $sitter ? 120 : 45,
            ]);
        }

        $baru = [
            ['Pemeriksaan Kesehatan Home Visit', 'Dokter Hewan', 45, 175000, 'Pemeriksaan fisik menyeluruh, cek suhu, auskultasi jantung/paru, dan konsultasi langsung di rumah.'],
            ['Vaksinasi & Obat Cacing di Rumah', 'Dokter Hewan', 35, 150000, 'Layanan pemberian vaksin rutin dan pencegahan parasit tanpa perlu membawa anabul keluar rumah.'],
            ['Pet Sitting Harian (2 Jam)', 'Pet Sitter', 120, 85000, 'Pemberian makan, pembersihan area, bermain interaktif, dan laporan kondisi harian oleh sitter terverifikasi.'],
            ['Dog Walking & Pendampingan Sore', 'Pet Sitter', 90, 95000, 'Jalan santai di sekitar area aman lingkungan rumah dengan pelacakan lokasi aktif selama sesi berlangsung.'],
        ];
        foreach ($baru as [$nama, $kategori, $durasi, $harga, $deskripsi]) {
            if (! DB::table('layanan')->where('nama_layanan', $nama)->exists()) {
                DB::table('layanan')->insert(['nama_layanan' => $nama, 'kategori' => $kategori, 'durasi_menit' => $durasi, 'harga' => $harga, 'deskripsi' => $deskripsi]);
            }
        }
    }

    public function down(): void
    {
        // Kolom-kolomnya dihapus oleh migration sebelumnya. Layanan tambahan dibiarkan (bisa sudah dipakai pesanan).
    }
};
