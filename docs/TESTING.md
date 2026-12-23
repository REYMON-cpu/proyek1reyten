# Pengujian dan bukti hasil

## Strategi pengujian MVC

| Alat | Lapisan | Tujuan |
|---|---|---|
| PHPUnit 11.5.55 | Model, Controller, Service | Logika CF, persistensi, validasi, otorisasi, alur dan kontrak HTTP mock |
| Selenium 4.55.0 | View dan E2E | Interaksi Chrome, unggah, hasil, chat dan review |
| Pytest 9.2.0 | FastAPI | Validasi API dan inferensi dengan mock serta jalur kegagalan |
| JMeter 5.6.3 | HTTP lintas lapisan | Beban request dan latency |
| Real model regression | Integrasi AI | Respons aktual dan evaluasi tingkat gambar |

## Regression 23 Desember 2026

| Suite | Hasil | Waktu |
|---|---|---|
| PHPUnit |79/79, 914 assertions|31.161 s|
| Pytest |27/27, 1 warning|7.34 s|
| Selenium |17/17|668.24 s|
| Real model |21/21 kontrak valid|lihat latency|

Total 123 automated test cases pada tiga suite pertama; bukan seluruh fitur aplikasi. PHPUnit terdiri dari isolation 6, migration 1, CF 10, controller 18, review security 11, workflow 11, service 22. Pytest 14 API + 13 inference. Selenium 17 fungsi mencakup login, akses guest, pemilihan hewan, preview, kuesioner, deteksi/tidak terdeteksi, riwayat, chat, review, pembatasan darurat dan logout. Warning Starlette terkait deprecation httpx; tidak mengubah status lulus.

## Coverage (run terpisah sebelum final regression)

| Class | Lines | Coverage |
|---|---:|---:|
| SkriningController |177/193|91.71%|
| SkriningPasienController |17/17|100%|
| SkriningLuka |50/50|100%|
| WoundDetectionService |248/277|89.53%|
| SistemPakar |57/57|100%|
| Gabungan lima class |549/594|92.42%|
| Seluruh Laravel |711/2330|30.52%|
| FastAPI main.py |122/122 statements; 28/28 branches|100%|

Coverage tidak menjamin akurasi AI, bebas bug, atau keamanan seluruh aplikasi. Final PHPUnit dijalankan tanpa coverage.

## JMeter

630/630 parent samples pada run final, termasuk smoke 9, public 156, authenticated 168, AI 234, screening workflow 63. Redirect child samples tidak dihitung ulang. Run smoke awal yang gagal konfigurasi tidak termasuk angka final. Sebelas dashboard performance (621 parent samples di luar smoke).

| Skenario | Users | Mean parent latency (ms) |
|---|---|---|
| Public |1 / 5 / 10|1254 / 4835 / 9069|
| Authenticated |1 / 5|1227 / 4864|
| AI (health + inference) |1 / 5 / 10|198 / 523 / 906|
| Screening workflow |1×1 / 1×3 / 5×1|hasil baseline lihat arsip / 1024 / 3626|

AI 10 users: throughput keseluruhan 7 request/s; inference sekitar 4.67/s. Screening 5 users: POST dengan foto mean 4760.2 ms, P95 5269 ms. APDEX AI 10 users .543, workflow 5 users .014 (T=500 ms, F=1500 ms). Error 0% bukan performa ideal. Server development lokal, akun uji bersama, fixture berulang, CPU terbatas; bukan kapasitas produksi. Bottleneck belum diprofiling.

## Real model API

21 respons valid, TP 1 TN 14 FP 0 FN 6. Mean 1412.45 ms, median 114.04 ms, P95 nearest-rank 189.58 ms, min 67.86 ms, max 27230.43 ms (request pertama). Dugaan cold start belum dipastikan. Recall 14.29%; lihat AI_MODEL.md.

## Reproduksi aman

PHPUnit: terminal terpisah, APP_ENV=testing, DB_CONNECTION=sqlite, DB_DATABASE=:memory:, DB_URL kosong, SESSION_DRIVER=array, CACHE_STORE=array, QUEUE_CONNECTION=sync, MAIL_MAILER=array. Jalankan DatabaseIsolationTest dahulu; hentikan jika gagal.

```powershell
php .\vendor\bin\phpunit --filter DatabaseIsolationTest
php .\vendor\bin\phpunit --filter "DatabaseIsolationTest|DatabaseMigrationTest|SistemPakarTest|SkriningReviewSecurityTest|SkriningControllerTest|WoundDetectionServiceTest|SkriningWorkflowTest" --testdox
```

Pytest dari ai-service dengan venv: `python -m pytest tests/test_api.py tests/test_inference.py -v`. Untuk coverage: tambah `--cov=main --cov-branch --cov-report=html`.

Selenium memerlukan database khusus gopet_selenium, akun uji pemilik/dokter, hewan ID 1, lokasi 0, dokter tersedia, private storage terpisah, Laravel 8002 dan FastAPI 8001. Gunakan Python 3.12, selenium 4.55.0, pytest 9.2.0, pytest-html 4.2.0, python-dotenv 1.2.4, Chrome. Set GOPET_OWNER_EMAIL, GOPET_DOCTOR_EMAIL, GOPET_TEST_PASSWORD melalui terminal (jangan commit password). Fixture lokal D:\GP\website-testing dan private root D:\GP\selenium-storage\private diperlukan oleh script saat ini. Jalankan `python -m pytest test_auth.py test_screening.py test_chat_review.py -v` dari testing/selenium. Setup fixture/seed belum otomatis portabel; gunakan data uji berizin dan catat perubahan.

JMeter: Java 17, JMeter 5.6.3; gunakan plans 00_smoke_test_v2, 01_public_endpoints, 02_authenticated_endpoints, 03_ai_inference, 04_screening_workflow. Gunakan scripts/run_performance.ps1 dengan parameter Plan, Users, Ramp, Loops, Samplers sesuai plan. Pastikan port 8002 dan database uji, bukan data utama; sediakan fixture JPG lokal yang sah. Jangan gunakan smoke versi awal sebagai hasil final.

Real model: dari root jalankan `ai-service/.venv/Scripts/python.exe ai-service/scripts/real_model_regression.py`. Script mengharapkan dataset D:\GP\gopet-baseline-v1\test (22 gambar sebelum pengecualian), model checksum tertentu dan API 8001. Tidak mengubah dataset. Lokasi lokal perlu disesuaikan untuk mesin lain.

## Arsip bukti lokal (jangan commit data pribadi)

D:\GP: GoPet_PHPUnit_Final_Report.zip, GoPet_Pytest_Final_Report.zip, GoPet_Selenium_Final_Report.zip, GoPet_JMeter_Final_Report.zip, GoPet_Final_Regression_20261223_190101.zip. Simpan hasil Colab terpisah. Audit sumber 23 Desember mengonfirmasi Pytest final dan ringkasan real model; angka coverage/JMeter berasal dari catatan run sebelumnya.
