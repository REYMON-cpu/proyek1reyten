<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\SkriningLuka;
use App\Support\SistemPakar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SkriningControllerTest extends TestCase
{
    private User $pemilik;

    private string $aiUrl = 'http://127.0.0.1:8001';

    // ==========================================
    // TEST ENVIRONMENT
    // ==========================================

    protected function setUp(): void
    {
        parent::setUp();

        // Safety guard: database testing wajib terisolasi.
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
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

        $main = collect(
            $connection->select('PRAGMA database_list')
        )->firstWhere('name', 'main');

        $this->assertNotNull($main);
        $this->assertSame('', $main->file);

        // Migration hanya dijalankan pada SQLite in-memory.
        $exitCode = Artisan::call('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
        ]);

        $this->assertSame(
            0,
            $exitCode,
            Artisan::output()
        );

        // Penyimpanan dan HTTP testing.
        Storage::fake('local');
        Storage::fake('public');

        Http::preventStrayRequests();

        config([
            'wound_ai.enabled' => true,
            'wound_ai.url' => $this->aiUrl,
            'wound_ai.connect_timeout' => 3,
            'wound_ai.timeout' => 30,
            'wound_ai.max_file_size' => 5120,
            'gopet.demo' => false,
        ]);

        $this->withoutVite();

        $this->pemilik = $this->buatPemilik(
            'Pemilik Testing',
            'pemilik-test@example.com'
        );
    }

    // ==========================================
    // TEST HELPERS
    // ==========================================

    private function buatPemilik(
        string $nama,
        string $email
    ): User {
        return User::create([
            'nama' => $nama,
            'email' => $email,
            'password' => Hash::make('testing123'),
            'role' => User::ROLE_PEMILIK,
            'jenis' => User::ROLE_PEMILIK,
        ]);
    }

    private function payload(
        array $tambahan = []
    ): array {
        return array_replace([
            'aksi' => 'simpan',
            'anabul' => 'manual-kucing',
            'lokasi' => 0,
            'pola_visual' => 'luka-terbuka',
            'jawaban' => [
                'G01' => 0.8,
                'G04' => 0.6,
            ],
        ], $tambahan);
    }

    private function foto(): UploadedFile
    {
        // PNG sintetis, tidak membutuhkan ekstensi GD.
        $content = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()
            ->createWithContent('wound.png', $content);
    }

    private function detection(
        float $confidence = 0.85,
        bool $second = false
    ): array {
        $bbox = $second
            ? [
                'x1' => 0.65,
                'y1' => 0.10,
                'x2' => 0.95,
                'y2' => 0.40,
            ]
            : [
                'x1' => 0.10,
                'y1' => 0.20,
                'x2' => 0.60,
                'y2' => 0.80,
            ];

        return [
            'class_id' => 0,
            'class_name' => 'wound',
            'confidence' => $confidence,
            'bbox' => $bbox,
            'bbox_normalized' => $bbox,
        ];
    }

    private function prediction(
        array $detections
    ): array {
        return [
            'status' => 'success',
            'model_ready' => true,
            'model_version' => 'gopet-test-v1',
            'is_simulation' => false,

            'wound_detected' => count($detections) > 0,
            'detection_count' => count($detections),

            'max_confidence' => count($detections) > 0
                ? max(array_column(
                    $detections,
                    'confidence'
                ))
                : null,

            'image' => [
                'width' => 1,
                'height' => 1,
            ],

            'detections' => $detections,
        ];
    }

    private function fakePrediction(
        array $detections
    ): void {
        Http::fake([
            $this->aiUrl . '/predict' =>
                Http::response(
                    $this->prediction($detections),
                    200
                ),
        ]);
    }

    private function fakeModelNotReady(): void
    {
        Http::fake([
            $this->aiUrl . '/predict' =>
                Http::response([
                    'detail' => [
                        'status' => 'model_not_ready',
                        'model_ready' => false,
                    ],
                ], 503),
        ]);
    }

    private function simpanSkrining(
        array $tambahan = []
    ): SkriningLuka {
        $response = $this->actingAs($this->pemilik)
            ->post(
                route('skrining.simpan'),
                $this->payload($tambahan)
            );

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('skrining'));

        $skrining = SkriningLuka::query()
            ->latest('id_skrining')
            ->firstOrFail();

        $response->assertSessionHas(
            'skrining_terakhir',
            $skrining->id
        );

        return $skrining;
    }

    private function assertAiBelumTersedia(
        SkriningLuka $skrining,
        string $status
    ): void {
        $this->assertSame(
            $status,
            $skrining->ai_status
        );

        $this->assertNull($skrining->ai_wound_detected);
        $this->assertNull($skrining->ai_confidence);
        $this->assertNull($skrining->ai_detection_count);
        $this->assertNull($skrining->ai_detections);
        $this->assertNull($skrining->ai_image);
        $this->assertNull($skrining->ai_model_version);
        $this->assertNull($skrining->ai_analyzed_at);
    }

    // ==========================================
    // CT-01: HALAMAN CEK LUKA
    // ==========================================

    public function test_owner_can_open_wound_screening_page(): void
    {
        Http::fake();

        $response = $this->actingAs($this->pemilik)
            ->get(route('skrining'));

        $response->assertOk();
        $response->assertViewIs('pemilik.cek-luka');

        $response->assertViewHasAll([
            'pakar',
            'hewan',
            'lokasi',
            'dokterJs',
            'awal',
            'dimuat',
            'riwayat',
        ]);

        Http::assertNothingSent();
    }

    // ==========================================
    // CT-02: SKRINING TANPA FOTO
    // ==========================================

    public function test_screening_without_image(): void
    {
        Http::fake();

        $skrining = $this->simpanSkrining();

        $this->assertDatabaseCount('skrining_luka', 1);

        $this->assertDatabaseHas('skrining_luka', [
            'id_user' => $this->pemilik->id,
            'nama_hewan' => 'Anabul Kucing',
            'jenis_hewan' => 'Kucing',
            'ai_status' => 'no_image',
        ]);

        $this->assertNull($skrining->foto);

        $this->assertAiBelumTersedia(
            $skrining,
            'no_image'
        );

        Http::assertNothingSent();
    }

    // ==========================================
    // CT-03: PENYIMPANAN FOTO PRIVAT
    // ==========================================

    public function test_uploaded_image_is_stored_privately(): void
    {
        $this->fakeModelNotReady();

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $this->assertNotNull($skrining->foto);

        $this->assertSame(
            'wound.png',
            $skrining->foto_nama
        );

        Storage::disk('local')
            ->assertExists($skrining->foto);

        Storage::disk('public')
            ->assertMissing($skrining->foto);

        Http::assertSentCount(1);
    }

    // ==========================================
    // CT-04: MODEL BELUM SIAP
    // ==========================================

    public function test_screening_when_ai_model_is_not_ready(): void
    {
        $this->fakeModelNotReady();

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $this->assertAiBelumTersedia(
            $skrining,
            'model_not_ready'
        );

        $this->assertNotNull($skrining->hasil_kategori);
        $this->assertNotNull($skrining->cf_persen);
        $this->assertNotNull($skrining->urgensi);

        $this->assertDatabaseCount('skrining_luka', 1);

        Http::assertSentCount(1);
    }

    // ==========================================
    // CT-05: AI SERVICE OFFLINE
    // ==========================================

    public function test_screening_when_ai_service_is_offline(): void
    {
        Http::fake([
            $this->aiUrl . '/predict' =>
                Http::failedConnection(),
        ]);

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $this->assertAiBelumTersedia(
            $skrining,
            'service_unavailable'
        );

        $this->assertNotNull($skrining->hasil_kategori);

        Storage::disk('local')
            ->assertExists($skrining->foto);

        $this->assertDatabaseCount('skrining_luka', 1);
    }

    // ==========================================
    // CT-06: DETEKSI SATU LUKA
    // ==========================================

    public function test_single_wound_detection_is_persisted(): void
    {
        $this->fakePrediction([
            $this->detection(0.85),
        ]);

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $this->assertSame(
            'success',
            $skrining->ai_status
        );

        $this->assertTrue(
            $skrining->ai_wound_detected
        );

        $this->assertSame(
            1,
            $skrining->ai_detection_count
        );

        $this->assertEqualsWithDelta(
            0.85,
            (float) $skrining->ai_confidence,
            0.00001
        );

        $this->assertCount(
            1,
            $skrining->ai_detections
        );

        $this->assertSame(
            'wound',
            $skrining->ai_detections[0]['class_name']
        );

        $this->assertEquals(
            $this->detection(0.85)['bbox_normalized'],
            $skrining->ai_detections[0]['bbox_normalized']
        );

        $this->assertSame(
            'gopet-test-v1',
            $skrining->ai_model_version
        );

        $this->assertNotNull(
            $skrining->ai_analyzed_at
        );

        $this->assertEquals([
            'width' => 1,
            'height' => 1,
        ], $skrining->ai_image);

        Http::assertSentCount(1);
    }

    // ==========================================
    // CT-07: DETEKSI BEBERAPA LUKA
    // ==========================================

    public function test_multiple_wound_detections_are_persisted(): void
    {
        $detections = [
            $this->detection(0.95),
            $this->detection(0.65, true),
        ];

        $this->fakePrediction($detections);

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $this->assertSame(
            'success',
            $skrining->ai_status
        );

        $this->assertTrue(
            $skrining->ai_wound_detected
        );

        $this->assertSame(
            2,
            $skrining->ai_detection_count
        );

        $this->assertCount(
            2,
            $skrining->ai_detections
        );

        $this->assertEqualsWithDelta(
            0.95,
            (float) $skrining->ai_confidence,
            0.00001
        );

        $this->assertEquals(
            $detections,
            $skrining->ai_detections
        );

        Http::assertSentCount(1);
    }

    // ==========================================
    // CT-08: TIDAK ADA LUKA TERDETEKSI
    // ==========================================

    public function test_no_detection_does_not_replace_expert_system(): void
    {
        $this->fakePrediction([]);

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $this->assertSame(
            'success',
            $skrining->ai_status
        );

        $this->assertFalse(
            $skrining->ai_wound_detected
        );

        $this->assertSame(
            0,
            $skrining->ai_detection_count
        );

        $this->assertNull(
            $skrining->ai_confidence
        );

        $this->assertSame(
            [],
            $skrining->ai_detections
        );

        $hasil = SistemPakar::hitung(
            'luka-terbuka',
            [
                'G01' => 0.8,
                'G04' => 0.6,
            ]
        );

        $this->assertSame(
            $hasil['utama']['id'],
            $skrining->hasil_kategori
        );

        $this->assertEquals(
            $hasil['utama']['persen'],
            $skrining->cf_persen
        );

        $this->assertSame(
            $hasil['urgensi'],
            $skrining->urgensi
        );

        Http::assertSentCount(1);
    }

    // ==========================================
    // CT-09: FORMAT FOTO TIDAK VALID
    // ==========================================

    public function test_invalid_image_format_is_rejected(): void
    {
        Http::fake();

        $file = UploadedFile::fake()
            ->createWithContent(
                'document.txt',
                'This is not an image.'
            );

        $response = $this->actingAs($this->pemilik)
            ->post(
                route('skrining.simpan'),
                $this->payload([
                    'foto' => $file,
                ])
            );

        $response->assertSessionHasErrors('foto');

        $this->assertDatabaseCount(
            'skrining_luka',
            0
        );

        Http::assertNothingSent();
    }

    // ==========================================
    // CT-10: MANIPULASI HASIL DARI BROWSER
    // ==========================================

    public function test_browser_cannot_manipulate_ai_or_cf_results(): void
    {
        $this->fakePrediction([
            $this->detection(0.85),
        ]);

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),

            // Nilai manipulasi dari browser.
            'ai_status' => 'fake',
            'ai_wound_detected' => false,
            'ai_confidence' => 0.01,
            'ai_detection_count' => 99,
            'ai_detections' => [],
            'ai_model_version' => 'fake-model',

            'cf_persen' => 999,
            'hasil_kategori' => 'fake-category',
            'urgensi' => 'fake-urgency',
        ]);

        $this->assertSame(
            'success',
            $skrining->ai_status
        );

        $this->assertTrue(
            $skrining->ai_wound_detected
        );

        $this->assertSame(
            1,
            $skrining->ai_detection_count
        );

        $this->assertEqualsWithDelta(
            0.85,
            (float) $skrining->ai_confidence,
            0.00001
        );

        $this->assertSame(
            'gopet-test-v1',
            $skrining->ai_model_version
        );

        $hasil = SistemPakar::hitung(
            'luka-terbuka',
            [
                'G01' => 0.8,
                'G04' => 0.6,
            ]
        );

        $this->assertEquals(
            $hasil['utama']['persen'],
            $skrining->cf_persen
        );

        $this->assertSame(
            $hasil['utama']['id'],
            $skrining->hasil_kategori
        );

        $this->assertSame(
            $hasil['urgensi'],
            $skrining->urgensi
        );
    }

    // ==========================================
    // CT-11: PEMILIK MENGAKSES FOTO
    // ==========================================

    public function test_owner_can_access_private_image(): void
    {
        $this->fakeModelNotReady();

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $response = $this->actingAs($this->pemilik)
            ->get(route('skrining.foto', [
                'skrining' => $skrining->id,
            ]));

        $response->assertOk();

        $response->assertHeader(
            'X-Content-Type-Options',
            'nosniff'
        );

        $this->assertStringContainsString(
            'no-store',
            (string) $response->headers->get(
                'Cache-Control'
            )
        );

        $this->assertStringContainsString(
            'private',
            (string) $response->headers->get(
                'Cache-Control'
            )
        );

        $this->assertSame(
            Storage::disk('local')->get($skrining->foto),
            $response->streamedContent()
        );
    }

    // ==========================================
    // CT-12: PENGGUNA LAIN MENGAKSES FOTO
    // ==========================================

    public function test_other_owner_cannot_access_private_image(): void
    {
        $this->fakeModelNotReady();

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $penggunaLain = $this->buatPemilik(
            'Pengguna Lain',
            'other@example.com'
        );

        $this->actingAs($penggunaLain)
            ->get(route('skrining.foto', [
                'skrining' => $skrining->id,
            ]))
            ->assertNotFound();

        Storage::disk('local')
            ->assertExists($skrining->foto);
    }

    // ==========================================
    // CT-13: PENGHAPUSAN SKRINING
    // ==========================================

    public function test_owner_can_delete_screening_and_image(): void
    {
        $this->fakeModelNotReady();

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $path = $skrining->foto;

        $this->actingAs($this->pemilik)
            ->delete(route('skrining.hapus', [
                'skrining' => $skrining->id,
            ]))
            ->assertRedirect(route('skrining'));

        $this->assertDatabaseMissing(
            'skrining_luka',
            [
                'id_skrining' => $skrining->id,
            ]
        );

        Storage::disk('local')
            ->assertMissing($path);
    }

    // ==========================================
    // CT-14: AKSES TANPA LOGIN
    // ==========================================

    public function test_guest_cannot_access_screening(): void
    {
        Http::fake();

        $this->get(route('skrining'))
            ->assertRedirect(route('login'));

        $this->post(
            route('skrining.simpan'),
            $this->payload()
        )->assertRedirect(route('login'));

        $this->assertDatabaseCount(
            'skrining_luka',
            0
        );

        Http::assertNothingSent();
    }

    // ==========================================
    // CT-15: FOTO MELEBIHI 5 MB
    // ==========================================

    public function test_oversized_image_is_rejected(): void
    {
        Http::fake();

        $response = $this->actingAs($this->pemilik)
            ->post(
                route('skrining.simpan'),
                $this->payload([
                    'foto' => $this->foto()->size(5121),
                ])
            );

        $response->assertSessionHasErrors('foto');

        $this->assertDatabaseCount(
            'skrining_luka',
            0
        );

        Http::assertNothingSent();
    }

    // ==========================================
    // CT-16: PENGHAPUSAN OLEH PENGGUNA LAIN
    // ==========================================

    public function test_other_owner_cannot_delete_screening(): void
    {
        $this->fakeModelNotReady();

        $skrining = $this->simpanSkrining([
            'foto' => $this->foto(),
        ]);

        $penggunaLain = $this->buatPemilik(
            'Pengguna Lain',
            'other-delete@example.com'
        );

        $this->actingAs($penggunaLain)
            ->delete(route('skrining.hapus', [
                'skrining' => $skrining->id,
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas(
            'skrining_luka',
            [
                'id_skrining' => $skrining->id,
            ]
        );

        Storage::disk('local')
            ->assertExists($skrining->foto);
    }

    // ==========================================
    // CT-17: LOKASI TIDAK VALID
    // ==========================================

    public function test_invalid_location_is_rejected(): void
    {
        Http::fake();

        $response = $this->actingAs($this->pemilik)
            ->post(
                route('skrining.simpan'),
                $this->payload([
                    'lokasi' => 9999,
                ])
            );

        $response->assertSessionHasErrors('lokasi');

        $this->assertDatabaseCount(
            'skrining_luka',
            0
        );

        Http::assertNothingSent();
    }

    // ==========================================
    // CT-18: PROFIL HEWAN TIDAK DITEMUKAN
    // ==========================================

    public function test_nonexistent_animal_is_rejected(): void
    {
        Http::fake();

        $response = $this->actingAs($this->pemilik)
            ->post(
                route('skrining.simpan'),
                $this->payload([
                    'anabul' => '999999',
                ])
            );

        $response->assertSessionHasErrors('anabul');

        $this->assertDatabaseCount(
            'skrining_luka',
            0
        );

        Http::assertNothingSent();
    }
}
