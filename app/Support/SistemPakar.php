<?php

namespace App\Support;

/**
 * Sistem pakar skrining awal luka kulit anabul dengan metode MYCIN Certainty Factor.
 *
 *   CF(H,E)      = CF_pakar × CF_user
 *   CF_gabungan  = CF1 + CF2 × (1 − CF1)        (untuk dua CF positif)
 *
 * Basis pengetahuan (kategori, gejala, bobot pakar) ada di file ini saja.
 * Halaman Cek Luka mengirim data yang sama ke JavaScript supaya hasil langsung berubah saat dipilih,
 * tetapi hasil yang DISIMPAN selalu dihitung ulang di server lewat hitung().
 */
class SistemPakar
{
    /** Pilihan tingkat keyakinan pengguna (CF user). */
    public const OPSI_KEYAKINAN = [
        ['label' => 'Tidak', 'nilai' => 0],
        ['label' => 'Sedikit Yakin', 'nilai' => 0.4],
        ['label' => 'Cukup Yakin', 'nilai' => 0.6],
        ['label' => 'Yakin', 'nilai' => 0.8],
        ['label' => 'Sangat Yakin', 'nilai' => 1.0],
    ];

    /** Aturan V01: bobot pengamatan pola visual dari foto. */
    public const CF_VISUAL_COCOK = 0.76;

    public const CF_VISUAL_LAIN = 0.12;

    public const CF_USER_VISUAL = 0.85;

    public const URGENSI = ['Perawatan Awal', 'Perlu Home Visit Dokter', 'Darurat Klinik'];

    /** Hipotesis (jenis luka). "bisa_darurat" = boleh naik ke Darurat Klinik hanya karena keyakinannya sangat tinggi. */
    public const KATEGORI = [
        'luka-terbuka' => [
            'label' => 'Luka Terbuka / Sayatan',
            'nama_medis' => 'Vulnus Laceratum / Excoriatio',
            'visual_ciri' => 'Kulit terbelah, lecet dalam, atau tampak jaringan merah terbuka',
            'deskripsi' => 'Cedera fisik akibat goresan benda tajam, cakaran, atau gigitan yang merobek lapisan epidermis hingga dermis sehingga rentan terkontaminasi bakteri.',
            'pertolongan' => [
                'Bersihkan perlahan area sekitar luka menggunakan cairan NaCl 0,9% (saline steril) atau air matang hangat.',
                'Tekan lembut dengan kasa steril selama 3–5 menit apabila masih terdapat rembesan darah.',
                'Pasangkan Elizabethan collar (corong leher) agar anabul tidak menjilat luka.',
            ],
            'hindari' => [
                'Jangan menuangkan alkohol 70%, hidrogen peroksida, atau betadine pekat langsung ke jaringan dalam.',
                'Jangan mengoleskan salep antibiotik manusia tanpa instruksi dokter hewan.',
            ],
            'rekomendasi' => 'Pemeriksaan Kesehatan & Perawatan Luka Home Visit',
            'bisa_darurat' => true,
        ],
        'abses-nanah' => [
            'label' => 'Abses / Benjolan Bernanah',
            'nama_medis' => 'Subcutaneous Abscess / Pyoderma',
            'visual_ciri' => 'Bengkak terlokalisir, kemerahan, hangat, atau mengeluarkan nanah',
            'deskripsi' => 'Kantung infeksi berisi nanah di bawah kulit, sering muncul 2–5 hari pasca cakaran atau gigitan hewan lain yang tertutup di permukaan tetapi terinfeksi di dalam.',
            'pertolongan' => [
                'Kompres hangat area bengkak secara lembut menggunakan handuk bersih selama 5 menit jika tidak nyeri berat.',
                'Jika abses pecah, tampung cairan keluar dengan kasa steril dan jaga kebersihan alas tidur anabul.',
                'Pantau suhu tubuh serta nafsu makan anabul sambil menunggu dokter hewan.',
            ],
            'hindari' => [
                'Jangan memencet, menusuk, atau memecahkan benjolan abses secara paksa di rumah.',
                'Jangan menutup rapat luka bernanah dengan plester kedap udara.',
            ],
            'rekomendasi' => 'Penanganan Infeksi & Drainase Steril oleh Dokter Hewan',
            'bisa_darurat' => true,
        ],
        'jamur-ringworm' => [
            'label' => 'Bercak Jamur / Ringworm',
            'nama_medis' => 'Dermatofitosis (Microsporum canis)',
            'visual_ciri' => 'Kebotakan melingkar, sisik putih keabuan, atau kerak kering',
            'deskripsi' => 'Infeksi jamur superfisial pada folikel rambut dan stratum korneum kulit. Bersifat menular antar hewan peliharaan maupun ke manusia (zoonosis ringan).',
            'pertolongan' => [
                'Pisahkan sementara perlengkapan makan, handuk, dan tempat tidur anabul dari hewan lain.',
                'Jaga area kulit tetap kering dan hindari lingkungan lembap.',
                'Cuci tangan dengan sabun antiseptik setiap selesai menyentuh area lesi.',
            ],
            'hindari' => [
                'Jangan menggaruk paksa kerak kulit karena spora jamur dapat menyebar ke area tubuh lain.',
                'Jangan memandikan dengan sampo manusia atau detergen.',
            ],
            'rekomendasi' => 'Pemeriksaan Kulit, Lampu Wood & Terapi Antijamur',
            'bisa_darurat' => false,
        ],
        'alergi-hotspot' => [
            'label' => 'Ruam Basah / Hot Spot',
            'nama_medis' => 'Acute Moist Dermatitis',
            'visual_ciri' => 'Bercak kemerahan basah, bulu lengket, sangat gatal & meradang',
            'deskripsi' => 'Peradangan kulit akut yang memburuk cepat akibat anabul menjilati atau menggaruk satu titik terus-menerus karena alergi makanan, kutu, atau kelembapan.',
            'pertolongan' => [
                'Gunakan corong leher (E-collar) segera untuk memutus siklus jilatan dan garukan.',
                'Keringkan perlahan bulu di sekitar area lembap dengan kasa bersih.',
                'Periksa apakah ada kutu atau perubahan pakan dalam 7 hari terakhir.',
            ],
            'hindari' => [
                'Jangan membiarkan bulu basah menumpuk di atas luka karena mempercepat bakteri berkembang.',
                'Jangan memberi obat antihistamin manusia tanpa takaran berat badan dari dokter.',
            ],
            'rekomendasi' => 'Konsultasi Dermatologi & Pemeriksaan Home Visit',
            'bisa_darurat' => false,
        ],
        'luka-bakar' => [
            'label' => 'Luka Bakar / Iritasi Termal',
            'nama_medis' => 'Combustio Superficialis / Contact Burn',
            'visual_ciri' => 'Kulit memerah perih, melepuh ringan, atau rambut tampak hangus',
            'deskripsi' => 'Kerusakan jaringan epidermis akibat kontak dengan permukaan panas (knalpot, kompor, air panas) atau cairan kimia rumah tangga.',
            'pertolongan' => [
                'Aliri area terdampak dengan air bersih bersuhu sejuk (bukan air es) selama 10 menit.',
                'Tutup ringan dengan kasa steril basah lembap NaCl jika area terbuka.',
                'Tempatkan anabul di ruangan tenang dan sejuk.',
            ],
            'hindari' => [
                'Jangan mengoleskan pasta gigi, mentega, minyak goreng, atau es batu langsung.',
                'Jangan memecahkan lepuhan kulit yang terbentuk.',
            ],
            'rekomendasi' => 'Evaluasi Luka Termal & Manajemen Nyeri Dokter Hewan',
            'bisa_darurat' => true,
        ],
    ];

    /** Evidence (gejala) + bobot keyakinan pakar terhadap tiap jenis luka. */
    public const GEJALA = [
        'G01' => [
            'pertanyaan' => 'Terdapat perdarahan segar atau jaringan kulit tampak terbuka/robek',
            'penjelasan' => 'Menandakan kerusakan kontinuitas jaringan kulit secara langsung.',
            'bobot' => ['luka-terbuka' => 0.88, 'abses-nanah' => 0.25, 'jamur-ringworm' => 0.05, 'alergi-hotspot' => 0.2, 'luka-bakar' => 0.35],
        ],
        'G02' => [
            'pertanyaan' => 'Area luka membengkak, terasa hangat, mengeluarkan nanah atau bau menyengat',
            'penjelasan' => 'Indikator kuat adanya respons inflamasi atau infeksi bakteri.',
            'bobot' => ['luka-terbuka' => 0.35, 'abses-nanah' => 0.92, 'jamur-ringworm' => 0.1, 'alergi-hotspot' => 0.4, 'luka-bakar' => 0.25],
        ],
        'G03' => [
            'pertanyaan' => 'Bulu rontok membentuk pola melingkar dengan kulit bersisik atau berkerak kering',
            'penjelasan' => 'Ciri klasik infeksi dermatofita / jamur kulit pada kucing dan anjing.',
            'bobot' => ['luka-terbuka' => 0.05, 'abses-nanah' => 0.1, 'jamur-ringworm' => 0.9, 'alergi-hotspot' => 0.35, 'luka-bakar' => 0.05],
        ],
        'G04' => [
            'pertanyaan' => 'Anabul sering menjilati, menggigit, atau menggaruk area tersebut',
            'penjelasan' => 'Menunjukkan rasa gatal intens (pruritus) atau iritasi lokal aktif.',
            'bobot' => ['luka-terbuka' => 0.4, 'abses-nanah' => 0.35, 'jamur-ringworm' => 0.6, 'alergi-hotspot' => 0.88, 'luka-bakar' => 0.45],
        ],
        'G05' => [
            'pertanyaan' => 'Anabul tampak lesu, demam, atau nafsu makan menurun sejak luka terlihat',
            'penjelasan' => 'Gejala sistemik yang menandakan tubuh sedang melawan infeksi atau nyeri berat.',
            'bobot' => ['luka-terbuka' => 0.55, 'abses-nanah' => 0.78, 'jamur-ringworm' => 0.15, 'alergi-hotspot' => 0.3, 'luka-bakar' => 0.68],
        ],
        'G06' => [
            'pertanyaan' => 'Luka tidak kunjung mengering lebih dari 48 jam atau ukurannya melebar',
            'penjelasan' => 'Menunjukkan penyembuhan terhambat dan membutuhkan evaluasi klinis dokter.',
            'bobot' => ['luka-terbuka' => 0.62, 'abses-nanah' => 0.72, 'jamur-ringworm' => 0.65, 'alergi-hotspot' => 0.7, 'luka-bakar' => 0.58],
        ],
    ];

    /** Contoh kasus untuk uji cepat (demo / presentasi). */
    public const SKENARIO_UJI = [
        ['label' => 'Skenario: Abses Bernanah', 'visual' => 'abses-nanah', 'jawaban' => ['G02' => 1.0, 'G04' => 0.6, 'G05' => 0.8, 'G06' => 0.8]],
        ['label' => 'Skenario: Bercak Jamur Ringworm', 'visual' => 'jamur-ringworm', 'jawaban' => ['G03' => 1.0, 'G04' => 0.8, 'G06' => 0.6]],
        ['label' => 'Skenario: Luka Terbuka Akut', 'visual' => 'luka-terbuka', 'jawaban' => ['G01' => 1.0, 'G04' => 0.6, 'G05' => 0.4]],
    ];

    /** Nilai CF user yang sah (dipakai validasi). */
    public static function nilaiKeyakinan(): array
    {
        return array_column(self::OPSI_KEYAKINAN, 'nilai');
    }

    public static function kombinasi(float $cf1, float $cf2): float
    {
        return $cf1 + $cf2 * (1 - $cf1);
    }

    /**
     * Hitung CF semua jenis luka.
     *
     * @param  string  $visual  kunci KATEGORI yang dipilih dari pola foto
     * @param  array<string, float>  $jawaban  ['G01' => 0.8, ...]
     * @return array{utama: array, ranking: array, urgensi: string, alasan_urgensi: string}
     */
    public static function hitung(string $visual, array $jawaban): array
    {
        $kandidat = [];

        foreach (self::KATEGORI as $id => $kat) {
            // Aturan V01 – pola visual
            $cfPakarVisual = $id === $visual ? self::CF_VISUAL_COCOK : self::CF_VISUAL_LAIN;
            $cfVisual = round($cfPakarVisual * self::CF_USER_VISUAL, 4);
            $jejak = [[
                'kode' => 'V01',
                'label' => 'Klasifikasi Visual: '.($id === $visual ? 'Cocok Utama' : 'Kemiripan Sekunder'),
                'cf_pakar' => $cfPakarVisual,
                'cf_user' => self::CF_USER_VISUAL,
                'cf_hasil' => $cfVisual,
                'cf_gabungan' => $cfVisual,
            ]];
            $cf = $cfVisual;

            // Aturan G01..G06 – hanya gejala yang dijawab > 0
            foreach (self::GEJALA as $kode => $g) {
                $cfUser = (float) ($jawaban[$kode] ?? 0);
                if ($cfUser <= 0) {
                    continue;
                }
                $cfAturan = round($g['bobot'][$id] * $cfUser, 4);
                $cf = self::kombinasi($cf, $cfAturan);
                $jejak[] = [
                    'kode' => $kode,
                    'label' => $g['pertanyaan'],
                    'cf_pakar' => $g['bobot'][$id],
                    'cf_user' => $cfUser,
                    'cf_hasil' => $cfAturan,
                    'cf_gabungan' => round($cf, 4),
                ];
            }

            $skor = min(0.99, max(0.05, round($cf, 4)));
            $kandidat[] = ['id' => $id, 'label' => $kat['label'], 'cf' => $skor, 'persen' => (int) round($skor * 100), 'jejak' => $jejak];
        }

        usort($kandidat, fn ($a, $b) => $b['cf'] <=> $a['cf']);
        $utama = $kandidat[0];

        [$urgensi, $alasan] = self::urgensi($utama, $jawaban);

        return [
            'utama' => $utama,
            'ranking' => array_slice($kandidat, 0, 3),
            'urgensi' => $urgensi,
            'alasan_urgensi' => $alasan,
        ];
    }

    /**
     * Tingkat urgensi.
     * Catatan perbaikan dari prototype: keyakinan ≥ 90% hanya membuat "Darurat" untuk luka yang memang
     * bisa gawat (luka terbuka, abses, luka bakar). Jamur/hot spot yang yakin 95% cukup "Perlu Home Visit".
     */
    private static function urgensi(array $utama, array $jawaban): array
    {
        $sistemik = ($jawaban['G05'] ?? 0) >= 0.6;
        $perdarahan = ($jawaban['G01'] ?? 0) >= 0.8;
        $nanah = ($jawaban['G02'] ?? 0) >= 0.8;
        $lama = ($jawaban['G06'] ?? 0) >= 0.6;
        $bisaDarurat = self::KATEGORI[$utama['id']]['bisa_darurat'];

        if (($sistemik && ($perdarahan || $nanah)) || ($bisaDarurat && $utama['persen'] >= 90)) {
            return ['Darurat Klinik', 'Terdapat kombinasi luka akut/bernanah dengan gejala sistemik atau keyakinan tinggi. Disarankan segera ditangani Dokter Hewan.'];
        }

        if ($utama['persen'] >= 68 || $nanah || $perdarahan || $lama) {
            return ['Perlu Home Visit Dokter', 'Memerlukan pembersihan luka steril, evaluasi antibiotik/antijamur, atau pemeriksaan fisik langsung oleh Dokter Hewan GoPet.'];
        }

        return ['Perawatan Awal', 'Kondisi tergolong ringan-sedang berdasarkan input gejala. Terapkan pertolongan awal aman dan pantau 24 jam.'];
    }

    /** Data untuk JavaScript (perhitungan langsung di layar). */
    public static function untukJs(): array
    {
        return [
            'kategori' => self::KATEGORI,
            'gejala' => self::GEJALA,
            'opsi' => self::OPSI_KEYAKINAN,
            'visual' => ['cocok' => self::CF_VISUAL_COCOK, 'lain' => self::CF_VISUAL_LAIN, 'user' => self::CF_USER_VISUAL],
            'skenario' => self::SKENARIO_UJI,
        ];
    }
}
