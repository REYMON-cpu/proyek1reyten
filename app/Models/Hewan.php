<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Anabul milik pemilik — tabel `hewan` Proyek 1 (+ ras, berat). */
class Hewan extends Model
{
    protected $table = 'hewan';

    protected $primaryKey = 'id_hewan';

    protected $fillable = ['id_user', 'nama_hewan', 'jenis', 'ras', 'umur', 'berat_kg', 'riwayat_penyakit'];

    protected function casts(): array
    {
        return ['berat_kg' => 'float'];
    }

    protected function id(): Attribute
    {
        return Attribute::get(fn () => $this->getKey());
    }

    /** Data lama menulis "kucing" huruf kecil → tampil "Kucing". */
    protected function jenis(): Attribute
    {
        return Attribute::get(fn ($nilai) => in_array(strtolower((string) $nilai), ['kucing', 'anjing'], true) ? ucfirst(strtolower($nilai)) : $nilai);
    }

    /** Kolom umur di Proyek 1 wajib terisi. */
    protected function umur(): Attribute
    {
        return Attribute::set(fn ($nilai) => $nilai ?? '');
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'id_hewan');
    }

    public function rekamMedis(): HasMany
    {
        return $this->hasMany(RekamMedis::class, 'id_hewan');
    }

    /** Hewan yang sudah punya riwayat pesanan / rekam medis tidak boleh dihapus. */
    public function punyaRiwayat(): bool
    {
        return $this->pemesanan()->exists() || $this->rekamMedis()->exists();
    }
}
