# GoPet AI Service

FastAPI 0.165.2, Ultralytics 8.4.230, PyTorch CPU 2.15.0+cpu, Python 3.12.10. Model satu kelas `wound`, input 640, threshold .25, CPU 2 thread. Service version 0.1.0.

## Setup Windows

```powershell
cd ai-service
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install --upgrade pip
python -m pip install torch==2.15.0+cpu torchvision==0.29.2+cpu --index-url https://download.pytorch.org/whl/cpu
python -m pip install -r requirements.txt --extra-index-url https://download.pytorch.org/whl/cpu
python -m pip check
```

requirements.txt adalah snapshot environment yang diuji; ketersediaan semua versi pada mesin lain belum diverifikasi. Jangan mengganti versi diam-diam jika instalasi gagal. Salin bobot tepercaya ke models/best.pt; cek SHA256 sesuai model_metadata.json. Bobot tidak disertakan dalam Git maupun paket dokumentasi.

```powershell
$env:OMP_NUM_THREADS="2"
$env:MKL_NUM_THREADS="2"
python -m uvicorn main:app --host 127.0.0.1 --port 8001
```

## API

GET /, GET /health, GET /docs, POST /predict (multipart field `file`). JPEG, PNG, WEBP, maksimal 5 MiB dan 20 juta piksel. Contoh dengan foto uji berizin:

```powershell
curl.exe -F "file=@sample.jpg" http://127.0.0.1:8001/predict
```

Respons sukses: status, model_ready, model_version, is_simulation=false, image.width/height, wound_detected, detection_count, max_confidence (null bila kosong), detections (class_id, class_name, confidence, bbox dan bbox_normalized x1/y1/x2/y2), message, disclaimer. Status 400 kosong, 413 ukuran/resolusi, 415 format, 422 gambar rusak/field hilang, 503 model belum siap, 500 kegagalan analisis. Tidak ada prediksi simulasi. Model tidak tersedia tidak sama dengan tidak terdeteksi.

## Pengujian

`python -m pytest tests/test_api.py tests/test_inference.py -v` — 27 lulus pada final regression. Lihat ../docs/TESTING.md dan ../docs/AI_MODEL.md untuk hasil, batasan dan reproduksi real model. Jangan mengekspos service tanpa kontrol akses. Bukan diagnosis veteriner.
