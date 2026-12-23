<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skrining_luka', function (Blueprint $table) {

            $table->string('ai_status', 40)
                ->nullable();

            $table->boolean('ai_wound_detected')
                ->nullable();

            $table->decimal('ai_confidence', 6, 5)
                ->nullable();

            $table->unsignedInteger('ai_detection_count')
                ->nullable();

            $table->json('ai_detections')
                ->nullable();

            $table->json('ai_image')
                ->nullable();

            $table->string('ai_model_version', 100)
                ->nullable();

            $table->timestamp('ai_analyzed_at')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('skrining_luka', function (Blueprint $table) {

            $table->dropColumn([
                'ai_status',
                'ai_wound_detected',
                'ai_confidence',
                'ai_detection_count',
                'ai_detections',
                'ai_image',
                'ai_model_version',
                'ai_analyzed_at',
            ]);
        });
    }
};