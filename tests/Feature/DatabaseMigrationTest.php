<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseMigrationTest extends TestCase
{
    public function test_gopet_migrations_are_compatible_with_sqlite(): void
    {
        // 1. Safety guard: verifikasi isolasi database.

        $this->assertSame('testing', app()->environment());

        $this->assertSame(
            'sqlite',
            config('database.default')
        );

        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        $connection = DB::connection();

        $this->assertSame(
            'sqlite',
            $connection->getDriverName()
        );

        $this->assertSame(
            ':memory:',
            $connection->getDatabaseName()
        );

        $this->assertSame(
            'sqlite',
            $connection->getPdo()->getAttribute(
                \PDO::ATTR_DRIVER_NAME
            )
        );

        $databases = $connection->select(
            'PRAGMA database_list'
        );

        $main = collect($databases)
            ->firstWhere('name', 'main');

        $this->assertNotNull($main);
        $this->assertSame('', $main->file);

        // 2. Jalankan migration pada database sementara.

        $exitCode = Artisan::call('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
        ]);

        $this->assertSame(
            0,
            $exitCode,
            Artisan::output()
        );

        // 3. Verifikasi tabel utama GoPet.

        $tables = [
            'user',
            'hewan',
            'penyedia_jasa',
            'layanan',
            'pemesanan',
            'pembayaran',
            'chat_pesan',
            'skrining_luka',
            'skrining_review',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Tabel {$table} tidak ditemukan."
            );
        }

        // 4. Verifikasi kolom AI.

        $aiColumns = [
            'ai_status',
            'ai_wound_detected',
            'ai_confidence',
            'ai_detection_count',
            'ai_detections',
            'ai_image',
            'ai_model_version',
            'ai_analyzed_at',
        ];

        foreach ($aiColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn(
                    'skrining_luka',
                    $column
                ),
                "Kolom {$column} tidak ditemukan."
            );
        }

        // 5. Verifikasi fitur berbagi skrining.

        $this->assertTrue(
            Schema::hasColumn(
                'skrining_luka',
                'dibagikan_at'
            ),
            'Kolom dibagikan_at tidak ditemukan.'
        );

        $sharingColumn = collect(
            Schema::getColumns('skrining_luka')
        )->firstWhere('name', 'dibagikan_at');

        $this->assertNotNull($sharingColumn);
        $this->assertTrue($sharingColumn['nullable']);

        // 6. Verifikasi struktur review dokter.

        $reviewColumns = [
            'id',
            'id_skrining',
            'id_penyedia',
            'catatan',
            'reviewed_at',
        ];

        foreach ($reviewColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn(
                    'skrining_review',
                    $column
                ),
                "Kolom review {$column} tidak ditemukan."
            );
        }

        // 7. Verifikasi primary key.

        $indexes = collect(
            Schema::getIndexes('skrining_review')
        );

        $primaryKey = $indexes->contains(
            fn (array $index): bool =>
                ($index['primary'] ?? false)
                && $index['columns'] === ['id']
        );

        $this->assertTrue(
            $primaryKey,
            'Primary key review tidak ditemukan.'
        );

        // 8. Verifikasi unique constraint.
        // Satu pasangan skrining dan dokter
        // hanya boleh memiliki satu record review.

        $uniqueReview = $indexes->contains(
            fn (array $index): bool =>
                ($index['unique'] ?? false)
                && $index['columns'] === [
                    'id_skrining',
                    'id_penyedia',
                ]
        );

        $this->assertTrue(
            $uniqueReview,
            'Unique constraint review tidak ditemukan.'
        );

        // 9. Verifikasi migration yang dijalankan.

        $expectedMigrations = collect(
            glob(database_path('migrations/*.php'))
        )->map(
            fn (string $file): string =>
                pathinfo($file, PATHINFO_FILENAME)
        )->sort()->values()->all();

        $actualMigrations = DB::table('migrations')
            ->pluck('migration')
            ->sort()
            ->values()
            ->all();

        $this->assertNotEmpty($expectedMigrations);

        $this->assertSame(
            $expectedMigrations,
            $actualMigrations,
            'Daftar migration tidak sesuai.'
        );

        $this->assertContains(
            '2026_12_23_140000_create_skrining_review_table',
            $actualMigrations
        );
    }
}
