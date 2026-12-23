
from pathlib import Path
from time import perf_counter

import torch
from ultralytics import YOLO

BASE_DIR = Path(__file__).resolve().parent.parent

MODEL_PATH = BASE_DIR / "models" / "yolov8n.pt"
IMAGE_PATH = BASE_DIR / "tests" / "sample.jpg"
OUTPUT_DIR = BASE_DIR / "runs" / "image_test"

torch.set_num_threads(4)

print("=" * 50)
print("GOPET AI - REAL IMAGE TEST")
print("=" * 50)

# Validasi file
if not MODEL_PATH.is_file():
    raise FileNotFoundError("Model tidak ditemukan")

if not IMAGE_PATH.is_file():
    raise FileNotFoundError("Foto sample.jpg tidak ditemukan")

# Memuat model YOLO
model = YOLO(str(MODEL_PATH))

print("Model berhasil dimuat")
print("Memproses gambar:", IMAGE_PATH.name)

start = perf_counter()

# Menjalankan deteksi
results = model.predict(
    source=str(IMAGE_PATH),
    device="cpu",
    imgsz=640,
    conf=0.25,
    save=False,
    verbose=True
)

duration = perf_counter() - start

result = results[0]

print("\nHASIL DETEKSI")
print("Jumlah objek:", len(result.boxes))

# Menampilkan detail hasil deteksi
for index, box in enumerate(result.boxes, start=1):

    class_id = int(box.cls.item())
    class_name = model.names[class_id]
    confidence = float(box.conf.item())

    x1, y1, x2, y2 = box.xyxy[0].tolist()

    print(f"\nObjek {index}")
    print(f"Kategori: {class_name}")
    print(f"Confidence: {confidence * 100:.2f}%")
    print(f"Bounding box: {x1:.1f}, {y1:.1f}, {x2:.1f}, {y2:.1f}")

# Menyimpan gambar hasil deteksi
OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

output_path = OUTPUT_DIR / "result.jpg"

result.save(filename=str(output_path))

print(f"\nWaktu proses: {duration:.2f} detik")
print("Hasil disimpan di:", output_path)
print("Pengujian selesai!")
