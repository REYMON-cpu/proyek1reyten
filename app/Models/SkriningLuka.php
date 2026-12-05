<?php

namespace App\Models;

use App\Support\SistemPakar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hasil Cek Luka (sistem pakar MYCIN Certainty Factor) milik pemilik hewan. */
class SkriningLuka extends Model
{
    protected $table = 'skrining_luka';

    protected $primaryKey = 'id_skrining';

    protected $fillable = [
        'id_user', 'id_hewan', 'nama_hewan', 'jenis_hewan', 'lokasi_idx', 'pola_visual', 'jawaban',
        'hasil_kategori', 'cf_persen', 'urgensi', 'ranking', 'foto', 'foto_nama', 'id_penyedia',
    ];

    protected function casts(): array
    {
        return ['jawaban' => 'array', 'ranking' => 'array'];
    }

    protected function id(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::get(fn () => $this->getKey());
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function hewan(): BelongsTo
    {
        return $this->belongsTo(Hewan::class, 'id_hewan');
    }

    public function penyediaJasa(): BelongsTo
    {
        return $this->belongsTo(PenyediaJasa::class, 'id_penyedia');
    }

    public function getLabelHasilAttribute(): string
    {
        return SistemPakar::KATEGORI[$this->hasil_kategori]['label'] ?? $this->hasil_kategori;
    }

    public function warnaUrgensi(): string
    {
        return match ($this->urgensi) {
            'Darurat Klinik' => 'text-red-700',
            'Perlu Home Visit Dokter' => 'text-amber-700',
            default => 'text-emerald-700',
        };
    }

    /** Ringkasan teks untuk chat / keluhan pesanan. */
    public function ringkasan(?string $lokasi = null): string
    {
        $gejala = collect($this->jawaban)->filter(fn ($v) => $v > 0)
            ->map(fn ($v, $kode) => $kode.' ('.round($v * 100).'%)')->join(', ');

        return '[Hasil Cek Luka GoPet] Anabul: '.$this->nama_hewan.' ('.$this->jenis_hewan.')'
            .($lokasi ? ' | Lokasi: '.$lokasi : '')
            .' | Prediksi: '.$this->label_hasil.' ('.$this->cf_persen.'%)'
            .' | Urgensi: '.$this->urgensi
            .($gejala ? ' | Gejala: '.$gejala : '')
            .($this->foto ? ' | Foto luka: '.route('skrining.foto', $this) : '');
    }
}
