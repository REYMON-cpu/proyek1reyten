<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan perubahan tarif mitra — tabel `pengajuan_tarif` Proyek 1 (+ data surat klinik).
 *   status : 'Pending' (ditampilkan "Menunggu") | 'Disetujui' | 'Ditolak'
 */
class PengajuanTarif extends Model
{
    protected $table = 'pengajuan_tarif';

    protected $primaryKey = 'id_pengajuan';

    protected $fillable = [
        'id_penyedia', 'jenis', 'tarif_lama', 'tarif_baru', 'asal_klinik', 'nomor_surat_klinik',
        'alasan', 'dokumen', 'dokumen_nama', 'dokumen_ukuran', 'status', 'catatan_admin',
    ];

    protected function id(): Attribute
    {
        return Attribute::get(fn () => $this->getKey());
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn ($nilai) => $nilai === 'Pending' ? 'Menunggu' : $nilai,
            set: fn ($label) => self::kodeStatus($label),
        );
    }

    public static function kodeStatus(string $label): string
    {
        return $label === 'Menunggu' ? 'Pending' : $label;
    }

    /**
     * Lokasi file surat di komputer:
     * - pengajuan baru → storage/app/private/surat-klinik/...
     * - pengajuan Proyek 1 → public/uploads/pengajuan_tarif/<nama file>
     */
    public function berkasDokumen(): ?string
    {
        if (! $this->dokumen) {
            return null;
        }
        if (\Illuminate\Support\Facades\Storage::exists($this->dokumen)) {
            return \Illuminate\Support\Facades\Storage::path($this->dokumen);
        }
        foreach (['uploads/pengajuan_tarif/', 'uploads/'] as $folder) {
            $lama = public_path($folder.basename($this->dokumen));
            if (is_file($lama)) {
                return $lama;
            }
        }

        return null;
    }

    public function namaFileDokumen(): string
    {
        return $this->dokumen_nama ?: preg_replace('/^\d+_pengajuan_/', '', basename((string) $this->dokumen));
    }

    public function warnaStatus(): string
    {
        return match ($this->status) {
            'Disetujui' => 'text-emerald-700',
            'Ditolak' => 'text-red-600',
            default => 'text-amber-700',
        };
    }

    public function penyediaJasa(): BelongsTo
    {
        return $this->belongsTo(PenyediaJasa::class, 'id_penyedia');
    }
}
