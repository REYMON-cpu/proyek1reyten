<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun pengguna — memakai tabel `user` milik Proyek 1.
 *
 * Isi kolom lama tetap dipakai apa adanya:
 *   role  : 'Admin' | 'Pemilik Hewan' | 'Penyedia Jasa'
 *   jenis : 'dokter' | 'sitter' (untuk Penyedia Jasa), selain itu sama dengan role
 * Kode aplikasi memakai "peran" yang lebih ringkas: pemilik | dokter | sitter | admin.
 */
class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_ADMIN = 'Admin';

    public const ROLE_PEMILIK = 'Pemilik Hewan';

    public const ROLE_MITRA = 'Penyedia Jasa';

    protected $table = 'user';

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'nama', 'email', 'password', 'role', 'jenis', 'no_hp', 'alamat', 'kota', 'lat', 'lng',
        // nama gaya v2 (diterjemahkan ke kolom lama oleh accessor di bawah)
        'name', 'peran',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    // ---------- Nama kolom gaya v2 (supaya tampilan tetap rapi) ----------

    /** $user->id → id_user */
    protected function id(): Attribute
    {
        return Attribute::get(fn () => $this->getKey());
    }

    /** $user->name ↔ kolom `nama` */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['nama'] ?? null,
            set: fn ($nilai) => ['nama' => $nilai],
        );
    }

    /**
     * Peran ringkas: pemilik | dokter | sitter | admin.
     * Saat diisi, otomatis mengisi kolom lama `role` + `jenis`.
     */
    protected function peran(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->attributes['role'] ?? null) {
                self::ROLE_ADMIN => 'admin',
                self::ROLE_MITRA => strtolower((string) ($this->attributes['jenis'] ?? '')) === 'sitter' ? 'sitter' : 'dokter',
                default => 'pemilik',
            },
            set: fn ($peran) => match ($peran) {
                'admin' => ['role' => self::ROLE_ADMIN, 'jenis' => self::ROLE_ADMIN],
                'dokter' => ['role' => self::ROLE_MITRA, 'jenis' => 'dokter'],
                'sitter' => ['role' => self::ROLE_MITRA, 'jenis' => 'sitter'],
                default => ['role' => self::ROLE_PEMILIK, 'jenis' => self::ROLE_PEMILIK],
            },
        );
    }

    // ---------- Relasi ----------

    public function penyediaJasa(): HasOne
    {
        return $this->hasOne(PenyediaJasa::class, 'id_user');
    }

    public function hewan(): HasMany
    {
        return $this->hasMany(Hewan::class, 'id_user');
    }

    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'id_user');
    }

    public function rekamMedis(): HasMany
    {
        return $this->hasMany(RekamMedis::class, 'id_user');
    }

    public function skriningLuka(): HasMany
    {
        return $this->hasMany(SkriningLuka::class, 'id_user');
    }

    // ---------- Helper peran ----------

    public function isPemilik(): bool
    {
        return $this->peran === 'pemilik';
    }

    public function isMitra(): bool
    {
        return in_array($this->peran, ['dokter', 'sitter'], true);
    }

    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    /** Nama depan, dipakai di tombol navbar ("Budi · Akun"). */
    public function namaDepan(): string
    {
        $bagian = explode(' ', trim((string) $this->name));

        // Lewati gelar "drh." supaya yang tampil nama aslinya
        if (count($bagian) > 1 && str_ends_with(strtolower($bagian[0]), '.')) {
            return $bagian[1];
        }

        return $bagian[0];
    }

    /** Halaman utama setelah login, sesuai peran. */
    public function halamanAwal(): string
    {
        return match ($this->peran) {
            'admin' => route('admin.dashboard'),
            'dokter', 'sitter' => route('mitra.dashboard'),
            default => route('beranda'),
        };
    }
}
