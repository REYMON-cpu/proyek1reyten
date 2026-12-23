<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('skrining_luka', function (Blueprint $table) { $table->timestamp('dibagikan_at')->nullable(); });
        Schema::create('skrining_review', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_skrining');
            $table->unsignedBigInteger('id_penyedia');
            $table->text('catatan');
            $table->timestamp('reviewed_at');
            $table->unique(['id_skrining','id_penyedia']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('skrining_review');
        Schema::table('skrining_luka', function (Blueprint $table) { $table->dropColumn('dibagikan_at'); });
    }
};
