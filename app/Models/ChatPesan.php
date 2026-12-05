<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pesan chat pemilik ↔ mitra — tabel `chat_pesan` Proyek 1 (+ dibaca). */
class ChatPesan extends Model
{
    protected $table = 'chat_pesan';

    /** Tabel lama hanya punya created_at. */
    public const UPDATED_AT = null;

    protected $fillable = ['id_pemilik', 'id_penyedia', 'pengirim', 'pesan', 'dibaca'];

    protected function casts(): array
    {
        return ['dibaca' => 'boolean'];
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pemilik');
    }

    public function penyediaJasa(): BelongsTo
    {
        return $this->belongsTo(PenyediaJasa::class, 'id_penyedia');
    }

    /** Jumlah pesan masuk yang belum dibaca oleh user ini (untuk badge widget chat). */
    public static function belumDibacaUntuk(User $user): int
    {
        if ($user->isPemilik()) {
            return static::where('id_pemilik', $user->id)->where('pengirim', 'penyedia')->where('dibaca', false)->count();
        }

        $idPenyedia = $user->penyediaJasa?->id;

        return $idPenyedia
            ? static::where('id_penyedia', $idPenyedia)->where('pengirim', 'pemilik')->where('dibaca', false)->count()
            : 0;
    }
}
