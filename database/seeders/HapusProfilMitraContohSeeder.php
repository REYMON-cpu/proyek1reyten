<?php

namespace Database\Seeders;

use App\Models\PenyediaJasa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menghapus data CONTOH profil mitra yang dulu diisi ProfilMitraContohSeeder
 * (foto, bio, klinik, alamat klinik, lokasi, rating karangan).
 *
 * Aman:
 *  - hanya mengosongkan kolom yang isinya PERSIS sama dengan data contoh
 *    (kalau mitra sudah mengganti sendiri lewat Profil Mitra, tidak disentuh)
 *  - nama, tarif, dokumen, spesialis, status tidak disentuh
 *  - rating & jumlah ulasan dihitung ulang dari ulasan asli di tabel review_ratings
 *
 * Jalankan: php artisan db:seed --class=HapusProfilMitraContohSeeder
 */
class HapusProfilMitraContohSeeder extends Seeder
{
    public function run(): void
    {
        $profil = [
            'sarah amanda' => [
                'nama_klinik' => 'Klinik Hewan Sukajadi VetCare', 'alamat_klinik' => 'Jl. Sukajadi No. 138, Pasteur, Kec. Sukajadi, Kota Bandung',
                'lokasi_base' => 'Sukajadi, Bandung', 'lat' => -6.8891, 'lng' => 107.5964, 'foto' => 'avatar_vet_sarah.jpg',
                'rating_rata' => 4.9, 'jumlah_ulasan' => 64,
                'bio' => 'Praktisi dokter hewan home-visit yang berfokus pada penanganan rendah stres di rumah untuk kucing dan anjing.',
            ],
            'jinten anggraeni' => [
                'nama_klinik' => 'Klinik Pratama Hewan Sukasari', 'alamat_klinik' => 'Jl. Prof. Dr. Sutami No. 42, Kec. Sukasari, Kota Bandung',
                'lokasi_base' => 'Sukasari, Bandung', 'lat' => -6.8712, 'lng' => 107.5844, 'foto' => 'hero_vet_home_visit.jpg',
                'rating_rata' => 4.9, 'jumlah_ulasan' => 48,
                'bio' => 'Menangani konsultasi medis, perawatan luka ringan, vaksinasi rutin, dan edukasi nutrisi harian anabul.',
            ],
            'risa saraswati' => [
                'nama_klinik' => 'Dago Animal Medical Center', 'alamat_klinik' => 'Jl. Ir. H. Djuanda No. 120, Coblong, Dago, Kota Bandung',
                'lokasi_base' => 'Dago, Bandung', 'lat' => -6.8904, 'lng' => 107.6131, 'foto' => 'avatar_vet_sarah.jpg',
                'rating_rata' => 4.8, 'jumlah_ulasan' => 92,
                'bio' => 'Berpengalaman menangani pemeriksaan hewan senior, cek darah di tempat, dan pemulihan pasca operasi.',
            ],
            'rian hidayat' => [
                'nama_klinik' => 'Setiabudi Pet Care Hub', 'alamat_klinik' => 'Jl. Dr. Setiabudi No. 92, Hegarmanah, Kota Bandung',
                'lokasi_base' => 'Setiabudi, Bandung', 'lat' => -6.8669, 'lng' => 107.5943, 'foto' => 'avatar_sitter_rian.jpg',
                'rating_rata' => 4.8, 'jumlah_ulasan' => 37,
                'bio' => 'Pengasuh hewan telaten yang rutin mengirimkan laporan foto, porsi makan, dan aktivitas bermain ke pemilik.',
            ],
            'bambang kusuma' => [
                'nama_klinik' => 'Pasteur Paws Care Center', 'alamat_klinik' => 'Jl. Dr. Djunjunan No. 78, Pasteur, Kota Bandung',
                'lokasi_base' => 'Pasteur, Bandung', 'lat' => -6.8935, 'lng' => 107.5891, 'foto' => 'service_pet_sitter.jpg',
                'rating_rata' => 4.6, 'jumlah_ulasan' => 12,
                'bio' => 'Berpengalaman menjaga anjing ras aktif seperti Golden Retriever dan Husky dengan jadwal jalan pagi teratur.',
            ],
        ];

        $kolomTeks = ['nama_klinik', 'alamat_klinik', 'lokasi_base', 'foto', 'bio'];
        $dibersihkan = 0;

        foreach (PenyediaJasa::all() as $mitra) {
            $kunci = collect(array_keys($profil))->first(fn ($nama) => Str::contains(Str::lower($mitra->getRawOriginal('nama')), $nama));
            if (! $kunci) {
                continue;
            }

            $contoh = $profil[$kunci];
            $kosongkan = [];

            foreach ($kolomTeks as $kolom) {
                if ($mitra->getRawOriginal($kolom) === $contoh[$kolom]) {
                    $kosongkan[$kolom] = null;
                }
            }
            // Koordinat contoh dihapus berdua (lat & lng harus sepasang)
            if ((float) $mitra->getRawOriginal('lat') == $contoh['lat'] && (float) $mitra->getRawOriginal('lng') == $contoh['lng']) {
                $kosongkan['lat'] = null;
                $kosongkan['lng'] = null;
            }

            if ($kosongkan) {
                DB::table('penyedia_jasa')->where('id_penyedia', $mitra->getKey())->update($kosongkan);
                $dibersihkan++;
                $this->command?->info("Data contoh {$mitra->getRawOriginal('nama')} dihapus: ".implode(', ', array_keys($kosongkan)));
            }
        }

        // Rating hanya dari ulasan sungguhan
        DB::table('penyedia_jasa')->update(['rating_rata' => 0, 'jumlah_ulasan' => 0]);
        $rekap = DB::table('review_ratings')->whereNotNull('id_penyedia')->whereNotNull('rating')
            ->select('id_penyedia', DB::raw('AVG(rating) as rata'), DB::raw('COUNT(*) as jumlah'))
            ->groupBy('id_penyedia')->get();
        foreach ($rekap as $r) {
            DB::table('penyedia_jasa')->where('id_penyedia', $r->id_penyedia)
                ->update(['rating_rata' => round($r->rata, 1), 'jumlah_ulasan' => $r->jumlah]);
        }

        $this->command?->info("Selesai. {$dibersihkan} mitra dibersihkan, rating dihitung ulang dari {$rekap->sum('jumlah')} ulasan asli.");
    }
}
