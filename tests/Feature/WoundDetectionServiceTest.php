<?php

namespace Tests\Feature;

use App\Services\WoundDetectionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WoundDetectionServiceTest extends TestCase
{
    private WoundDetectionService $service;

    private string $url = 'http://127.0.0.1:8001';

    protected function setUp(): void
    {
        parent::setUp();

        // Pastikan pengujian tidak menggunakan database utama.
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        config([
            'wound_ai.enabled' => true,
            'wound_ai.url' => $this->url,
            'wound_ai.connect_timeout' => 3,
            'wound_ai.timeout' => 30,
            'wound_ai.max_file_size' => 5120,
        ]);

        // Mencegah request HTTP sungguhan selama testing.
        Http::preventStrayRequests();

        $this->service = app(
            WoundDetectionService::class
        );
    }

    // ==========================================
    // TEST HELPERS
    // ==========================================

    private function image(): UploadedFile
    {
        // PNG sintetis tanpa membutuhkan ekstensi GD.
        $content = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()
            ->createWithContent('wound.png', $content);
    }

    private function detection(
        float $confidence = 0.85
    ): array {
        return [
            'class_id' => 0,
            'class_name' => 'wound',
            'confidence' => $confidence,

            'bbox' => [
                'x1' => 10.0,
                'y1' => 20.0,
                'x2' => 60.0,
                'y2' => 80.0,
            ],

            'bbox_normalized' => [
                'x1' => 0.1,
                'y1' => 0.2,
                'x2' => 0.6,
                'y2' => 0.8,
            ],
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
                'width' => 100,
                'height' => 100,
            ],

            'detections' => $detections,
        ];
    }

    private function fakePrediction(
        array $data,
        int $status = 200
    ): void {
        Http::fake([
            $this->url . '/predict' =>
                Http::response($data, $status),
        ]);
    }

    private function fakeHealth(
        array $data,
        int $status = 200
    ): void {
        Http::fake([
            $this->url . '/health' =>
                Http::response($data, $status),
        ]);
    }

    // ==========================================
    // HEALTH CHECK TESTING
    // ==========================================

    public function test_health_when_ai_disabled(): void
    {
        config(['wound_ai.enabled' => false]);

        Http::fake();

        $result = $this->service->health();

        $this->assertSame(
            'disabled',
            $result['status']
        );

        $this->assertFalse($result['model_ready']);

        Http::assertNothingSent();
    }

    public function test_health_when_model_ready(): void
    {
        $this->fakeHealth([
            'service' => 'gopet-ai',
            'status' => 'running',
            'model_ready' => true,
            'model_version' => 'gopet-test-v1',
        ]);

        $result = $this->service->health();

        $this->assertSame('ready', $result['status']);
        $this->assertTrue($result['service_available']);
        $this->assertTrue($result['model_ready']);

        $this->assertSame(
            'gopet-test-v1',
            $result['model_version']
        );

        Http::assertSentCount(1);
    }

    public function test_health_when_model_not_ready(): void
    {
        $this->fakeHealth([
            'service' => 'gopet-ai',
            'status' => 'running',
            'model_ready' => false,
            'model_version' => null,
        ]);

        $result = $this->service->health();

        $this->assertSame(
            'model_not_ready',
            $result['status']
        );

        $this->assertTrue($result['service_available']);
        $this->assertFalse($result['model_ready']);
        $this->assertNull($result['model_version']);
    }

    public function test_health_connection_failure(): void
    {
        Http::fake([
            $this->url . '/health' =>
                Http::failedConnection(),
        ]);

        $result = $this->service->health();

        $this->assertSame(
            'service_unavailable',
            $result['status']
        );

        $this->assertFalse($result['service_available']);
    }

    public function test_health_server_error(): void
    {
        $this->fakeHealth([], 500);

        $result = $this->service->health();

        $this->assertSame(
            'service_error',
            $result['status']
        );
    }

    public function test_health_invalid_response(): void
    {
        $this->fakeHealth([
            'service' => 'unknown-service',
            'status' => 'running',
            'model_ready' => true,
        ]);

        $result = $this->service->health();

        $this->assertSame(
            'invalid_response',
            $result['status']
        );
    }

    // ==========================================
    // PREDICTION AVAILABILITY TESTING
    // ==========================================

    public function test_prediction_when_ai_disabled(): void
    {
        config(['wound_ai.enabled' => false]);

        Http::fake();

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'disabled',
            $result['status']
        );

        $this->assertNull($result['wound_detected']);

        Http::assertNothingSent();
    }

    public function test_prediction_model_not_ready(): void
    {
        $this->fakePrediction([
            'detail' => [
                'status' => 'model_not_ready',
                'model_ready' => false,
            ],
        ], 503);

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'model_not_ready',
            $result['status']
        );

        $this->assertTrue($result['service_available']);
        $this->assertFalse($result['model_ready']);
        $this->assertNull($result['wound_detected']);
        $this->assertNull($result['max_confidence']);
        $this->assertSame([], $result['detections']);

        Http::assertSentCount(1);
    }

    public function test_prediction_connection_failure(): void
    {
        Http::fake([
            $this->url . '/predict' =>
                Http::failedConnection(),
        ]);

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'service_unavailable',
            $result['status']
        );

        $this->assertNull($result['wound_detected']);
    }

    public function test_prediction_server_error(): void
    {
        $this->fakePrediction([], 500);

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'service_error',
            $result['status']
        );
    }

    // ==========================================
    // FILE VALIDATION TESTING
    // ==========================================

    public function test_rejects_invalid_file_type(): void
    {
        Http::fake();

        $file = UploadedFile::fake()
            ->createWithContent(
                'document.txt',
                'This is not an image'
            );

        $result = $this->service->predict($file);

        $this->assertSame(
            'invalid_image',
            $result['status']
        );

        Http::assertNothingSent();
    }

    public function test_rejects_oversized_image(): void
    {
        Http::fake();

        $file = $this->image()->size(5121);

        $result = $this->service->predict($file);

        $this->assertSame(
            'invalid_image',
            $result['status']
        );

        Http::assertNothingSent();
    }

    public function test_handles_api_image_rejection(): void
    {
        $this->fakePrediction([
            'detail' => 'Invalid image',
        ], 422);

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'invalid_image',
            $result['status']
        );
    }

    // ==========================================
    // SUCCESSFUL PREDICTION TESTING
    // ==========================================

    public function test_single_wound_detection(): void
    {
        $this->fakePrediction(
            $this->prediction([
                $this->detection(0.85),
            ])
        );

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame('success', $result['status']);
        $this->assertTrue($result['model_ready']);
        $this->assertTrue($result['wound_detected']);
        $this->assertFalse($result['is_simulation']);
        $this->assertSame(1, $result['detection_count']);

        $this->assertEqualsWithDelta(
            0.85,
            $result['max_confidence'],
            0.0001
        );

        $this->assertSame(
            'wound',
            $result['detections'][0]['class_name']
        );

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url()
                    === $this->url . '/predict';
        });
    }

    public function test_multiple_wound_detections(): void
    {
        $this->fakePrediction(
            $this->prediction([
                $this->detection(0.95),
                $this->detection(0.65),
            ])
        );

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame('success', $result['status']);
        $this->assertSame(2, $result['detection_count']);

        $this->assertEqualsWithDelta(
            0.95,
            $result['max_confidence'],
            0.0001
        );
    }

    public function test_no_wound_detected(): void
    {
        $this->fakePrediction(
            $this->prediction([])
        );

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame('success', $result['status']);
        $this->assertFalse($result['wound_detected']);
        $this->assertSame(0, $result['detection_count']);
        $this->assertNull($result['max_confidence']);
        $this->assertSame([], $result['detections']);

        $this->assertStringContainsString(
            'tidak menjamin',
            $result['disclaimer']
        );
    }

    // ==========================================
    // RESPONSE VALIDATION TESTING
    // ==========================================

    public function test_rejects_invalid_response(): void
    {
        $this->fakePrediction([
            'status' => 'unknown',
        ]);

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'invalid_response',
            $result['status']
        );
    }

    public function test_rejects_invalid_bounding_box(): void
    {
        $detection = $this->detection();

        $detection['bbox_normalized']['x2'] = 1.5;

        $this->fakePrediction(
            $this->prediction([$detection])
        );

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'invalid_response',
            $result['status']
        );
    }

    public function test_rejects_invalid_confidence(): void
    {
        $this->fakePrediction(
            $this->prediction([
                $this->detection(1.5),
            ])
        );

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'invalid_response',
            $result['status']
        );
    }

    public function test_rejects_simulated_prediction(): void
    {
        $data = $this->prediction([
            $this->detection(),
        ]);

        $data['is_simulation'] = true;

        $this->fakePrediction($data);

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'invalid_response',
            $result['status']
        );

        $this->assertNull($result['wound_detected']);
    }

    public function test_rejects_inconsistent_detection_count(): void
    {
        $data = $this->prediction([
            $this->detection(),
        ]);

        $data['detection_count'] = 5;

        $this->fakePrediction($data);

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'invalid_response',
            $result['status']
        );
    }

    public function test_rejects_inconsistent_max_confidence(): void
    {
        $data = $this->prediction([
            $this->detection(0.85),
        ]);

        $data['max_confidence'] = 0.30;

        $this->fakePrediction($data);

        $result = $this->service->predict(
            $this->image()
        );

        $this->assertSame(
            'invalid_response',
            $result['status']
        );
    }
}
