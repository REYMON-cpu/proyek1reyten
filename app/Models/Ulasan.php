<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ulasan pelanggan — tabel `review_ratings` Proyek 1 (+ id_user, id_penyedia, id_pemesanan).
 * Nama gaya v2: nama_pemilik ↔ customer_name, nama_hewan ↔ pet_name, pengalaman ↔ experience.
 */
class Ulasan extends Model
{
    protected $table = 'review_ratings';

    /** Tabel lama hanya punya created_at. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_user', 'id_penyedia', 'id_pemesanan', 'customer_name', 'pet_name', 'rating', 'experience',
        'nama_pemilik', 'nama_hewan', 'pengalaman',
    ];

    protected function namaPemilik(): Attribute
    {
        return Attribute::make(get: fn () => $this->attributes['customer_name'] ?? '', set: fn ($v) => ['customer_name' => $v]);
    }

    protected function namaHewan(): Attribute
    {
        return Attribute::make(get: fn () => $this->attributes['pet_name'] ?? '', set: fn ($v) => ['pet_name' => $v]);
    }

    protected function pengalaman(): Attribute
    {
        return Attribute::make(get: fn () => $this->attributes['experience'] ?? '', set: fn ($v) => ['experience' => $v]);
    }

    public function penyediaJasa(): BelongsTo
    {
        return $this->belongsTo(PenyediaJasa::class, 'id_penyedia');
    }
}
