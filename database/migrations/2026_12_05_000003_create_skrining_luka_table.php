<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tabel BARU untuk fitur Cek Luka (sistem pakar MYCIN) + penghubung ke pemesanan. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('skrining_luka')) {
            Schema::create('skrining_luka', function (Blueprint $table) {
                $table->integer('id_skrining', true);
                $table->integer('id_user')->index();
                $table->integer('id_hewan')->nullable()->index();
                $table->string('nama_hewan', 100);
                $table->string('jenis_hewan', 20);
                $table->unsignedTinyInteger('lokasi_idx')->default(0);
                $table->string('pola_visual', 30);
                $table->json('jawaban');
                $table->string('hasil_kategori', 30);
                $table->unsignedTinyInteger('cf_persen');
                $table->string('urgensi', 40);
                $table->json('ranking');
                $table->string('foto')->nullable();
                $table->string('foto_nama')->nullable();
                $table->integer('id_penyedia')->nullable()->index();
                $table->timestamps();

                // Mengikuti gaya Proyek 1: kunci asing ke user/hewan/penyedia_jasa
                $table->foreign('id_user')->references('id_user')->on('user')->cascadeOnDelete();
                $table->foreign('id_hewan')->references('id_hewan')->on('hewan')->nullOnDelete();
                $table->foreign('id_penyedia')->references('id_penyedia')->on('penyedia_jasa')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('pemesanan', 'id_skrining')) {
            Schema::table('pemesanan', function (Blueprint $table) {
                $table->integer('id_skrining')->nullable()->index();
                $table->foreign('id_skrining')->references('id_skrining')->on('skrining_luka')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pemesanan', 'id_skrining')) {
            Schema::table('pemesanan', function (Blueprint $table) {
                $table->dropForeign(['id_skrining']);
                $table->dropColumn('id_skrining');
            });
        }
        Schema::dropIfExists('skrining_luka');
    }
};
