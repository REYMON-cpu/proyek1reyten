# Instalasi lokal Windows

## Prasyarat

PHP 8.2+ (diuji 8.2.12), Composer, MariaDB/MySQL, Node.js yang kompatibel Vite 7 (disarankan 22.12+ atau versi kompatibel lebih baru), npm, Python 3.12.10, koneksi untuk dependency. Aktifkan PDO mysql dan sqlite untuk testing. GPU tidak diperlukan untuk inference.

## Laravel

Dari root repository:

```powershell
composer install
npm ci
if (!(Test-Path .env)) { Copy-Item .env.example .env; php artisan key:generate }
```

Buat database kosong khusus instalasi baru atau backup database lama terlebih dahulu. Isi `.env` secara lokal: APP_URL=http://127.0.0.1:8000, DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306, DB_DATABASE sesuai database, DB_USERNAME dan DB_PASSWORD sesuai mesin. Jangan menimpa APP_KEY yang sudah digunakan. Gunakan GOPET_DEMO=false; isi kunci Midtrans sandbox hanya bila diperlukan, MIDTRANS_IS_PRODUCTION=false. Mode tanpa kunci dapat berupa simulasi pembayaran (fitur lama), bukan transaksi nyata.

```dotenv
WOUND_AI_ENABLED=true
WOUND_AI_URL=http://127.0.0.1:8001
WOUND_AI_CONNECT_TIMEOUT=3
WOUND_AI_TIMEOUT=30
```

Disk privat default storage/app/private; GOPET_PRIVATE_STORAGE_ROOT opsional untuk isolasi. Jangan tautkan folder privat ke public.

```powershell
php artisan config:clear
php artisan migrate:status
php artisan migrate
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Jalankan migrate hanya setelah memeriksa target DB dan backup. Jangan migrate:fresh/reset pada database berisi data. Seeder lama belum diuji ulang pada instalasi bersih; jika perlu gunakan database kosong dan tinjau seeder dahulu. Akun demo lama harus diganti passwordnya. Panduan CARA-PASANG.md merupakan referensi platform sebelumnya.

## AI Service

Ikuti [AI Service README](../ai-service/README.md). Model tidak masuk Git; salin bobot tepercaya secara terpisah setelah pemeriksaan hak distribusi. Jika model tidak ada, API melaporkan model_not_ready dan skrining manual tetap dapat digunakan.

## Verifikasi

```powershell
Invoke-RestMethod http://127.0.0.1:8001/health
(Invoke-WebRequest http://127.0.0.1:8000/ -UseBasicParsing).StatusCode
php artisan migrate:status
```

Target model_ready true, model_version wound-yolov8n-v3-experimental, HTTP 200 dan seluruh migrasi Ran. Jika MySQL menolak koneksi, aktifkan MySQL dan periksa port 3306. Jika AI tidak tersedia, periksa port 8001 dan checksum. Request pertama dapat lambat; timeout Laravel 30 detik, jangan menyembunyikan kegagalan.

## Lingkup deployment

Panduan ini untuk lokal akademik, bukan production. Instalasi bersih pada mesin lain belum diuji end-to-end. Untuk produksi diperlukan autentikasi internal AI, TLS, server aplikasi yang sesuai, monitoring, kebijakan privasi, pengujian kapasitas, validasi klinis dan peninjauan lisensi. Jangan mengekspos port 8001 ke internet.
