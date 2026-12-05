<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jenis layanan — tabel `layanan` Proyek 1 (+ kategori, durasi). */
class Layanan extends Model
{
    protected $table = 'layanan';

    protected $primaryKey = 'id_layanan';

    public $timestamps = false;

    protected $fillable = ['nama_layanan', 'kategori', 'durasi_menit', 'harga', 'deskripsi', 'tampil'];

    protected $casts = ['tampil' => 'boolean'];

    /** Layanan yang muncul di katalog & form pesan (layanan lama Proyek 1 disembunyikan, tidak dihapus). */
    public function scopeTampil(Builder $query): Builder
    {
        return $query->whereNotNull('kategori')->where('tampil', true);
    }

    public const KATEGORI = ['Dokter Hewan', 'Pet Sitter'];

    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'id_layanan');
    }

    /** Layanan terakhir yang masih tampil di kategorinya (kalau disembunyikan/dihapus, kategori itu tidak bisa dipesan). */
    public function satuSatunyaYangTampil(): bool
    {
        return $this->tampil
            && ! static::tampil()->where('kategori', $this->kategori)->whereKeyNot($this->getKey())->exists();
    }

    protected function id(): Attribute
    {
        return Attribute::get(fn () => $this->getKey());
    }

    /** Nama gaya v2 untuk harga dasar. */
    protected function hargaDasar(): Attribute
    {
        return Attribute::get(fn () => (int) $this->harga);
    }
}
