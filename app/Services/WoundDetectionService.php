<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WoundDetectionService
{
    /**
     * HTTP client untuk komunikasi dengan FastAPI.
     */
    private function client()
    {
        $client = Http::baseUrl(
            rtrim(config('wound_ai.url'), '/')
        )
            ->acceptJson()
            ->connectTimeout(
                config('wound_ai.connect_timeout', 3)
            )
            ->timeout(
                config('wound_ai.timeout', 30)
            );

        $socket = config('wound_ai.socket');

        if (is_string($socket) && $socket !== '') {
            $client->withOptions([
                'curl' => [
                    CURLOPT_UNIX_SOCKET_PATH => $socket,
                ],
            ]);
        }

        return $client;
    }

    /**
     * Pemeriksaan kesiapan AI Service.
     */
    public function health(): array
    {
        if (! config('wound_ai.enabled')) {
            return $this->unavailable(
                'disabled',
                'Fitur analisis AI sedang dinonaktifkan.'
            );
        }

        try {
            $response = $this->client()
                ->get('/health');

            if (! $response->successful()) {
                return $this->unavailable(
                    'service_error',
                    'AI Service mengalami gangguan.'
                );
            }

            $data = $response->json();

            if (
                ! is_array($data)
                || ($data['service'] ?? null) !== 'gopet-ai'
                || ($data['status'] ?? null) !== 'running'
                || ! is_bool($data['model_ready'] ?? null)
            ) {
                return $this->unavailable(
                    'invalid_response',
                    'Respons AI Service tidak valid.'
                );
            }

            $ready = $data['model_ready'];

            return [
                'status' => $ready
                    ? 'ready'
                    : 'model_not_ready',

                'service_available' => true,

                'model_ready' => $ready,

                'model_version' =>
                    $data['model_version'] ?? null,

                'message' => $ready
                    ? 'AI Service siap digunakan.'
                    : 'Model deteksi luka belum tersedia.',
            ];

        } catch (ConnectionException $exception) {

            return $this->unavailable(
                'service_unavailable',
                'AI Service tidak dapat dihubungi.'
            );

        } catch (Throwable $exception) {

            Log::warning(
                'GoPet AI health check failed',
                [
                    'exception' => get_class($exception),
                ]
            );

            return $this->unavailable(
                'service_error',
                'Pemeriksaan AI Service gagal.'
            );
        }
    }

    /**
     * Mengirim gambar ke FastAPI untuk dianalisis.
     */
    public function predict(UploadedFile $file): array
    {
        if (! config('wound_ai.enabled')) {
            return $this->unavailable(
                'disabled',
                'Fitur analisis AI sedang dinonaktifkan.'
            );
        }

        $stream = null;

        try {
            $allowedMimeTypes = [
                'image/jpeg',
                'image/png',
                'image/webp',
            ];

            if (
                ! $file->isValid()
                || ! in_array(
                    $file->getMimeType(),
                    $allowedMimeTypes,
                    true
                )
            ) {
                return $this->unavailable(
                    'invalid_image',
                    'Format gambar tidak didukung.'
                );
            }

            $maxBytes = config(
                'wound_ai.max_file_size',
                5120
            ) * 1024;

            if (
                $file->getSize() <= 0
                || $file->getSize() > $maxBytes
            ) {
                return $this->unavailable(
                    'invalid_image',
                    'Ukuran gambar tidak valid.'
                );
            }

            $stream = fopen(
                $file->getPathname(),
                'rb'
            );

            if ($stream === false) {
                return $this->unavailable(
                    'invalid_image',
                    'Gambar tidak dapat dibaca.'
                );
            }

            $response = $this->client()
                ->attach(
                    'file',
                    $stream,
                    'wound-image.' .
                        $file->guessExtension(),
                    [
                        'Content-Type' =>
                            $file->getMimeType(),
                    ]
                )
                ->post('/predict');

            $data = $response->json();

            if (
                $response->status() === 503
                && data_get($data, 'detail.status')
                    === 'model_not_ready'
            ) {
                return $this->unavailable(
                    'model_not_ready',
                    'Model AI belum tersedia. '
                    .'Silakan lanjutkan skrining manual.',
                    true
                );
            }

            if (in_array(
                $response->status(),
                [400, 413, 415, 422],
                true
            )) {
                return $this->unavailable(
                    'invalid_image',
                    'Gambar tidak dapat diproses oleh AI.',
                    true
                );
            }

            if (! $response->successful()) {
                return $this->unavailable(
                    'service_error',
                    'Analisis AI mengalami gangguan.'
                );
            }

            if (
                ! is_array($data)
                || ! $this->validPrediction($data)
            ) {
                return $this->unavailable(
                    'invalid_response',
                    'Hasil analisis AI tidak valid.'
                );
            }

            $detected = $data['wound_detected'];

            return [
                'status' => 'success',

                'service_available' => true,

                'model_ready' => true,

                'model_version' =>
                    $data['model_version'],

                'is_simulation' => false,

                'wound_detected' => $detected,

                'detection_count' =>
                    $data['detection_count'],

                'max_confidence' =>
                    $data['max_confidence'],

                'image' => $data['image'],

                'detections' => $data['detections'],

                'message' => $detected
                    ? 'AI mendeteksi area yang berpotensi luka.'
                    : 'AI tidak mendeteksi area luka.',

                'disclaimer' =>
                    'Hasil AI bukan diagnosis dokter hewan. '
                    .'Tidak adanya deteksi tidak menjamin '
                    .'hewan dalam kondisi sehat.',
            ];

        } catch (ConnectionException $exception) {

            return $this->unavailable(
                'service_unavailable',
                'AI Service tidak dapat dihubungi. '
                .'Silakan lanjutkan skrining manual.'
            );

        } catch (Throwable $exception) {

            Log::warning(
                'GoPet AI prediction failed',
                [
                    'exception' => get_class($exception),
                ]
            );

            return $this->unavailable(
                'service_error',
                'Analisis AI gagal dilakukan.'
            );

        } finally {

            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * Validasi kontrak respons FastAPI.
     */
    private function validPrediction(array $data): bool
    {
        if (
            ($data['status'] ?? null) !== 'success'
            || ($data['model_ready'] ?? null) !== true
            || ($data['is_simulation'] ?? null) !== false
            || ! is_string($data['model_version'] ?? null)
            || ! is_bool($data['wound_detected'] ?? null)
            || ! is_int($data['detection_count'] ?? null)
            || ! is_array($data['detections'] ?? null)
            || ! array_key_exists('max_confidence', $data)
        ) {
            return false;
        }

        $width = data_get($data, 'image.width');
        $height = data_get($data, 'image.height');

        if (
            ! is_int($width)
            || ! is_int($height)
            || $width <= 0
            || $height <= 0
        ) {
            return false;
        }

        $detections = $data['detections'];
        $count = count($detections);

        if (
            $data['detection_count'] !== $count
            || $data['wound_detected'] !== ($count > 0)
        ) {
            return false;
        }

        $scores = [];

        foreach ($detections as $detection) {

            if (
                ! is_array($detection)
                || ($detection['class_id'] ?? null) !== 0
                || ($detection['class_name'] ?? null)
                    !== 'wound'
                || ! $this->validNumber(
                    $detection['confidence'] ?? null,
                    0,
                    1
                )
            ) {
                return false;
            }

            $scores[] = $detection['confidence'];

            $box = $detection['bbox_normalized'] ?? null;

            $pixelBox = $detection['bbox'] ?? null;

            if (
                ! $this->validBox($box, 1, 1)
                || ! $this->validBox(
                    $pixelBox,
                    $width,
                    $height
                )
            ) {
                return false;
            }
        }

        if ($count === 0) {
            return $data['max_confidence'] === null;
        }

        return $this->validNumber(
            $data['max_confidence'],
            0,
            1
        ) && abs(
            $data['max_confidence'] - max($scores)
        ) < 0.0001;
    }

    private function validNumber(
        mixed $value,
        float $min,
        float $max
    ): bool {
        return (
            is_int($value) || is_float($value)
        )
            && is_finite((float) $value)
            && $value >= $min
            && $value <= $max;
    }

    private function validBox(
        mixed $box,
        float $width,
        float $height
    ): bool {
        if (! is_array($box)) {
            return false;
        }

        foreach (['x1', 'x2'] as $key) {
            if (! $this->validNumber(
                $box[$key] ?? null,
                0,
                $width
            )) {
                return false;
            }
        }

        foreach (['y1', 'y2'] as $key) {
            if (! $this->validNumber(
                $box[$key] ?? null,
                0,
                $height
            )) {
                return false;
            }
        }

        return $box['x2'] > $box['x1']
            && $box['y2'] > $box['y1'];
    }

    /**
     * Respons fallback ketika AI tidak tersedia.
     * Tidak menyatakan hewan sehat atau terluka.
     */
    private function unavailable(
        string $status,
        string $message,
        bool $serviceAvailable = false
    ): array {
        return [
            'status' => $status,

            'service_available' => $serviceAvailable,

            'model_ready' => false,

            'model_version' => null,

            'is_simulation' => false,

            'wound_detected' => null,

            'detection_count' => null,

            'max_confidence' => null,

            'image' => null,

            'detections' => [],

            'message' => $message,

            'disclaimer' =>
                'Lanjutkan skrining gejala dan '
                .'konsultasikan dengan dokter hewan.',
        ];
    }
}
