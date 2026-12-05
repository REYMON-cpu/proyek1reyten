<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pesan form "Hubungi GoPet" — tabel `kontak_pesan` Proyek 1 (+ status). */
class KontakPesan extends Model
{
    protected $table = 'kontak_pesan';

    /** Tabel lama hanya punya created_at. */
    public const UPDATED_AT = null;

    protected $fillable = ['nama_lengkap', 'email', 'pesan', 'status'];
}
