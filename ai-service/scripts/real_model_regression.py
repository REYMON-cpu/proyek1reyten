import csv
import json
import math
import time
import uuid
import hashlib
import mimetypes
import statistics
import urllib.request

from pathlib import Path
from datetime import datetime

BASE = Path(__file__).resolve().parents[1]

DATASET = Path(
    r"D:\GP\gopet-baseline-v1\test"
)

IMAGES = DATASET / "images"
LABELS = DATASET / "labels"

API = "http://127.0.0.1:8001"

MODEL_VERSION = "wound-yolov8n-v3-experimental"

EXPECTED_HASH = (
    "c5bccbe4f9d4efff5597f87919e65693d"
    "99941cae7654a05f3935597f4334ef9"
)

EXCLUDED = (
    "cat18_jpg.rf."
    "6cbb5bf0faf5fc4a868c62fe8d163610.jpg"
)

STAMP = datetime.now().strftime("%Y%m%d_%H%M%S")

REPORT = BASE / "runs" / "real_regression" / STAMP

REPORT.mkdir(parents=True, exist_ok=False)

def get_json(path):
    with urllib.request.urlopen(
        API + path, timeout=60
    ) as response:
        assert response.status == 200
        return json.load(response)

def predict(image):

    boundary = uuid.uuid4().hex

    mime = (
        mimetypes.guess_type(image.name)[0]
        or "image/jpeg"
    )

    header = (
        f"--{boundary}\r\n"
        f'Content-Disposition: form-data; '
        f'name="file"; filename="{image.name}"\r\n'
        f"Content-Type: {mime}\r\n\r\n"
    ).encode()

    body = (
        header
        + image.read_bytes()
        + f"\r\n--{boundary}--\r\n".encode()
    )

    request = urllib.request.Request(
        API + "/predict",
        data=body,
        headers={
            "Content-Type":
                f"multipart/form-data; boundary={boundary}"
        },
        method="POST"
    )

    start = time.perf_counter()

    with urllib.request.urlopen(
        request, timeout=60
    ) as response:

        assert response.status == 200

        result = json.load(response)

    elapsed = (
        time.perf_counter() - start
    ) * 1000

    return result, elapsed

def number(value):

    return (
        type(value) in (int, float)
        and math.isfinite(value)
    )

def validate(data):

    assert data["status"] == "success"
    assert data["model_ready"] is True
    assert data["is_simulation"] is False
    assert data["model_version"] == MODEL_VERSION

    count = data["detection_count"]

    assert type(count) is int
    assert count >= 0

    assert type(data["wound_detected"]) is bool
    assert isinstance(data["detections"], list)

    assert len(data["detections"]) == count
    assert data["wound_detected"] == (count > 0)

    width = data["image"]["width"]
    height = data["image"]["height"]

    assert type(width) is int and width > 0
    assert type(height) is int and height > 0

    if count == 0:
        assert data["max_confidence"] is None
        return

    confidences = []

    for detection in data["detections"]:

        assert detection["class_id"] == 0
        assert detection["class_name"] == "wound"

        confidence = detection["confidence"]

        assert number(confidence)
        assert 0 <= confidence <= 1

        confidences.append(confidence)

        box = detection["bbox_normalized"]

        assert all(
            number(box[key])
            for key in ("x1", "y1", "x2", "y2")
        )

        assert 0 <= box["x1"] < box["x2"] <= 1
        assert 0 <= box["y1"] < box["y2"] <= 1

        pixel = detection["bbox"]

        assert all(
            number(pixel[key])
            for key in ("x1", "y1", "x2", "y2")
        )

        assert 0 <= pixel["x1"] < pixel["x2"] <= width
        assert 0 <= pixel["y1"] < pixel["y2"] <= height

    maximum = data["max_confidence"]

    assert number(maximum)
    assert abs(max(confidences) - maximum) <= 0.0001

def ratio(a, b):
    return a / b if b else None

def percentile(values, p):

    ordered = sorted(values)

    index = max(
        0,
        math.ceil(len(ordered) * p) - 1
    )

    return ordered[index]

print("=== REAL MODEL REGRESSION ===")

health = get_json("/health")

assert health["service"] == "gopet-ai"
assert health["status"] == "running"
assert health["model_ready"] is True
assert health["model_version"] == MODEL_VERSION

model_hash = hashlib.sha256(
    (BASE / "models" / "best.pt").read_bytes()
).hexdigest()

assert model_hash == EXPECTED_HASH

assert (IMAGES / EXCLUDED).is_file()

images = sorted(
    p for p in IMAGES.iterdir()
    if p.suffix.lower() in (
        ".jpg", ".jpeg", ".png", ".webp"
    )
    and p.name != EXCLUDED
)

dataset = []

for image in images:

    label = LABELS / (image.stem + ".txt")

    assert label.is_file(), f"Missing label: {label}"

    lines = [
        line.strip()
        for line in label.read_text(
            encoding="utf-8-sig"
        ).splitlines()
        if line.strip()
    ]

    for line in lines:

        parts = line.split()

        assert len(parts) == 5
        assert parts[0] == "0"

        coords = list(map(float, parts[1:]))

        assert all(math.isfinite(v) for v in coords)
        assert all(0 <= v <= 1 for v in coords)
        assert coords[2] > 0 and coords[3] > 0

    dataset.append((image, len(lines)))

positives = sum(
    boxes > 0 for _, boxes in dataset
)

negatives = len(dataset) - positives

ground_truth_boxes = sum(
    boxes for _, boxes in dataset
)

assert len(dataset) == 21
assert positives == 7
assert negatives == 14
assert ground_truth_boxes == 9

print("Model:", MODEL_VERSION)
print("Device:", health["device"])
print("SHA256:", model_hash)
print("Images:", len(dataset))
print("Positive:", positives)
print("Negative:", negatives)
print("Ground truth boxes:", ground_truth_boxes)
print("Excluded:", EXCLUDED)

rows = []
raw = []

matrix = {
    "TP": 0,
    "TN": 0,
    "FP": 0,
    "FN": 0
}

latencies = []

for index, (image, boxes) in enumerate(
    dataset, start=1
):

    row = {
        "image": image.name,
        "ground_truth_boxes": boxes,
        "ground_truth_positive": boxes > 0,
        "predicted_positive": None,
        "detection_count": None,
        "max_confidence": None,
        "latency_ms": None,
        "classification": None,
        "contract_status": "FAIL",
        "error": ""
    }

    try:

        result, elapsed = predict(image)

        raw.append({
            "image": image.name,
            "response": result,
            "latency_ms": round(elapsed, 3)
        })

        validate(result)

        actual = boxes > 0
        predicted = result["wound_detected"]

        if actual and predicted:
            category = "TP"
        elif not actual and not predicted:
            category = "TN"
        elif not actual and predicted:
            category = "FP"
        else:
            category = "FN"

        matrix[category] += 1

        latencies.append(elapsed)

        row.update({
            "predicted_positive": predicted,
            "detection_count":
                result["detection_count"],
            "max_confidence":
                result["max_confidence"],
            "latency_ms": round(elapsed, 3),
            "classification": category,
            "contract_status": "PASS"
        })

        print(
            f"[{index:02d}/21] "
            f"{category} | "
            f"count={result['detection_count']} | "
            f"{elapsed:.2f} ms | "
            f"{image.name}"
        )

    except Exception as error:

        row["error"] = repr(error)

        print(
            f"[{index:02d}/21] "
            f"CONTRACT FAIL | {image.name} | {error}"
        )

    rows.append(row)

    time.sleep(0.1)

passed = sum(
    row["contract_status"] == "PASS"
    for row in rows
)

failed = len(rows) - passed

tp = matrix["TP"]
tn = matrix["TN"]
fp = matrix["FP"]
fn = matrix["FN"]

metrics = {
    "accuracy": ratio(tp + tn, passed),
    "precision": ratio(tp, tp + fp),
    "recall": ratio(tp, tp + fn),
    "specificity": ratio(tn, tn + fp),
    "f1": ratio(2 * tp, 2 * tp + fp + fn)
}

summary = {
    "model_version": MODEL_VERSION,
    "model_sha256": model_hash,
    "device": health["device"],
    "evaluation_type": "image_level",
    "deployment_threshold_expected": 0.25,
    "clinical_validation": False,
    "excluded_image": EXCLUDED,
    "dataset_images": len(dataset),
    "positive_images": positives,
    "negative_images": negatives,
    "ground_truth_boxes": ground_truth_boxes,
    "contract_passed": passed,
    "contract_failed": failed,
    "confusion_matrix": matrix,
    "metrics_complete": failed == 0,
    "metrics": metrics,
    "latency_ms": {
        "mean": statistics.mean(latencies)
            if latencies else None,
        "median": statistics.median(latencies)
            if latencies else None,
        "min": min(latencies)
            if latencies else None,
        "max": max(latencies)
            if latencies else None,
        "p95": percentile(latencies, 0.95)
            if latencies else None
    }
}

with (REPORT / "results.csv").open(
    "w", encoding="utf-8", newline=""
) as file:

    writer = csv.DictWriter(
        file,
        fieldnames=list(rows[0])
    )

    writer.writeheader()
    writer.writerows(rows)

(REPORT / "summary.json").write_text(
    json.dumps(summary, indent=2),
    encoding="utf-8"
)

(REPORT / "raw_responses.json").write_text(
    json.dumps(raw, indent=2),
    encoding="utf-8"
)

print("\n=== FINAL REGRESSION SUMMARY ===")

print(json.dumps(summary, indent=2))

print("\nReport directory:", REPORT)

if failed:
    print("REAL MODEL REGRESSION NEEDS REVIEW")
    raise SystemExit(1)

print("REAL MODEL CONTRACT REGRESSION PASS")
