
from pathlib import Path
from PIL import Image, ImageOps, ImageDraw, ImageFont
import csv

BASE_DIR = Path(__file__).resolve().parent.parent

DATASET_PATH = Path(r"D:\GP\newwound2-raw")

REPORT_PATH = (
    BASE_DIR / "runs" / "dataset_audit"
    / "similarity_report.csv"
)

OUTPUT_PATH = (
    BASE_DIR / "runs" / "dataset_audit"
    / "duplicate_review.jpg"
)

CLASSES = {
    0: "minor-wound",
    1: "severe-wound",
}

COLORS = {
    0: "#22C55E",
    1: "#EF4444",
}

if not REPORT_PATH.is_file():
    raise SystemExit("Laporan similarity tidak ditemukan.")

records = {}

with REPORT_PATH.open(
    "r", encoding="utf-8-sig", newline=""
) as file:

    reader = csv.DictReader(file)

    for row in reader:

        if row["type"] != "cross_split":
            continue

        for suffix in ("a", "b"):

            split = row[f"split_{suffix}"]
            name = row[f"image_{suffix}"]

            records[(split, name)] = {
                "split": split,
                "name": name,
            }

if not records:
    raise SystemExit(
        "Tidak ada kandidat duplikasi antar split."
    )

records = sorted(
    records.values(),
    key=lambda row: (
        row["split"] != "train",
        row["name"]
    )
)

try:
    font = ImageFont.truetype("arial.ttf", 22)
    small_font = ImageFont.truetype("arial.ttf", 16)
except OSError:
    font = ImageFont.load_default()
    small_font = font

CELL_WIDTH = 640
CELL_HEIGHT = 540
COLUMNS = 2

ROWS = (len(records) + COLUMNS - 1) // COLUMNS

canvas = Image.new(
    "RGB",
    (CELL_WIDTH * COLUMNS, CELL_HEIGHT * ROWS),
    "#20242B"
)

canvas_draw = ImageDraw.Draw(canvas)

print("=" * 60)
print("GOPET - DUPLICATE VISUAL REVIEW")
print("=" * 60)

for index, record in enumerate(records):

    split = record["split"]
    name = record["name"]

    image_path = (
        DATASET_PATH / split / "images" / name
    )

    label_path = (
        DATASET_PATH / split / "labels"
        / f"{image_path.stem}.txt"
    )

    with Image.open(image_path) as source:
        image = source.convert("RGB")

    width, height = image.size

    draw = ImageDraw.Draw(image)

    box_count = 0
    class_names = []

    if label_path.is_file():

        content = label_path.read_text(
            encoding="utf-8-sig"
        ).strip()

        for line in content.splitlines():

            if not line.strip():
                continue

            parts = line.split()

            class_id = int(parts[0])
            x, y, w, h = map(float, parts[1:])

            x1 = (x - w / 2) * width
            y1 = (y - h / 2) * height
            x2 = (x + w / 2) * width
            y2 = (y + h / 2) * height

            color = COLORS.get(class_id, "#FFFFFF")
            class_name = CLASSES.get(
                class_id, "unknown"
            )

            draw.rectangle(
                (x1, y1, x2, y2),
                outline=color,
                width=max(3, int(width * 0.006))
            )

            draw.text(
                (max(0, x1), max(0, y1 - 20)),
                class_name,
                fill=color,
                font=small_font,
                stroke_width=1,
                stroke_fill="black"
            )

            class_names.append(class_name)
            box_count += 1

    preview = ImageOps.contain(
        image,
        (CELL_WIDTH - 20, CELL_HEIGHT - 100)
    )

    col = index % COLUMNS
    row = index // COLUMNS

    cell_x = col * CELL_WIDTH
    cell_y = row * CELL_HEIGHT

    image_x = cell_x + (
        CELL_WIDTH - preview.width
    ) // 2

    image_y = cell_y + 45

    canvas.paste(
        preview, (image_x, image_y)
    )

    source_name = name.split(".rf.")[0]

    title = (
        f"{index + 1}. {split.upper()} | "
        f"{source_name}"
    )

    canvas_draw.text(
        (cell_x + 12, cell_y + 10),
        title,
        fill="#FFFFFF",
        font=font
    )

    summary = (
        f"Boxes: {box_count} | "
        f"{', '.join(sorted(set(class_names))) or 'No label'}"
    )

    canvas_draw.text(
        (cell_x + 12, cell_y + CELL_HEIGHT - 42),
        summary,
        fill="#D1D5DB",
        font=small_font
    )

    print(f"\nGambar {index + 1}")
    print(f"Split : {split}")
    print(f"File  : {name}")
    print(f"Ukuran: {width} x {height}")
    print(f"Boxes : {box_count}")
    print(f"Kelas : {class_names or 'Tidak ada anotasi'}")

OUTPUT_PATH.parent.mkdir(
    parents=True, exist_ok=True
)

canvas.save(
    OUTPUT_PATH,
    quality=95
)

print("\n" + "=" * 60)
print(f"Total gambar ditinjau: {len(records)}")
print(f"Hasil visual: {OUTPUT_PATH}")
print("Dataset asli tidak diubah.")
print("=" * 60)
