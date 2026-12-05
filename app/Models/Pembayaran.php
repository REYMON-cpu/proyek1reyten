<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pembayaran 1 pesanan — tabel `pembayaran` Proyek 1 (+ waktu_bayar & kolom Midtrans). */
class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public $timestamps = false;

    protected $fillable = [
        'id_pemesanan', 'metode', 'status', 'total', 'waktu_bayar',
        'midtrans_order_id', 'snap_token', 'snap_redirect_url', 'snap_dibuat_pada',
        'midtrans_status', 'midtrans_tipe', 'kedaluwarsa_pada',
    ];

    protected $hidden = ['snap_token'];

    protected function casts(): array
    {
        return [
            'waktu_bayar' => 'datetime',
            'snap_dibuat_pada' => 'datetime',
            'kedaluwarsa_pada' => 'datetime',
            'total' => 'integer',
        ];
    }

    /** Token Snap masih bisa dipakai lagi (belum kedaluwarsa & transaksinya masih menunggu). */
    public function snapMasihBerlaku(): bool
    {
        return $this->snap_token
            && $this->status === Pemesanan::BAYAR_MENUNGGU
            && $this->kedaluwarsa_pada?->isFuture();
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan');
    }
}
