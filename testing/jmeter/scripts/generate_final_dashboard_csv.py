import csv
from pathlib import Path

base = Path("testing/jmeter")
results = base / "results"

runs = {
    "01_public_endpoints_1users_20261223_164539": 6,
    "01_public_endpoints_5users_20261223_164623": 50,
    "01_public_endpoints_10users_20261223_164803": 100,
    "02_authenticated_endpoints_1users_20261223_165730": 18,
    "02_authenticated_endpoints_5users_20261223_165823": 150,
    "03_ai_inference_1users_20261223_170456": 9,
    "03_ai_inference_5users_20261223_170528": 75,
    "03_ai_inference_10users_20261223_170610": 150,
    "04_screening_workflow_1users_20261223_170907": 7,
    "04_screening_workflow_1users_20261223_171040": 21,
    "04_screening_workflow_5users_20261223_171507": 35
}

import re

total = 0

for name, expected in runs.items():

    source = results / f"{name}.jtl"
    target = results / f"{name}_final_dashboard.csv"

    assert source.is_file(), f"Missing: {source}"

    with source.open(
        "r", encoding="utf-8-sig", newline=""
    ) as f:
        reader = csv.DictReader(f)
        fields = reader.fieldnames
        records = list(reader)

    assert fields and "timeStamp" in fields

    assert all(
        row["success"].lower() == "true"
        for row in records
    ), f"Failed samples: {name}"

    rows = [
        row for row in records
        if not re.search(r"-\d+$", row["label"])
    ]

    assert len(rows) == expected, (
        f"{name}: expected {expected}, got {len(rows)}"
    )

    with target.open(
        "w", encoding="utf-8", newline=""
    ) as f:
        writer = csv.DictWriter(
            f,
            fieldnames=fields,
            quoting=csv.QUOTE_MINIMAL,
            lineterminator="\n"
        )

        writer.writeheader()
        writer.writerows(rows)

    total += len(rows)

    print(f"PASS: {name} | {len(rows)} samples")

assert total == 621

print("\n=== FINAL CSV VALIDATION ===")
print("Performance runs:", len(runs))
print("Parent samples:", total)
print("Failed samples: 0")
print("FINAL CSV VALIDATION PASS")
