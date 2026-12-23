
import csv
import math
import hashlib

from pathlib import Path
from collections import Counter
from PIL import Image


BASE = Path(__file__).resolve().parent.parent

DATASET = Path(r"D:\GP\gopet-clean")

REVIEW = (
    BASE / "runs" / "dataset_audit"
    / "visual_review.csv"
)

EPSILON = 0.00001

errors = []
warnings = []
hashes = {}
seen = set()
stats = Counter()


with REVIEW.open(
    encoding="utf-8-sig",
    newline=""
) as file:
    rows = [
        row for row in csv.DictReader(file)
        if row["decision"] == "accepted"
        and row["watermark"] == "no"
        and row["rights"] != "Tidak diizinkan"
    ]


for row in rows:

    split = row["split"]
    filename = row["image"]
    key = (split, filename)

    if key in seen:
        errors.append(f"Duplicate review: {key}")
        continue

    seen.add(key)

    if (
        split not in ("train", "valid", "test")
        or Path(filename).name != filename
    ):
        errors.append(f"Invalid path: {key}")
        continue

    image_path = (
        DATASET / split / "images" / filename
    )

    label_path = (
        DATASET / split / "labels"
        / f"{image_path.stem}.txt"
    )

    stats["images"] += 1
    stats[f"{split}_images"] += 1

    if not image_path.is_file():
        errors.append(f"Missing image: {image_path}")
        continue

    if not label_path.is_file():
        errors.append(f"Missing label: {label_path}")
        continue

    try:
        with Image.open(image_path) as image:
            image.verify()

        with Image.open(image_path) as image:
            image.load()
            width, height = image.size

            if width <= 0 or height <= 0:
                errors.append(
                    f"Invalid dimensions: {key}"
                )

            if min(width, height) < 128:
                warnings.append(
                    f"Low resolution: {key}"
                )

    except Exception as error:
        errors.append(
            f"Corrupt image: {key} - {error}"
        )
        continue

    digest = hashlib.sha256(
        image_path.read_bytes()
    ).hexdigest()

    if digest in hashes:
        errors.append(
            f"Identical image: {key} "
            f"and {hashes[digest]}"
        )
    else:
        hashes[digest] = key

    lines = [
        line.strip()
        for line in label_path.read_text(
            encoding="utf-8"
        ).splitlines()
        if line.strip()
    ]

    category = "positive" if lines else "negative"

    stats[category] += 1

    if category != row["category"]:
        errors.append(f"Category mismatch: {key}")

    if len(lines) != int(row["boxes"]):
        errors.append(f"Box count mismatch: {key}")

    unique_boxes = set()

    for index, line in enumerate(lines, start=1):

        stats["boxes"] += 1

        try:
            parts = line.split()

            if len(parts) != 5:
                raise ValueError("Invalid label format")

            class_id = int(parts[0])
            x, y, w, h = map(float, parts[1:])

            if class_id not in (0, 1):
                raise ValueError("Invalid class ID")

            if not all(
                math.isfinite(v)
                for v in (x, y, w, h)
            ):
                raise ValueError("Non-finite coordinate")

            if not (
                0 <= x <= 1
                and 0 <= y <= 1
                and 0 < w <= 1
                and 0 < h <= 1
            ):
                raise ValueError("Invalid coordinate range")

            x1 = x - w / 2
            y1 = y - h / 2
            x2 = x + w / 2
            y2 = y + h / 2

            if (
                x1 < -EPSILON
                or y1 < -EPSILON
                or x2 > 1 + EPSILON
                or y2 > 1 + EPSILON
            ):
                raise ValueError(
                    "Bounding box outside image"
                )

            # Check duplicates after class merging.
            box = (0, x, y, w, h)

            if box in unique_boxes:
                raise ValueError("Duplicate annotation")

            unique_boxes.add(box)

        except ValueError as error:
            errors.append(
                f"{key}, box {index}: {error}"
            )


print("=" * 60)
print("GOPET - FINAL BASELINE VALIDATION")
print("=" * 60)

print(f"Images     : {stats['images']}")
print(f"Positive   : {stats['positive']}")
print(f"Negative   : {stats['negative']}")
print(f"Boxes      : {stats['boxes']}")
print(f"Train      : {stats['train_images']}")
print(f"Valid      : {stats['valid_images']}")
print(f"Test       : {stats['test_images']}")

print("\nVALIDATION RESULTS")
print(f"Errors     : {len(errors)}")
print(f"Warnings   : {len(warnings)}")

for error in errors:
    print(f"[ERROR] {error}")

for warning in warnings:
    print(f"[WARNING] {warning}")

if errors:
    print("\nSTATUS: FAILED")
    raise SystemExit(1)

if warnings:
    print("\nSTATUS: PASSED WITH WARNINGS")
else:
    print("\nSTATUS: PASSED")

print("Source dataset was not modified.")
