
from pathlib import Path
from collections import Counter, defaultdict
from PIL import Image
import argparse
import hashlib
import math

parser = argparse.ArgumentParser(
    description="GoPet Dataset Audit"
)

parser.add_argument(
    "--dataset",
    type=Path,
    default=Path(r"D:\GP\newwound2-raw")
)

parser.add_argument(
    "--expected",
    nargs=3,
    type=int,
    default=[630, 60, 30],
    metavar=("TRAIN", "VALID", "TEST")
)

args = parser.parse_args()

DATASET_PATH = args.dataset

SPLITS = ["train", "valid", "test"]

EXPECTED_COUNTS = dict(
    zip(SPLITS, args.expected)
)


CLASSES = {
    0: "minor-wound",
    1: "severe-wound",
}

IMAGE_EXTENSIONS = {
    ".jpg", ".jpeg", ".png", ".webp"
}

hashes = defaultdict(list)
total_classes = Counter()
issues = []

total_images = 0
total_labels = 0
total_negative = 0
total_boxes = 0

print("=" * 60)
print("GOPET - DATASET AUDIT")
print("=" * 60)
print(f"Dataset: {DATASET_PATH}")

if not DATASET_PATH.is_dir():
    raise SystemExit("ERROR: Folder dataset tidak ditemukan.")

for split in SPLITS:

    image_dir = DATASET_PATH / split / "images"
    label_dir = DATASET_PATH / split / "labels"

    if not image_dir.is_dir() or not label_dir.is_dir():
        raise SystemExit(f"ERROR: Folder {split} tidak lengkap.")

    images = sorted(
        p for p in image_dir.iterdir()
        if p.is_file()
        and p.suffix.lower() in IMAGE_EXTENSIONS
    )

    labels = sorted(label_dir.glob("*.txt"))

    image_stems = Counter(p.stem for p in images)
    label_stems = {p.stem for p in labels}

    class_counts = Counter()
    negative_images = 0
    corrupt_images = 0
    missing_labels = 0
    invalid_labels = 0
    bounding_boxes = 0

    if len(images) != EXPECTED_COUNTS[split]:
        issues.append(f"Jumlah gambar {split} tidak sesuai")

    for stem, count in image_stems.items():
        if count > 1:
            issues.append(f"Nama dasar ganda: {split}/{stem}")

    for image_path in images:

        # Pemeriksaan integritas gambar
        try:
            with Image.open(image_path) as img:
                img.verify()

            with Image.open(image_path) as img:
                img.load()

            # Pemeriksaan duplikasi identik
            file_hash = hashlib.sha256(
                image_path.read_bytes()
            ).hexdigest()

            hashes[file_hash].append(
                (split, image_path.name)
            )

        except Exception as error:
            corrupt_images += 1
            issues.append(
                f"Gambar rusak: {split}/{image_path.name}: {error}"
            )

        # Pemeriksaan pasangan anotasi
        label_path = label_dir / f"{image_path.stem}.txt"

        if not label_path.is_file():
            missing_labels += 1
            issues.append(
                f"Anotasi hilang: {split}/{image_path.name}"
            )
            continue

        try:
            content = label_path.read_text(
                encoding="utf-8-sig"
            ).strip()

        except Exception as error:
            invalid_labels += 1
            issues.append(
                f"Anotasi tidak terbaca: {label_path}: {error}"
            )
            continue

        # Label kosong merupakan kandidat sampel negatif
        if not content:
            negative_images += 1
            continue

        # Pemeriksaan setiap bounding box
        for line_number, line in enumerate(
            content.splitlines(), start=1
        ):

            if not line.strip():
                continue

            try:
                parts = line.split()

                if len(parts) != 5:
                    raise ValueError("Format harus 5 kolom")

                class_id = int(parts[0])
                x, y, w, h = map(float, parts[1:])

                if class_id not in CLASSES:
                    raise ValueError("Class ID tidak dikenal")

                if not all(
                    math.isfinite(v) for v in (x, y, w, h)
                ):
                    raise ValueError("Koordinat tidak valid")

                if not all(
                    0 <= v <= 1 for v in (x, y, w, h)
                ):
                    raise ValueError("Koordinat di luar rentang")

                if w <= 0 or h <= 0:
                    raise ValueError("Ukuran bounding box nol")

                tolerance = 0.00001

                if (
                    x - w / 2 < -tolerance
                    or y - h / 2 < -tolerance
                    or x + w / 2 > 1 + tolerance
                    or y + h / 2 > 1 + tolerance
                ):
                    raise ValueError("Bounding box keluar gambar")

                class_counts[class_id] += 1
                bounding_boxes += 1

            except Exception as error:
                invalid_labels += 1
                issues.append(
                    f"{split}/{label_path.name} "
                    f"baris {line_number}: {error}"
                )

    # Anotasi tanpa pasangan gambar
    orphan_labels = label_stems - set(image_stems)

    for stem in orphan_labels:
        issues.append(
            f"Anotasi tanpa gambar: {split}/{stem}.txt"
        )

    total_images += len(images)
    total_labels += len(labels)
    total_negative += negative_images
    total_boxes += bounding_boxes
    total_classes.update(class_counts)

    print("\n" + "-" * 60)
    print(f"SPLIT: {split.upper()}")
    print("-" * 60)
    print(f"Jumlah gambar       : {len(images)}")
    print(f"Jumlah anotasi      : {len(labels)}")
    print(f"Kandidat negatif    : {negative_images}")
    print(f"Gambar rusak        : {corrupt_images}")
    print(f"Anotasi hilang      : {missing_labels}")
    print(f"Kesalahan anotasi   : {invalid_labels}")
    print(f"Anotasi tanpa gambar: {len(orphan_labels)}")
    print(f"Total bounding box  : {bounding_boxes}")

    print("\nDistribusi kelas:")

    for class_id, class_name in CLASSES.items():
        print(f"  {class_name}: {class_counts[class_id]}")

# Pemeriksaan duplikasi
duplicate_groups = {
    h: files
    for h, files in hashes.items()
    if len(files) > 1
}

cross_split_duplicates = {
    h: files
    for h, files in duplicate_groups.items()
    if len({split for split, _ in files}) > 1
}

print("\n" + "=" * 60)
print("RINGKASAN DATASET")
print("=" * 60)

print(f"Total gambar          : {total_images}")
print(f"Total anotasi         : {total_labels}")
print(f"Total kandidat negatif: {total_negative}")
print(f"Total bounding box    : {total_boxes}")
print(f"Grup duplikat identik : {len(duplicate_groups)}")
print(f"Duplikat antar split  : {len(cross_split_duplicates)}")
print(f"Total masalah         : {len(issues)}")

print("\nDistribusi seluruh kelas:")

for class_id, class_name in CLASSES.items():
    print(f"  {class_name}: {total_classes[class_id]}")

print("\nDETAIL MASALAH:")

if issues:
    for issue in issues[:20]:
        print(f"- {issue}")

    if len(issues) > 20:
        print(f"... dan {len(issues) - 20} masalah lainnya.")
else:
    print("Tidak ditemukan kesalahan struktural.")

if cross_split_duplicates:
    print("\nCONTOH DUPLIKAT ANTAR SPLIT:")

    for files in list(cross_split_duplicates.values())[:5]:
        for split, name in files:
            print(f"  {split}: {name}")
        print()

print("\n" + "=" * 60)
print("STATUS AUDIT")

if issues or cross_split_duplicates:
    print("PERLU PEMERIKSAAN LANJUTAN")
else:
    print("PEMERIKSAAN STRUKTURAL LULUS")

print("=" * 60)
print("Audit selesai. Dataset asli tidak diubah.")
