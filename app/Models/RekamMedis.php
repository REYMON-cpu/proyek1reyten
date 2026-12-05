<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

/**
 * Rekam medis (dokter) / catatan perawatan (sitter) — tabel `rekam_medis` Proyek 1.
 *   tipe    : 'dokter' | 'sitter'  → ditampilkan "Medis" | "Perawatan Harian"
 *   tanggal : teks (data lama "01 Jul 2026", data baru "2026-07-01") → dibaca sebagai tanggal
 */
class RekamMedis extends Model
{
    protected $table = 'rekam_medis';

    protected $fillable = [
        'id_penyedia', 'id_user', 'id_hewan', 'id_pemesanan', 'tipe', 'tanggal',
        'nama_hewan', 'jenis_hewan', 'nama_pemilik',
        'jenis_layanan', 'diagnosis', 'tindakan', 'catatan',
    ];

    /** Kolom lama yang wajib terisi diambil otomatis dari data hewan & pemilik. */
    protected static function booted(): void
    {
        static::saving(function (RekamMedis $r) {
            if ($r->id_hewan && (! $r->nama_hewan || ! $r->jenis_hewan)) {
                $h = Hewan::find($r->id_hewan);
                $r->nama_hewan = $r->nama_hewan ?: ($h->nama_hewan ?? '-');
                $r->jenis_hewan = $r->jenis_hewan ?: ($h->jenis ?? '-');
            }
            if (! $r->nama_pemilik) {
                $r->nama_pemilik = User::find($r->id_user)?->name ?? '-';
            }
        });
    }

    protected function tipe(): Attribute
    {
        return Attribute::make(
            get: fn ($nilai) => match (strtolower((string) $nilai)) {
                'sitter', 'perawatan harian' => 'Perawatan Harian',
                default => 'Medis',
            },
            set: fn ($label) => in_array($label, ['Perawatan Harian', 'sitter'], true) ? 'sitter' : 'dokter',
        );
    }

    protected function tanggal(): Attribute
    {
        return Attribute::make(
            get: function ($nilai) {
                try {
                    return $nilai ? Carbon::parse($nilai) : null;
                } catch (Throwable) {
                    return null;
                }
            },
            set: fn ($nilai) => $nilai instanceof \DateTimeInterface ? $nilai->format('Y-m-d') : (string) $nilai,
        );
    }

    // Catatan lama Proyek 1 belum terhubung ke tabel hewan → pakai kolom teks lamanya.

    public function getNamaAnabulAttribute(): string
    {
        return $this->hewan?->nama_hewan ?? $this->attributes['nama_hewan'] ?? '-';
    }

    public function getRasAnabulAttribute(): string
    {
        return $this->hewan?->ras ?: ($this->hewan?->jenis ?? ucfirst((string) ($this->attributes['jenis_hewan'] ?? '-')));
    }

    public function getNamaPemilikHewanAttribute(): string
    {
        return $this->pemilik?->name ?? $this->hewan?->pemilik?->name ?? $this->attributes['nama_pemilik'] ?? '-';
    }

    public function hewan(): BelongsTo
    {
        return $this->belongsTo(Hewan::class, 'id_hewan');
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan');
    }

    public function penyediaJasa(): BelongsTo
    {
        return $this->belongsTo(PenyediaJasa::class, 'id_penyedia');
    }
}
