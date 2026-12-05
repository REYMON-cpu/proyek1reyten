<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mitra (dokter hewan / pet sitter) — tabel `penyedia_jasa` Proyek 1.
 *
 * Nilai lama yang tetap disimpan apa adanya:
 *   jenis  : 'dokter' | 'sitter'                    → ditampilkan "Dokter Hewan" | "Pet Sitter"
 *   status : 'Pending' | 'Disetujui' | 'Ditolak'    → ditampilkan lewat $mitra->verifikasi
 */
class PenyediaJasa extends Model
{
    public const JENIS_DOKTER = 'dokter';

    public const JENIS_SITTER = 'sitter';

    public const STATUS_MENUNGGU = 'Pending';

    public const STATUS_DISETUJUI = 'Disetujui';

    public const STATUS_DITOLAK = 'Ditolak';

    /** Nilai `status` di database → label verifikasi di tampilan. */
    public const LABEL_VERIFIKASI = [
        self::STATUS_MENUNGGU => 'Menunggu Verifikasi',
        self::STATUS_DISETUJUI => 'Terverifikasi',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $table = 'penyedia_jasa';

    protected $primaryKey = 'id_penyedia';

    protected $fillable = [
        'id_user', 'nama', 'jenis', 'no_hp', 'spesialis', 'pengalaman', 'tarif', 'status', 'dokumen',
        'status_ketersediaan', 'rating_rata', 'jumlah_ulasan', 'lokasi_base',
        'nama_klinik', 'alamat_klinik', 'lat', 'lng', 'foto', 'bio', 'tampil',
    ];

    protected function casts(): array
    {
        return [
            'rating_rata' => 'float',
            'tarif' => 'integer',
            'pengalaman' => 'integer',
            'jumlah_ulasan' => 'integer',
            'tampil' => 'boolean',
        ];
    }

    // ---------- Nama gaya v2 ----------

    protected function id(): Attribute
    {
        return Attribute::get(fn () => $this->getKey());
    }

    /**
     * $mitra->jenis selalu berupa label "Dokter Hewan" / "Pet Sitter" (seperti di v2),
     * sedangkan yang disimpan ke kolom tetap 'dokter' / 'sitter' (seperti Proyek 1).
     */
    protected function jenis(): Attribute
    {
        return Attribute::make(
            get: fn ($nilai) => self::labelJenis($nilai),
            set: fn ($nilai) => self::kodeJenis((string) $nilai),
        );
    }

    /** Dokter hewan ditampilkan dengan gelar "drh." (kolom nama tetap seperti aslinya). */
    protected function nama(): Attribute
    {
        return Attribute::get(function ($nilai) {
            $nilai = trim((string) $nilai);

            return $this->isDokter() && $nilai !== '' && ! preg_match('/^(drh|dr)\.?\s/i', $nilai) ? 'drh. '.$nilai : $nilai;
        });
    }

    protected function jenisLabel(): Attribute
    {
        return Attribute::get(fn () => $this->jenis);
    }

    /** "Terverifikasi" / "Menunggu Verifikasi" / "Ditolak" dari kolom status. */
    protected function verifikasi(): Attribute
    {
        return Attribute::get(fn () => self::LABEL_VERIFIKASI[$this->status] ?? $this->status);
    }

    /** Mitra lama belum punya koordinat → dianggap di pusat Kota Bandung supaya jarak tetap bisa dihitung. */
    public const PUSAT_BANDUNG = ['lat' => -6.9175, 'lng' => 107.6191];

    protected function lat(): Attribute
    {
        return Attribute::get(fn ($nilai) => $nilai === null ? self::PUSAT_BANDUNG['lat'] : (float) $nilai);
    }

    protected function lng(): Attribute
    {
        return Attribute::get(fn ($nilai) => $nilai === null ? self::PUSAT_BANDUNG['lng'] : (float) $nilai);
    }

    protected function pengalamanTahun(): Attribute
    {
        return Attribute::get(fn () => (int) $this->pengalaman);
    }

    protected function dokumenRef(): Attribute
    {
        return Attribute::get(fn () => $this->dokumen);
    }

    public static function labelJenis(?string $jenis): string
    {
        return self::kodeJenis((string) $jenis) === self::JENIS_SITTER ? 'Pet Sitter' : 'Dokter Hewan';
    }

    /** Kebalikan labelJenis(): "Pet Sitter" / "sitter" → 'sitter', selain itu 'dokter'. */
    public static function kodeJenis(string $label): string
    {
        return in_array(strtolower(trim($label)), ['sitter', 'pet sitter'], true) ? self::JENIS_SITTER : self::JENIS_DOKTER;
    }

    // ---------- Relasi ----------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'id_penyedia');
    }

    public function rekamMedis(): HasMany
    {
        return $this->hasMany(RekamMedis::class, 'id_penyedia');
    }

    public function pengajuanTarif(): HasMany
    {
        return $this->hasMany(PengajuanTarif::class, 'id_penyedia');
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'id_penyedia');
    }

    // ---------- Aturan ----------

    /** "Medis" untuk dokter, "Perawatan Harian" untuk pet sitter */
    public function tipeCatatan(): string
    {
        return $this->isDokter() ? 'Medis' : 'Perawatan Harian';
    }

    public function isDokter(): bool
    {
        return self::kodeJenis((string) ($this->attributes['jenis'] ?? '')) === self::JENIS_DOKTER;
    }

    /** Hanya mitra yang sudah disetujui admin. */
    public function scopeTerverifikasi(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DISETUJUI);
    }

    /** Mitra yang muncul di katalog (Layanan, Beranda, form Pesan, Cek Luka): terverifikasi & tidak disembunyikan admin. */
    public function scopeDiKatalog(Builder $query): Builder
    {
        return $query->terverifikasi()->where('tampil', true);
    }

    /** Filter jenis memakai label tampilan ("Dokter Hewan") atau kode lama ('dokter'). */
    public function scopeJenis(Builder $query, string $jenis): Builder
    {
        return $query->where('jenis', self::kodeJenis($jenis));
    }

    /** Tambahkan 1 ulasan baru ke rata-rata rating mitra. */
    public function catatRating(int $rating): void
    {
        $jumlahBaru = $this->jumlah_ulasan + 1;

        $this->update([
            'rating_rata' => round(($this->rating_rata * $this->jumlah_ulasan + $rating) / $jumlahBaru, 1),
            'jumlah_ulasan' => $jumlahBaru,
        ]);
    }

    /** Mitra bisa dipesan kalau sudah disetujui, tarifnya sudah diisi, dan tidak sedang nonaktif. */
    public function bisaDipesan(): bool
    {
        return $this->status === self::STATUS_DISETUJUI
            && $this->tampil !== false
            && $this->tarif > 0
            && $this->status_ketersediaan !== 'Tidak Tersedia';
    }

    /**
     * URL foto profil:
     * - foto unggahan mitra (storage/app/private/foto-mitra) → lewat route publik foto-mitra
     * - foto contoh di public/images
     * - belum ada foto → avatar inisial nama
     */
    public function getFotoUrlAttribute(): string
    {
        if ($this->foto && str_starts_with($this->foto, 'foto-mitra/')) {
            return route('foto-mitra', ['mitra' => $this->getKey(), 'v' => $this->updated_at?->timestamp]);
        }

        if ($this->foto) {
            return asset('images/'.$this->foto);
        }

        $inisial = collect(preg_split('/\s+/', trim(preg_replace('/^(drh\.|dr\.)\s*/i', '', $this->nama ?? 'G'))))
            ->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="#14533C"/>'
            .'<text x="50" y="50" dy=".35em" text-anchor="middle" font-family="Arial,sans-serif" font-size="38" font-weight="700" fill="#fff">'.e($inisial ?: 'G').'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function punyaFotoUnggahan(): bool
    {
        return (bool) $this->foto && str_starts_with($this->foto, 'foto-mitra/');
    }
}
