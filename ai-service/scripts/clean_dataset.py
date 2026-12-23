
from pathlib import Path
from datetime import datetime
import shutil
import json
import hashlib

SOURCE = Path(r"D:\GP\newwound2-raw")
DESTINATION = Path(r"D:\GP\gopet-clean")

BASE_DIR = Path(__file__).resolve().parent.parent

REPORT_PATH = (
    BASE_DIR / "runs" / "dataset_audit"
    / "cleaning_report.json"
)

SPLITS = ["train", "valid", "test"]

IMAGE_EXTENSIONS = {
    ".jpg", ".jpeg", ".png", ".webp"
}

# Daftar gambar yang telah dikonfirmasi
# melalui audit pHash dan validasi visual.
EXCLUDED_IMAGES = {
    "cat13_jpg.rf.e74b1bdde4a7ff6b234cde99d6d0997c.jpg",
    "cat13_jpg.rf.0a13cb295e202715201b2fbb930120a6.jpg",
    "cat13_jpg.rf.41eaf786038cede523abd6618e4ad8fe.jpg",
}

print("=" * 60)
print("GOPET - DATASET CLEANING")
print("=" * 60)

print(f"Source      : {SOURCE}")
print(f"Destination : {DESTINATION}")

if not SOURCE.is_dir():
    raise SystemExit("ERROR: Dataset sumber tidak ditemukan.")

if DESTINATION.exists():
    raise SystemExit(
        "ERROR: Folder tujuan sudah tersedia. "
        "Proses dihentikan untuk mencegah overwrite."
    )

# Pastikan seluruh kandidat pengecualian tersedia.
for filename in EXCLUDED_IMAGES:

    image_path = SOURCE / "train" / "images" / filename

    label_path = (
        SOURCE / "train" / "labels"
        / f"{image_path.stem}.txt"
    )

    if not image_path.is_file():
        raise SystemExit(
            f"ERROR: Gambar tidak ditemukan: {filename}"
        )

    if not label_path.is_file():
        raise SystemExit(
            f"ERROR: Label tidak ditemukan: {label_path.name}"
        )

# Pemeriksaan awal seluruh pasangan gambar dan label.
for split in SPLITS:

    image_dir = SOURCE / split / "images"
    label_dir = SOURCE / split / "labels"

    if not image_dir.is_dir() or not label_dir.is_dir():
        raise SystemExit(
            f"ERROR: Struktur {split} tidak lengkap."
        )

    for image_path in image_dir.iterdir():

        if image_path.suffix.lower() not in IMAGE_EXTENSIONS:
            continue

        label_path = label_dir / f"{image_path.stem}.txt"

        if not label_path.is_file():
            raise SystemExit(
                f"ERROR: Label hilang: {image_path.name}"
            )

report = {
    "created_at": datetime.now().isoformat(),
    "source": str(SOURCE),
    "destination": str(DESTINATION),
    "excluded": [],
    "splits": {},
}

for split in SPLITS:

    source_images = SOURCE / split / "images"
    source_labels = SOURCE / split / "labels"

    target_images = DESTINATION / split / "images"
    target_labels = DESTINATION / split / "labels"

    target_images.mkdir(parents=True, exist_ok=True)
    target_labels.mkdir(parents=True, exist_ok=True)

    copied = 0
    excluded = 0

    images = sorted(
        p for p in source_images.iterdir()
        if p.is_file()
        and p.suffix.lower() in IMAGE_EXTENSIONS
    )

    for image_path in images:

        label_path = (
            source_labels / f"{image_path.stem}.txt"
        )

        # Pengecualian hanya berlaku pada training.
        if (
            split == "train"
            and image_path.name in EXCLUDED_IMAGES
        ):

            report["excluded"].append({
                "split": split,
                "image": image_path.name,
                "label": label_path.name,
                "sha256": hashlib.sha256(
                    image_path.read_bytes()
                ).hexdigest(),
                "reason": "Confirmed train-test data leakage",
            })

            excluded += 1

            print(f"EXCLUDED: {image_path.name}")
            continue

        shutil.copy2(
            image_path,
            target_images / image_path.name
        )

        shutil.copy2(
            label_path,
            target_labels / label_path.name
        )

        copied += 1

    report["splits"][split] = {
        "original": len(images),
        "copied": copied,
        "excluded": excluded,
    }

    print("\n" + "-" * 60)
    print(f"SPLIT: {split.upper()}")
    print(f"Original : {len(images)}")
    print(f"Copied   : {copied}")
    print(f"Excluded : {excluded}")

# Pertahankan dokumentasi sumber.
for filename in [
    "README.dataset.txt",
    "README.roboflow.txt",
]:

    source_file = SOURCE / filename

    if source_file.is_file():
        shutil.copy2(
            source_file,
            DESTINATION / filename
        )

# Simpan YAML asli sebagai dokumentasi.
shutil.copy2(
    SOURCE / "data.yaml",
    DESTINATION / "data.original.yaml"
)

# Buat YAML yang sesuai dengan struktur folder baru.
yaml_content = """path: D:/GP/gopet-clean
train: train/images
val: valid/images
test: test/images

nc: 2
names:
  0: minor-wound
  1: severe-wound
"""

(DESTINATION / "data.yaml").write_text(
    yaml_content,
    encoding="utf-8"
)

total_copied = sum(
    item["copied"]
    for item in report["splits"].values()
)

total_excluded = len(report["excluded"])

report["total_copied"] = total_copied
report["total_excluded"] = total_excluded

REPORT_PATH.parent.mkdir(
    parents=True, exist_ok=True
)

REPORT_PATH.write_text(
    json.dumps(report, indent=4),
    encoding="utf-8"
)

print("\n" + "=" * 60)
print("CLEANING SUMMARY")
print("=" * 60)

print(f"Total gambar disalin : {total_copied}")
print(f"Total dikecualikan   : {total_excluded}")
print(f"Dataset baru         : {DESTINATION}")
print(f"Laporan              : {REPORT_PATH}")

if total_copied == 717 and total_excluded == 3:
    print("\nSTATUS: CLEANING COMPLETED")
else:
    print("\nSTATUS: CHECK REQUIRED")

print("Dataset asli tidak diubah.")
print("=" * 60)
