<?php

namespace App\Models;

use App\Support\Midtrans;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Log;

/**
 * Pemesanan kunjungan — tabel `pemesanan` Proyek 1 (+ kolom tambahan v2).
 *
 * Kolom `status` menyimpan nilai lama apa adanya. Dua nilai lama diterjemahkan:
 *   'Pending'     ↔ "Menunggu Konfirmasi"
 *   'Berlangsung' ↔ "Sedang Dilayani"
 * Kode aplikasi cukup memakai label (misal $p->status === 'Menunggu Konfirmasi');
 * untuk query ke database pakai Pemesanan::kodeStatus('Menunggu Konfirmasi').
 *
 * Data pembayaran (metode, status, waktu bayar) disimpan di tabel `pembayaran` Proyek 1.
 */
class Pemesanan extends Model
{
    protected $table = 'pemesanan';

    protected $primaryKey = 'id_pemesanan';

    /** Data pembayaran hampir selalu ditampilkan → selalu ikut dimuat. */
    protected $with = ['pembayaran'];

    /** Nilai lama di database → label yang dipakai aplikasi. */
    public const LABEL_STATUS = [
        'Pending' => 'Menunggu Konfirmasi',
        'Berlangsung' => 'Sedang Dilayani',
    ];

    public const PAJAK_PERSEN = 5;

    public const BIAYA_PLATFORM = 2500;

    /** Pilihan jam kunjungan */
    public const JAM_KUNJUNGAN = ['09:00 WIB', '10:00 WIB', '13:30 WIB', '16:00 WIB', '18:30 WIB'];

    /** Status yang dianggap masih berjalan (belum selesai / batal) */
    public const STATUS_AKTIF = ['Menunggu Konfirmasi', 'Diterima', 'Dalam Perjalanan', 'Sedang Dilayani'];

    /** Urutan status yang harus dilalui mitra (tidak boleh lompat) */
    public const ALUR_STATUS = [
        'Menunggu Konfirmasi' => 'Diterima',
        'Diterima' => 'Dalam Perjalanan',
        'Dalam Perjalanan' => 'Sedang Dilayani',
        'Sedang Dilayani' => 'Selesai',
    ];

    /** Status pembayaran (kolom `pembayaran.status`) */
    public const BAYAR_LUNAS = 'Lunas';
    public const BAYAR_MENUNGGU = 'Menunggu Pembayaran';
    public const BAYAR_TUNAI = 'Menunggu Pembayaran Tunai';
    public const BAYAR_GAGAL = 'Gagal';
    public const BAYAR_KEDALUWARSA = 'Kedaluwarsa';

    /** Metode pembayaran + keterangan yang tampil di halaman pembayaran */
    public const METODE_PEMBAYARAN = [
        'QRIS' => ['grup' => 'Instan', 'ikon' => 'qr-code', 'ket' => 'Scan QR dari semua aplikasi e-wallet & mobile banking'],
        'BCA Virtual Account' => ['grup' => 'Transfer Bank', 'ikon' => 'credit-card', 'ket' => 'Nomor VA dibuat khusus untuk pesanan ini · verifikasi otomatis'],
        'Mandiri Virtual Account' => ['grup' => 'Transfer Bank', 'ikon' => 'credit-card', 'ket' => 'Kode bayar Mandiri Bill dibuat khusus · verifikasi otomatis'],
        'GoPay' => ['grup' => 'E-Wallet', 'ikon' => 'smartphone', 'ket' => 'Scan QR atau buka langsung aplikasi Gojek / GoPay'],
        'OVO' => ['grup' => 'E-Wallet', 'ikon' => 'smartphone', 'ket' => 'Masukkan nomor OVO, lalu konfirmasi di aplikasi OVO'],
        'Tunai (Cash)' => ['grup' => 'Bayar di Lokasi', 'ikon' => 'banknote', 'ket' => 'Bayar tunai langsung ke dokter/sitter setelah layanan selesai'],
    ];

    protected $guarded = ['id_pemesanan'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'waktu_pencairan' => 'datetime',
            'dibatalkan_pada' => 'datetime',
            'berangkat_pada' => 'datetime',
            'gps_asli_pada' => 'datetime',
            'sudah_diulas' => 'boolean',
            'rute_waypoints' => 'array',
            'jarak_km' => 'float',
            'progress_rute' => 'float',
            'tarif_layanan' => 'integer',
            'biaya_transport' => 'integer',
            'biaya_platform' => 'integer',
            'total_bayar' => 'integer',
            'potongan_pajak' => 'integer',
            'pendapatan_bersih_mitra' => 'integer',
        ];
    }

    /** Hanya dana online yang memenuhi syarat pencatatan penyaluran admin. */
    public function bisaDicairkanAdmin(): bool
    {
        return $this->status === 'Selesai'
            && $this->status_pembayaran === self::BAYAR_LUNAS
            && $this->status_pencairan === 'Siap Dicairkan'
            && Midtrans::dukung($this->metode_pembayaran);
    }

    public function scopeSiapDicairkanAdmin(Builder $query): Builder
    {
        return $query->where('status', self::kodeStatus('Selesai'))
            ->where('status_pencairan', 'Siap Dicairkan')
            ->whereHas('pembayaran', fn ($b) => $b->where('status', self::BAYAR_LUNAS)
                ->whereIn('metode', array_keys(config('midtrans.kanal', []))));
    }

    // ---------- Relasi ----------

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function hewan(): BelongsTo
    {
        return $this->belongsTo(Hewan::class, 'id_hewan');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'id_layanan');
    }

    public function penyediaJasa(): BelongsTo
    {
        return $this->belongsTo(PenyediaJasa::class, 'id_penyedia');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'id_pemesanan');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_pemesanan');
    }

    // ---------- Nama gaya v2 & terjemahan nilai lama ----------

    protected function id(): Attribute
    {
        return Attribute::get(fn () => $this->getKey());
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn ($nilai) => self::LABEL_STATUS[$nilai] ?? $nilai,
            set: fn ($label) => self::kodeStatus($label),
        );
    }

    /** Label status → nilai yang disimpan di database (bisa string atau array). */
    public static function kodeStatus(string|array $label): string|array
    {
        if (is_array($label)) {
            return array_map(fn ($l) => self::kodeStatus($l), $label);
        }

        return array_search($label, self::LABEL_STATUS, true) ?: $label;
    }

    /** Pesanan lama dari Proyek 1 belum punya kode booking → dibuatkan dari nomornya. */
    protected function kodeBooking(): Attribute
    {
        return Attribute::get(fn ($nilai) => $nilai ?: 'GP-'.str_pad((string) $this->getKey(), 4, '0', STR_PAD_LEFT));
    }

    protected function metodePembayaran(): Attribute
    {
        return Attribute::get(fn () => $this->pembayaran?->metode ?? '-');
    }

    protected function statusPembayaran(): Attribute
    {
        return Attribute::get(fn () => $this->pembayaran?->status ?? 'Tidak Tercatat');
    }

    protected function waktuBayar(): Attribute
    {
        return Attribute::get(fn () => $this->pembayaran?->waktu_bayar);
    }

    /** Buat / perbarui baris di tabel `pembayaran` untuk pesanan ini. */
    public function catatPembayaran(array $data): void
    {
        $this->pembayaran()->updateOrCreate([], $data + ['total' => $this->total_bayar]);
        $this->unsetRelation('pembayaran');
    }

    /** Keluhan untuk ditampilkan: tautan mentah (misal link foto lama) disembunyikan supaya rapi. */
    public function keluhanTampil(): string
    {
        $teks = preg_replace('~\s*\|?\s*Foto luka:\s*\S+~u', '', (string) $this->keluhan);
        $teks = preg_replace('~https?://\S+~u', '', $teks);

        $teks = trim(str_replace('[Hasil Cek Luka GoPet] ', '', $teks));

        // Ringkasan Cek Luka sudah tampil sebagai label tersendiri → tidak perlu diulang di keluhan
        if ($this->id_skrining) {
            $teks = trim(preg_replace('~^Hasil Cek Luka:.*?urgensi [^.]+\.\s*~u', '', $teks));
        }

        return $teks;
    }

    /** Hasil Cek Luka yang dilampirkan pemilik saat memesan (opsional). */
    public function skriningLuka(): BelongsTo
    {
        return $this->belongsTo(SkriningLuka::class, 'id_skrining');
    }

    public function rekamMedis(): HasOne
    {
        return $this->hasOne(RekamMedis::class, 'id_pemesanan');
    }

    // ---------- Aturan bisnis ----------

    /**
     * Rincian biaya escrow:
     * - Pemilik membayar: tarif + transport + biaya platform (ke Admin GoPet)
     * - Pajak 5% dihitung dari tarif layanan, dipotong saat dana dicairkan
     * - Mitra menerima: tarif + transport - pajak (biaya platform milik GoPet)
     */
    public static function hitungBiaya(int $tarif, int $transport): array
    {
        $pajak = (int) round($tarif * self::PAJAK_PERSEN / 100);

        return [
            'tarif_layanan' => $tarif,
            'biaya_transport' => $transport,
            'biaya_platform' => self::BIAYA_PLATFORM,
            'total_bayar' => $tarif + $transport + self::BIAYA_PLATFORM,
            'pajak_persen' => self::PAJAK_PERSEN,
            'potongan_pajak' => $pajak,
            'pendapatan_bersih_mitra' => $tarif + $transport - $pajak,
        ];
    }

    /** Kode booking unik, contoh: GP-2026-4821 */
    public static function buatKodeBooking(): string
    {
        do {
            $kode = 'GP-'.now()->format('Y').'-'.random_int(1000, 9999);
        } while (self::where('kode_booking', $kode)->exists());

        return $kode;
    }

    /**
     * Rute dari lokasi mitra ke rumah.
     * Utamanya mengikuti jalan raya (OSRM/OpenStreetMap). Kalau gagal, pakai garis sederhana.
     */
    public static function buatRute(float $dariLat, float $dariLng, float $keLat, float $keLng): array
    {
        return \App\Support\RuteJalan::ambil($dariLat, $dariLng, $keLat, $keLng)['titik']
            ?? self::ruteGarisLurus($dariLat, $dariLng, $keLat, $keLng);
    }

    /** Apakah rute yang tersimpan masih berupa garis sederhana (belum mengikuti jalan). */
    public function ruteMasihLurus(): bool
    {
        return count($this->rute_waypoints ?? []) <= 6;
    }

    /** Ganti rute garis lurus dengan rute jalan raya (dipanggil saat halaman Lacak dibuka). */
    public function perbaikiRuteKeJalan(): void
    {
        if (! $this->ruteMasihLurus() || ! $this->tujuan_lat) {
            return;
        }

        $asal = $this->rute_waypoints[0] ?? ['lat' => (float) $this->mitra_lat, 'lng' => (float) $this->mitra_lng];
        $jalan = \App\Support\RuteJalan::ambil($asal['lat'], $asal['lng'], (float) $this->tujuan_lat, (float) $this->tujuan_lng);

        if ($jalan) {
            // Jarak ikut disesuaikan dengan panjang jalan sebenarnya; ETA tetap (biar simulasi tidak loncat)
            $this->update(['rute_waypoints' => $jalan['titik'], 'jarak_km' => max($this->jarak_km, $jalan['jarak_km'])]);
        }
    }

    /** Rute cadangan: beberapa titik berbelok sedikit antara asal dan tujuan. */
    public static function ruteGarisLurus(float $dariLat, float $dariLng, float $keLat, float $keLng): array
    {
        $tengahLat = ($dariLat + $keLat) / 2;
        $tengahLng = ($dariLng + $keLng) / 2;

        return [
            ['lat' => $dariLat, 'lng' => $dariLng],
            ['lat' => round(($dariLat + $tengahLat) / 2 + 0.0018, 7), 'lng' => round(($dariLng + $tengahLng) / 2 - 0.0012, 7)],
            ['lat' => round($tengahLat, 7), 'lng' => round($tengahLng, 7)],
            ['lat' => round(($tengahLat + $keLat) / 2 - 0.0010, 7), 'lng' => round(($tengahLng + $keLng) / 2 + 0.0015, 7)],
            ['lat' => $keLat, 'lng' => $keLng],
        ];
    }

    /**
     * Posisi mitra saat ini untuk halaman Lacak GPS.
     * - Kalau HP mitra mengirim lokasi asli dalam 2 menit terakhir → pakai lokasi asli.
     * - Kalau tidak → simulasi: mitra bergerak di sepanjang rute sesuai waktu sejak berangkat.
     */
    public function posisiSekarang(): array
    {
        $rute = $this->rute_waypoints ?: [
            ['lat' => (float) $this->mitra_lat, 'lng' => (float) $this->mitra_lng],
            ['lat' => (float) $this->tujuan_lat, 'lng' => (float) $this->tujuan_lng],
        ];
        $asal = $rute[0];
        $tujuan = ['lat' => (float) $this->tujuan_lat, 'lng' => (float) $this->tujuan_lng];
        $totalKm = max(0.1, (float) $this->jarak_km);
        $totalMenit = max(1, (int) $this->eta_menit);

        $hasil = fn ($titik, $progress, $sumber) => [
            'lat' => round($titik['lat'], 6),
            'lng' => round($titik['lng'], 6),
            'progress' => round($progress, 3),
            'eta' => (int) ceil($totalMenit * (1 - $progress)),
            'jarak' => round($totalKm * (1 - $progress), 1),
            'sumber' => $sumber,
            'tiba' => $progress >= 1,
            'status' => $this->status,
        ];

        if (in_array($this->status, ['Sedang Dilayani', 'Selesai'], true)) {
            return $hasil($tujuan, 1, 'tiba');
        }

        if ($this->status !== 'Dalam Perjalanan') {
            return $hasil($asal, 0, 'belum-berangkat');
        }

        // Lokasi asli dari HP mitra
        if ($this->gps_asli_pada && $this->gps_asli_pada->gt(now()->subMinutes(2))) {
            $sisaKm = \App\Support\GeoJarak::jarakKm((float) $this->mitra_lat, (float) $this->mitra_lng, $tujuan['lat'], $tujuan['lng']);
            $progress = max(0, min(1, 1 - $sisaKm / $totalKm));

            return $hasil(['lat' => (float) $this->mitra_lat, 'lng' => (float) $this->mitra_lng], $progress, 'gps');
        }

        // Jangan mengarang pergerakan ketika perangkat tidak mengirim lokasi.
        if (! app()->environment('local') || ! config('gopet.demo')) {
            $adaGps = (bool) $this->gps_asli_pada;
            $titik = $adaGps ? ['lat' => (float) $this->mitra_lat, 'lng' => (float) $this->mitra_lng] : $asal;
            $hasilTerakhir = $hasil($titik, 0, $adaGps ? 'gps-lama' : 'gps-belum');
            return array_replace($hasilTerakhir, ['eta' => null, 'jarak' => null, 'tiba' => false]);
        }

        // Simulasi berdasarkan waktu (demo lokal saja)
        $detik = $this->berangkat_pada ? now()->diffInSeconds($this->berangkat_pada, true) : 0;
        $progress = max(0, min(1, $detik / ($totalMenit * 60)));

        return $hasil(self::titikDiRute($rute, $progress), $progress, 'simulasi');
    }

    /** Titik di sepanjang rute untuk progress 0..1 (proporsional terhadap panjang tiap ruas). */
    public static function titikDiRute(array $rute, float $progress): array
    {
        if (count($rute) < 2) {
            return $rute[0];
        }

        $ruas = [];
        $total = 0;
        for ($i = 0; $i < count($rute) - 1; $i++) {
            $panjang = hypot($rute[$i + 1]['lat'] - $rute[$i]['lat'], $rute[$i + 1]['lng'] - $rute[$i]['lng']);
            $ruas[] = $panjang;
            $total += $panjang;
        }

        $target = $progress * $total;
        foreach ($ruas as $i => $panjang) {
            if ($target <= $panjang || $i === count($ruas) - 1) {
                $t = $panjang > 0 ? min(1, $target / $panjang) : 1;

                return [
                    'lat' => $rute[$i]['lat'] + ($rute[$i + 1]['lat'] - $rute[$i]['lat']) * $t,
                    'lng' => $rute[$i]['lng'] + ($rute[$i + 1]['lng'] - $rute[$i]['lng']) * $t,
                ];
            }
            $target -= $panjang;
        }

        return end($rute);
    }

    public function isAktif(): bool
    {
        return in_array($this->status, self::STATUS_AKTIF, true);
    }

    /** Pemilik hanya boleh membatalkan selama mitra belum mengonfirmasi. */
    /** Pemilik masih perlu membayar online (belum lunas, atau percobaan sebelumnya gagal). */
    public function menungguBayarOnline(): bool
    {
        return $this->status === 'Menunggu Konfirmasi'
            && in_array($this->status_pembayaran, [self::BAYAR_MENUNGGU, self::BAYAR_GAGAL], true);
    }

    /** Mitra baru boleh menerima pesanan kalau sudah lunas, atau memang dibayar tunai di lokasi. */
    public function siapDikonfirmasiMitra(): bool
    {
        return in_array($this->status_pembayaran, [self::BAYAR_LUNAS, self::BAYAR_TUNAI], true);
    }

    /**
     * Terapkan status transaksi dari Midtrans (hasil cek status / webhook).
     * Mengembalikan status pembayaran GoPet setelah diperbarui.
     */
    public function terapkanStatusMidtrans(array $data): string
    {
        $bayar = $this->pembayaran;

        // Abaikan data yang bukan milik transaksi terakhir pesanan ini, atau nominalnya tidak cocok
        if (! $bayar || ($data['order_id'] ?? null) !== $bayar->midtrans_order_id) {
            return $this->status_pembayaran;
        }
        if (isset($data['gross_amount']) && (int) round((float) $data['gross_amount']) !== (int) $this->total_bayar) {
            Log::warning("Midtrans: nominal {$data['order_id']} tidak cocok ({$data['gross_amount']} ≠ {$this->total_bayar})");

            return $this->status_pembayaran;
        }

        // Status final tidak boleh mundur (misal notifikasi "pending" datang terlambat setelah lunas)
        if (in_array($bayar->status, [self::BAYAR_LUNAS, 'Dikembalikan', 'Dibatalkan'], true)) {
            $baru = Midtrans::terjemahkan($data) === 'Dikembalikan' ? 'Dikembalikan' : $bayar->status;
        } else {
            $baru = Midtrans::terjemahkan($data);
        }

        $this->catatPembayaran([
            'status' => $baru,
            'midtrans_status' => $data['transaction_status'] ?? $bayar->midtrans_status,
            'midtrans_tipe' => $data['payment_type'] ?? $bayar->midtrans_tipe,
            'waktu_bayar' => $baru === self::BAYAR_LUNAS ? ($bayar->waktu_bayar ?? now()) : $bayar->waktu_bayar,
        ]);

        // Batas waktu bayar habis → pesanan otomatis dibatalkan (jadwal mitra kosong lagi)
        if ($baru === self::BAYAR_KEDALUWARSA && $this->status === 'Menunggu Konfirmasi') {
            $this->update([
                'status' => 'Dibatalkan',
                'status_pencairan' => 'Dibatalkan',
                'alasan_batal' => 'Batas waktu pembayaran habis',
                'dibatalkan_pada' => now(),
            ]);
        }

        return $baru;
    }

    /**
     * Pesanan online yang tidak dibayar sampai batas waktu dibatalkan, supaya jadwal mitra tidak tertahan.
     * Kalau transaksi Midtrans-nya ada, statusnya ditanyakan dulu (bisa jadi sudah dibayar tapi notifikasinya belum masuk).
     */
    public static function batalkanYangKedaluwarsa(): int
    {
        if (! Midtrans::aktif()) {
            return 0;
        }

        $batas = now()->subMinutes(config('midtrans.batas_bayar_menit') + 5);
        $jumlah = 0;

        $calon = static::where('status', static::kodeStatus('Menunggu Konfirmasi'))
            ->whereHas('pembayaran', fn ($q) => $q->whereIn('status', [self::BAYAR_MENUNGGU, self::BAYAR_GAGAL])
                ->where(fn ($w) => $w->where('kedaluwarsa_pada', '<', now())
                    ->orWhere(fn ($x) => $x->whereNull('kedaluwarsa_pada')->whereNull('midtrans_order_id'))))
            ->get();

        foreach ($calon as $p) {
            $orderId = $p->pembayaran->midtrans_order_id;

            if ($orderId) {
                try {
                    $data = Midtrans::status($orderId);
                } catch (\RuntimeException) {
                    continue; // Midtrans tidak bisa dihubungi → coba lagi lain kali
                }
                if (($data['status_code'] ?? null) !== '404') {
                    if ($p->terapkanStatusMidtrans($data) === self::BAYAR_KEDALUWARSA) {
                        $jumlah++;
                    }

                    continue;
                }
            } elseif ($p->created_at?->greaterThan($batas)) {
                continue; // jendela bayar belum pernah dibuka, tapi waktunya belum habis
            }

            $p->update([
                'status' => 'Dibatalkan',
                'status_pencairan' => 'Dibatalkan',
                'alasan_batal' => 'Batas waktu pembayaran habis',
                'dibatalkan_pada' => now(),
            ]);
            $p->catatPembayaran(['status' => self::BAYAR_KEDALUWARSA]);
            $jumlah++;
        }

        return $jumlah;
    }

    public function bisaDibatalkan(): bool
    {
        return $this->status === 'Menunggu Konfirmasi';
    }

    /** Status berikutnya dalam alur, atau null kalau sudah selesai / batal. */
    public function statusBerikutnya(): ?string
    {
        return self::ALUR_STATUS[$this->status] ?? null;
    }

    /**
     * Batalkan pesanan (oleh pemilik atau ditolak mitra).
     * Yang sudah bayar non-tunai → dana dikembalikan, tunai → tidak jadi ditagih.
     */
    public function batalkan(string $alasan): void
    {
        $this->update([
            'status' => 'Dibatalkan',
            'status_pencairan' => 'Dibatalkan',
            'alasan_batal' => $alasan,
            'dibatalkan_pada' => now(),
        ]);

        $bayar = $this->pembayaran;
        $lunas = $bayar?->status === self::BAYAR_LUNAS;

        // Transaksi Midtrans yang belum dibayar ikut dibatalkan supaya kode bayarnya tidak bisa dipakai lagi
        if (! $lunas && $bayar?->midtrans_order_id && Midtrans::aktif()) {
            Midtrans::batalkan($bayar->midtrans_order_id);
        }

        $this->catatPembayaran(['status' => $lunas ? 'Dikembalikan' : 'Dibatalkan']);
    }

    public function bisaDiulas(): bool
    {
        return $this->status === 'Selesai' && ! $this->sudah_diulas;
    }

    /** Warna teks untuk label status pesanan */
    public function warnaStatus(): string
    {
        return match ($this->status) {
            'Selesai' => 'text-emerald-700',
            'Dibatalkan' => 'text-red-600',
            default => 'text-amber-700',
        };
    }

    public function warnaPembayaran(): string
    {
        return match ($this->status_pembayaran) {
            'Lunas' => 'text-emerald-700',
            'Dikembalikan', 'Dibatalkan' => 'text-slate-500',
            'Gagal', 'Kedaluwarsa' => 'text-red-600',
            default => 'text-amber-700',
        };
    }
}
