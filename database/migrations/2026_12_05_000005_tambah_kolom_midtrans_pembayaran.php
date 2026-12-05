<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kolom untuk payment gateway Midtrans di tabel `pembayaran` (hanya menambah, data lama aman). */
return new class extends Migration
{
    private array $kolom = [
        'midtrans_order_id', 'snap_token', 'snap_redirect_url', 'snap_dibuat_pada',
        'midtrans_status', 'midtrans_tipe', 'kedaluwarsa_pada',
    ];

    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            if (! Schema::hasColumn('pembayaran', 'midtrans_order_id')) {
                $table->string('midtrans_order_id', 64)->nullable()->unique();
            }
            if (! Schema::hasColumn('pembayaran', 'snap_token')) {
                $table->string('snap_token', 100)->nullable();
            }
            if (! Schema::hasColumn('pembayaran', 'snap_redirect_url')) {
                $table->string('snap_redirect_url')->nullable();
            }
            if (! Schema::hasColumn('pembayaran', 'snap_dibuat_pada')) {
                $table->timestamp('snap_dibuat_pada')->nullable();
            }
            if (! Schema::hasColumn('pembayaran', 'midtrans_status')) {
                $table->string('midtrans_status', 30)->nullable();
            }
            if (! Schema::hasColumn('pembayaran', 'midtrans_tipe')) {
                $table->string('midtrans_tipe', 30)->nullable();
            }
            if (! Schema::hasColumn('pembayaran', 'kedaluwarsa_pada')) {
                $table->timestamp('kedaluwarsa_pada')->nullable();
            }
        });
    }

    public function down(): void
    {
        $ada = array_values(array_filter($this->kolom, fn ($k) => Schema::hasColumn('pembayaran', $k)));
        if ($ada) {
            Schema::table('pembayaran', function (Blueprint $table) use ($ada) {
                if (in_array('midtrans_order_id', $ada)) {
                    $table->dropUnique(['midtrans_order_id']);
                }
                $table->dropColumn($ada);
            });
        }
    }
};
