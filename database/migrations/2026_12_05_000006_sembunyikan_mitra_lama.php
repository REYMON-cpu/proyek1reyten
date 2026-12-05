<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mitra lama Proyek 1 disembunyikan dari katalog (TIDAK dihapus), kecuali Sarah Amanda & Rian Hidayat,
 * supaya riwayat pesanan, chat, rekam medis, dan ulasan lama tetap utuh.
 * Mitra yang mendaftar setelah ini tampil seperti biasa (setelah diverifikasi admin).
 * Admin bisa memunculkan lagi lewat menu Admin → Mitra → "Tampilkan".
 */
return new class extends Migration
{
    /** Mitra lama yang tetap tampil di katalog (nama huruf kecil) */
    private const TETAP_TAMPIL = ['sarah amanda', 'rian hidayat'];

    public function up(): void
    {
        if (! Schema::hasColumn('penyedia_jasa', 'tampil')) {
            Schema::table('penyedia_jasa', function (Blueprint $table) {
                $table->boolean('tampil')->default(true);
            });

            // Hanya saat kolom baru dibuat: mitra lama disembunyikan, kecuali yang tetap dipakai
            DB::table('penyedia_jasa')
                ->whereNotIn(DB::raw('LOWER(TRIM(nama))'), self::TETAP_TAMPIL)
                ->update(['tampil' => false]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penyedia_jasa', 'tampil')) {
            Schema::table('penyedia_jasa', function (Blueprint $table) {
                $table->dropColumn('tampil');
            });
        }
    }
};
