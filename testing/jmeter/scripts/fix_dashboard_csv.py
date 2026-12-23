import csv
from pathlib import Path

base = Path("testing/jmeter")
results = base / "results"

allowed = {
    "JM02 - Laravel Homepage",
    "JM03 - Login Redirect and Form"
}

files = sorted(results.glob("01_public_endpoints_*users_*.jtl"))

assert files, "No JTL files found"

for source in files:
    target = results / f"{source.stem}_parent_fixed.csv"

    with source.open("r", encoding="utf-8-sig", newline="") as f:
        reader = csv.DictReader(f)
        fields = reader.fieldnames

        assert fields and "timeStamp" in fields

        rows = [
            row for row in reader
            if row["label"] in allowed
        ]

    assert rows, f"No parent samples: {source.name}"

    with target.open("w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(
            f,
            fieldnames=fields,
            quoting=csv.QUOTE_MINIMAL,
            lineterminator="\n"
        )
        writer.writeheader()
        writer.writerows(rows)

    with target.open("r", encoding="utf-8") as f:
        header = f.readline().strip()

    assert header.startswith("timeStamp,")

    print(f"FIXED: {target.name}")
    print(f"Parent samples: {len(rows)}")
    print(f"Header: {header}")
    print()

print("CSV FORMAT VALIDATION PASS")
