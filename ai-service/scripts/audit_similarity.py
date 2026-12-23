
from pathlib import Path
from itertools import combinations
from collections import Counter
from PIL import Image
import argparse
import csv
import cv2
import numpy as np

parser = argparse.ArgumentParser(
    description="GoPet Dataset Similarity Audit"
)

parser.add_argument(
    "--dataset",
    type=Path,
    default=Path(r"D:\GP\newwound2-raw")
)

args = parser.parse_args()

DATASET_PATH = args.dataset

SPLITS = ["train", "valid", "test"]

IMAGE_EXTENSIONS = {
    ".jpg", ".jpeg", ".png", ".webp"
}

THRESHOLD = 6

REPORT_PATH = (
    Path(__file__).resolve().parent.parent
    / "runs"
    / "dataset_audit"
    / f"similarity_{DATASET_PATH.name}.csv"
)


def perceptual_hash(image_path):
    with Image.open(image_path) as img:
        img = img.convert("L")
        img = img.resize(
            (32, 32),
            Image.Resampling.LANCZOS
        )

        pixels = np.asarray(
            img, dtype=np.float32
        )

    dct = cv2.dct(pixels)

    # Ambil komponen frekuensi rendah
    low_frequency = dct[:8, :8].flatten()

    # Abaikan komponen DC
    coefficients = low_frequency[1:]

    median = np.median(coefficients)

    bits = coefficients > median

    result = 0

    for bit in bits:
        result = (result << 1) | int(bit)

    return result


def hamming_distance(hash_a, hash_b):
    return (hash_a ^ hash_b).bit_count()


print("=" * 60)
print("GOPET - DATASET SIMILARITY AUDIT")
print("=" * 60)

records = []
errors = []

for split in SPLITS:

    image_dir = DATASET_PATH / split / "images"

    if not image_dir.is_dir():
        raise SystemExit(
            f"Folder tidak ditemukan: {image_dir}"
        )

    images = sorted(
        p for p in image_dir.iterdir()
        if p.is_file()
        and p.suffix.lower() in IMAGE_EXTENSIONS
    )

    print(f"Memproses {split}: {len(images)} gambar")

    for image_path in images:

        try:
            image_hash = perceptual_hash(image_path)

            records.append({
                "split": split,
                "path": image_path,
                "hash": image_hash,
            })

        except Exception as error:
            errors.append(
                f"{image_path}: {error}"
            )

print(f"\nTotal gambar diproses: {len(records)}")
print("Membandingkan kemiripan gambar...")

same_split = []
cross_split = []

for first, second in combinations(records, 2):

    distance = hamming_distance(
        first["hash"],
        second["hash"]
    )

    if distance > THRESHOLD:
        continue

    row = {
        "split_a": first["split"],
        "image_a": first["path"].name,
        "split_b": second["split"],
        "image_b": second["path"].name,
        "distance": distance,
    }

    if first["split"] == second["split"]:
        same_split.append(row)
    else:
        cross_split.append(row)

same_split.sort(key=lambda row: row["distance"])
cross_split.sort(key=lambda row: row["distance"])

REPORT_PATH.parent.mkdir(
    parents=True,
    exist_ok=True
)

with REPORT_PATH.open(
    "w",
    encoding="utf-8-sig",
    newline=""
) as report:

    fields = [
        "type",
        "split_a",
        "image_a",
        "split_b",
        "image_b",
        "distance",
    ]

    writer = csv.DictWriter(
        report,
        fieldnames=fields
    )

    writer.writeheader()

    for row in cross_split:
        writer.writerow({
            "type": "cross_split",
            **row
        })

    for row in same_split:
        writer.writerow({
            "type": "same_split",
            **row
        })

print("\n" + "=" * 60)
print("HASIL AUDIT KEMIRIPAN")
print("=" * 60)

print(f"Total gambar berhasil: {len(records)}")
print(f"Gagal diproses       : {len(errors)}")
print(f"Threshold pHash      : {THRESHOLD}")
print(f"Pasangan dalam split : {len(same_split)}")
print(f"Pasangan antar split : {len(cross_split)}")

distribution = Counter(
    " - ".join(sorted([
        row["split_a"],
        row["split_b"]
    ]))
    for row in cross_split
)

print("\nDistribusi kemiripan antar split:")

if distribution:
    for pair, count in sorted(distribution.items()):
        print(f"  {pair}: {count}")
else:
    print("  Tidak ditemukan kandidat.")

print("\nContoh kemiripan antar split:")

for index, row in enumerate(
    cross_split[:10], start=1
):
    print(f"\nPasangan {index}")
    print(f"Split A : {row['split_a']}")
    print(f"Gambar A: {row['image_a']}")
    print(f"Split B : {row['split_b']}")
    print(f"Gambar B: {row['image_b']}")
    print(f"Distance: {row['distance']}")

if errors:
    print("\nDETAIL ERROR:")
    for error in errors[:10]:
        print(error)

print("\n" + "=" * 60)
print("STATUS AUDIT")

if cross_split or errors:
    print("PERLU VALIDASI LANJUTAN")
else:
    print("TIDAK ADA KANDIDAT KEBOCORAN")
    print("BERDASARKAN THRESHOLD SAAT INI")

print(f"\nLaporan CSV: {REPORT_PATH}")
print("Dataset asli tidak diubah.")
print("=" * 60)
