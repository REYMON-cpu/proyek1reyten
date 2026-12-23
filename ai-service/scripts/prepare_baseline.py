
import argparse
import csv
import json
import math
import shutil

from pathlib import Path
from collections import Counter
from datetime import datetime


BASE = Path(__file__).resolve().parent.parent

SOURCE = Path(r"D:\GP\gopet-clean")

DESTINATION = Path(r"D:\GP\gopet-baseline-v1")

REPORT = (
    BASE / "runs" / "dataset_audit"
    / "visual_review.csv"
)

SIMILARITY = (
    BASE / "runs" / "dataset_audit"
    / "similarity_gopet-clean.csv"
)

SPLITS = ["train", "valid", "test"]

parser = argparse.ArgumentParser()

parser.add_argument(
    "--export",
    action="store_true",
    help="Ekspor hanya data dengan hak terverifikasi"
)

parser.add_argument(
    "--dataset-license",
    action="store_true",
    help="Experimental export based on declared dataset license"
)

args = parser.parse_args()

if args.dataset_license and not args.export:
    parser.error("--dataset-license requires --export")


def read_labels(path):

    converted = []

    for line in path.read_text(
        encoding="utf-8"
    ).splitlines():

        if not line.strip():
            continue

        parts = line.split()

        if len(parts) != 5:
            raise ValueError(
                f"Format anotasi salah: {path}"
            )

        class_id = int(parts[0])

        if class_id not in (0, 1):
            raise ValueError(
                f"Class tidak dikenal: {path}"
            )

        x, y, w, h = map(float, parts[1:])

        if not all(
            math.isfinite(v)
            for v in (x, y, w, h)
        ):
            raise ValueError(
                f"Koordinat tidak valid: {path}"
            )

        if not (
            0 <= x <= 1
            and 0 <= y <= 1
            and 0 < w <= 1
            and 0 < h <= 1
        ):
            raise ValueError(
                f"Bounding box tidak valid: {path}"
            )

        # Gabungkan class 0 dan 1 menjadi wound.
        # Koordinat asli tidak diubah.

        converted.append(
            "0 " + " ".join(parts[1:])
        )

    return converted


def main():

    with REPORT.open(
        encoding="utf-8-sig",
        newline=""
    ) as file:

        rows = list(csv.DictReader(file))

    candidates = []
    eligible = []
    seen = set()

    for row in rows:

        key = (row["split"], row["image"])

        if key in seen:
            raise ValueError(
                f"Duplikat review: {key}"
            )

        seen.add(key)

        if row["decision"] != "accepted":
            continue

        if row["watermark"] != "no":
            continue

        if row["rights"] == "Tidak diizinkan":
            continue

        split = row["split"]
        filename = row["image"]

        if split not in SPLITS:
            raise ValueError(
                f"Split tidak valid: {split}"
            )

        if Path(filename).name != filename:
            raise ValueError(
                f"Nama file tidak valid: {filename}"
            )

        image = (
            SOURCE / split / "images"
            / filename
        )

        label = (
            SOURCE / split / "labels"
            / f"{image.stem}.txt"
        )

        if not image.is_file():
            raise FileNotFoundError(image)

        if not label.is_file():
            raise FileNotFoundError(label)

        converted = read_labels(label)

        category = (
            "positive" if converted
            else "negative"
        )

        if category != row["category"]:
            raise ValueError(
                f"Kategori tidak sesuai: {image}"
            )

        if len(converted) != int(row["boxes"]):
            raise ValueError(
                f"Jumlah box berubah: {image}"
            )

        item = {
            "row": row,
            "image": image,
            "label": label,
            "converted": converted,
            "category": category
        }

        candidates.append(item)

        if row["rights"] == "Terverifikasi":
            eligible.append(item)

    print("=" * 60)
    print("GOPET - BASELINE DATASET PREPARATION")
    print("=" * 60)

    for split in SPLITS:

        items = [
            item for item in candidates
            if item["row"]["split"] == split
        ]

        counts = Counter(
            item["category"]
            for item in items
        )

        boxes = sum(
            len(item["converted"])
            for item in items
        )

        print(f"\nSPLIT: {split.upper()}")
        print(f"Images   : {len(items)}")
        print(f"Positive : {counts['positive']}")
        print(f"Negative : {counts['negative']}")
        print(f"Boxes    : {boxes}")

    print("\nCLASS MAPPING")
    print("0 minor-wound  -> 0 wound")
    print("1 severe-wound -> 0 wound")

    print(f"\nKandidat visual : {len(candidates)}")
    print(f"Hak terverifikasi: {len(eligible)}")

    if not args.export:

        print("\nMODE: DRY RUN")
        print("Konversi anotasi diperiksa di memori.")
        print("Tidak ada gambar yang disalin.")
        print("Dataset asli tidak diubah.")

        return

    individually_verified = len(eligible)

    if args.dataset_license:

        license_file = Path(
            r"D:\GP\newwound2-raw\README.dataset.txt"
        )

        license_text = license_file.read_text(
            encoding="utf-8-sig"
        )

        if "License: CC BY 4.0" not in license_text:
            raise SystemExit(
                "EXPORT BLOCKED: Dataset license not found."
            )

        eligible = [
            item for item in candidates
            if item["row"]["rights"] in (
                "Terverifikasi",
                "Belum diverifikasi"
            )
        ]

        print("\nMODE: EXPERIMENTAL DATASET LICENSE")
        print("Declared license: CC BY 4.0")
        print("Individual rights remain unverified.")
        print(f"Selected images: {len(eligible)}")

    if not eligible:

        raise SystemExit(
            "\nEXPORT BLOCKED: "
            "Belum ada data dengan hak terverifikasi."
        )

    for split in SPLITS:

        categories = {
            item["category"]
            for item in eligible
            if item["row"]["split"] == split
        }

        if categories != {"positive", "negative"}:

            raise SystemExit(
                f"EXPORT BLOCKED: {split} "
                "belum memiliki kedua kategori."
            )

    selected_keys = {
        (
            item["row"]["split"],
            item["row"]["image"]
        )
        for item in eligible
    }

    with SIMILARITY.open(
        encoding="utf-8-sig",
        newline=""
    ) as file:

        for row in csv.DictReader(file):

            a = (row["split_a"], row["image_a"])
            b = (row["split_b"], row["image_b"])

            if (
                a in selected_keys
                and b in selected_keys
                and a[0] != b[0]
            ):

                raise SystemExit(
                    "EXPORT BLOCKED: "
                    "Kandidat leakage ditemukan."
                )

    if DESTINATION.exists():

        raise SystemExit(
            f"Folder tujuan sudah ada: {DESTINATION}"
        )

    temporary = DESTINATION.with_name(
        DESTINATION.name + ".building"
    )

    if temporary.exists():

        raise SystemExit(
            f"Folder sementara sudah ada: {temporary}"
        )

    temporary.mkdir(parents=True)

    try:

        for split in SPLITS:

            (temporary / split / "images").mkdir(
                parents=True
            )

            (temporary / split / "labels").mkdir(
                parents=True
            )

        for item in eligible:

            split = item["row"]["split"]

            image_target = (
                temporary / split / "images"
                / item["image"].name
            )

            label_target = (
                temporary / split / "labels"
                / item["label"].name
            )

            shutil.copy2(
                item["image"],
                image_target
            )

            text = "\n".join(item["converted"])

            if text:
                text += "\n"

            label_target.write_text(
                text,
                encoding="utf-8"
            )

        yaml = (
            "train: train/images\n"
            "val: valid/images\n"
            "test: test/images\n\n"
            "nc: 1\n"
            "names:\n"
            "  0: wound\n"
        )

        (temporary / "data.yaml").write_text(
            yaml,
            encoding="utf-8"
        )

        metadata = {
            "project": "GoPet AI",
            "version": "baseline-v1",
            "created_at": datetime.now().isoformat(),
            "source": "PetPulse - newwound2 v1",
            "source_url": (
                "https://universe.roboflow.com/"
                "petpulse-vctdq/newwound2"
            ),
            "declared_license": "CC BY 4.0",
            "modifications": [
                "Visual quality filtering",
                "Exclusion of identified commercial watermarks",
                "Exclusion of suspected third-party images",
                "Cross-split duplicate filtering",
                "Class merging into wound"
            ],
            "export_mode": (
                "declared_dataset_license"
                if args.dataset_license
                else "individually_verified"
            ),
            "individually_verified": individually_verified,
            "individual_provenance_verified": (
                individually_verified == len(eligible)
            ),
            "intended_use": "Experimental academic prototype",
            "clinical_validation": False,
            "limitations": [
                "Individual image rights may be unverified",
                "Third-party rights may apply",
                "Augmented images are not independent samples",
                "Limited species diversity",
                "Small independent test set",
                "Residual data leakage cannot be ruled out"
            ],
            "total_images": len(eligible),
            "total_boxes": sum(
                len(item["converted"])
                for item in eligible
            )
        }

        (temporary / "metadata.json").write_text(
            json.dumps(metadata, indent=4),
            encoding="utf-8"
        )

        with (temporary / "manifest.csv").open(
            "w",
            encoding="utf-8-sig",
            newline=""
        ) as file:

            writer = csv.DictWriter(
                file,
                fieldnames=list(
                    eligible[0]["row"].keys()
                )
            )

            writer.writeheader()

            for item in eligible:
                writer.writerow(item["row"])

        attribution = """# Dataset Attribution

Source: PetPulse - newwound2 Dataset, version 1 (2026).

Platform: Roboflow Universe

https://universe.roboflow.com/petpulse-vctdq/newwound2

Declared license: CC BY 4.0

https://creativecommons.org/licenses/by/4.0/

Modifications:
- Visual quality filtering
- Duplicate and suspected leakage filtering
- Exclusion of identified commercial watermarks
- Merging minor-wound and severe-wound into wound

Individual image provenance and third-party rights
have not been independently established for all images.

No additional rights over the original images are claimed.
"""

        (temporary / "ATTRIBUTION.md").write_text(
            attribution,
            encoding="utf-8"
        )

        readme = """# GoPet Wound Detection - Baseline v1

Task: Object Detection
Model target: YOLOv8n
Class: wound

Purpose: Experimental academic prototype.

The model is not clinically validated and must not
replace professional veterinary examination.

See ATTRIBUTION.md, metadata.json and manifest.csv
for dataset provenance, limitations and review status.
"""

        (temporary / "README.md").write_text(
            readme,
            encoding="utf-8"
        )

        temporary.rename(DESTINATION)

    except Exception:

        shutil.rmtree(
            temporary,
            ignore_errors=True
        )

        raise

    print("\nEXPORT SUCCESS")
    print(f"Dataset: {DESTINATION}")
    print(f"Images : {len(eligible)}")
    print("Dataset asli tidak diubah.")


if __name__ == "__main__":
    main()
