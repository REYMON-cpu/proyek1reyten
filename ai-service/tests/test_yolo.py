
from pathlib import Path
from time import perf_counter

import torch
from ultralytics import YOLO
from PIL import Image

BASE_DIR = Path(__file__).resolve().parent.parent
MODEL_PATH = BASE_DIR / "models" / "yolov8n.pt"

print("=" * 50)
print("GOPET AI - YOLOV8N TEST")
print("=" * 50)

print("PyTorch:", torch.__version__)
print("CUDA tersedia:", torch.cuda.is_available())
print("Device: CPU")

# Konfigurasi penggunaan CPU
torch.set_num_threads(4)

# Memastikan file model tersedia
if not MODEL_PATH.is_file():
    raise FileNotFoundError(f"Model tidak ditemukan: {MODEL_PATH}")

# Memuat model YOLO
model = YOLO(str(MODEL_PATH))

print("Model berhasil dimuat")

# Membuat gambar sintetis untuk pengujian
image = Image.new("RGB", (640, 640), color="white")

# Memulai pengukuran waktu
start = perf_counter()

# Menjalankan deteksi objek
results = model.predict(
    source=image,
    device="cpu",
    imgsz=640,
    conf=0.25,
    verbose=True,
    save=False
)

duration = perf_counter() - start

# Menampilkan hasil pengujian
print("\nHASIL PENGUJIAN")
print("Jumlah objek:", len(results[0].boxes))
print(f"Waktu inference total: {duration:.2f} detik")
print("Pengujian YOLOv8n berhasil!")
