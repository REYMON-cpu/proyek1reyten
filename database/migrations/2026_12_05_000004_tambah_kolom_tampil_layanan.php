<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog hanya menampilkan 4 layanan GoPet v2.
 * Layanan lama Proyek 1 TIDAK dihapus (masih dipakai pesanan lama), hanya disembunyikan.
 */
return new class extends Migration
{
    public const LAYANAN_V2 = [
        'Pemeriksaan Kesehatan Home Visit',
        'Vaksinasi & Obat Cacing di Rumah',
        'Pet Sitting Harian (2 Jam)',
        'Dog Walking & Pendampingan Sore',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('layanan', 'tampil')) {
            Schema::table('layanan', function (Blueprint $table) {
                $table->boolean('tampil')->default(true);
            });
        }

        DB::table('layanan')->whereNotIn('nama_layanan', self::LAYANAN_V2)->update(['tampil' => false]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('layanan', 'tampil')) {
            Schema::table('layanan', function (Blueprint $table) {
                $table->dropColumn('tampil');
            });
        }
    }
};
