
import csv
import os
import tkinter as tk

from pathlib import Path
from collections import Counter, defaultdict
from datetime import datetime
from tkinter import ttk, messagebox
from PIL import Image, ImageTk, ImageDraw, ImageOps


DATASET = Path(r"D:\GP\gopet-clean")
BASE = Path(__file__).resolve().parent.parent
AUDIT = BASE / "runs" / "dataset_audit"
REPORT = AUDIT / "visual_review.csv"
SIMILARITY = AUDIT / "similarity_gopet-clean.csv"

SPLITS = ["train", "valid", "test"]
EXTENSIONS = {".jpg", ".jpeg", ".png", ".webp"}

FIELDS = [
    "split", "image", "category", "boxes",
    "decision", "watermark", "rights",
    "notes", "reviewed_at"
]

CLASSES = {
    0: "minor-wound",
    1: "severe-wound"
}

COLORS = {
    0: "#22C55E",
    1: "#EF4444"
}


class DatasetReviewer:

    def __init__(self, root):

        self.root = root
        self.root.title("GoPet AI - Dataset Reviewer v1.2")
        self.root.geometry("1200x700")
        self.root.minsize(900, 600)

        try:
            self.root.state("zoomed")
        except tk.TclError:
            pass

        self.records = {}
        self.results = {}
        self.similar = defaultdict(list)
        self.filtered = []
        self.index = 0
        self.photos = []
        self.resize_job = None
        self.image_ready = False

        self.load_dataset()
        self.load_results()
        self.load_similarity()

        self.build_ui()
        self.apply_filter()

    def load_dataset(self):

        for split in SPLITS:

            folder = DATASET / split / "images"

            if not folder.is_dir():
                raise FileNotFoundError(folder)

            for path in sorted(folder.iterdir()):

                if path.suffix.lower() not in EXTENSIONS:
                    continue

                label = (
                    DATASET / split / "labels"
                    / f"{path.stem}.txt"
                )

                if not label.is_file():
                    raise FileNotFoundError(label)

                labels = [
                    line.strip()
                    for line in label.read_text(
                        encoding="utf-8"
                    ).splitlines()
                    if line.strip()
                ]

                key = (split, path.name)

                self.records[key] = {
                    "split": split,
                    "image": path.name,
                    "path": path,
                    "labels": labels,
                    "category": (
                        "positive" if labels
                        else "negative"
                    )
                }

    def load_results(self):

        if REPORT.exists():

            with REPORT.open(
                encoding="utf-8-sig",
                newline=""
            ) as file:

                for row in csv.DictReader(file):

                    key = (
                        row["split"],
                        row["image"]
                    )

                    self.results[key] = row

    def load_similarity(self):

        if not SIMILARITY.exists():
            return

        with SIMILARITY.open(
            encoding="utf-8-sig",
            newline=""
        ) as file:

            for row in csv.DictReader(file):

                if row["type"] != "same_split":
                    continue

                a = (
                    row["split_a"],
                    row["image_a"]
                )

                b = (
                    row["split_b"],
                    row["image_b"]
                )

                distance = int(row["distance"])

                if a in self.records and b in self.records:

                    self.similar[a].append(
                        (distance, b)
                    )

                    self.similar[b].append(
                        (distance, a)
                    )

        for key in self.similar:
            self.similar[key].sort()

    def save_results(self):

        AUDIT.mkdir(
            parents=True,
            exist_ok=True
        )

        temporary = REPORT.with_suffix(".tmp")

        with temporary.open(
            "w",
            encoding="utf-8-sig",
            newline=""
        ) as file:

            writer = csv.DictWriter(
                file,
                fieldnames=FIELDS
            )

            writer.writeheader()

            for row in self.results.values():

                writer.writerow({
                    field: row.get(field, "")
                    for field in FIELDS
                })

        os.replace(temporary, REPORT)

    def build_ui(self):

        top = ttk.Frame(
            self.root,
            padding=10
        )

        top.pack(fill="x")

        ttk.Label(
            top,
            text="GOPET AI | Dataset Reviewer v1.2",
            font=("Segoe UI", 17, "bold")
        ).pack(anchor="w")

        self.progress_label = ttk.Label(top)
        self.progress_label.pack(anchor="w")

        self.progress = ttk.Progressbar(
            top,
            maximum=len(self.records)
        )

        self.progress.pack(fill="x", pady=5)

        filters = ttk.Frame(top)
        filters.pack(fill="x")

        self.split_var = tk.StringVar(
            value="Semua"
        )

        self.category_var = tk.StringVar(
            value="Semua"
        )

        self.status_var = tk.StringVar(
            value="Belum diperiksa"
        )

        for label, variable, values in [
            (
                "Split",
                self.split_var,
                ["Semua", *SPLITS]
            ),
            (
                "Kategori",
                self.category_var,
                ["Semua", "positive", "negative"]
            ),
            (
                "Status",
                self.status_var,
                [
                    "Semua",
                    "Belum diperiksa",
                    "accepted",
                    "review",
                    "rejected"
                ]
            )
        ]:

            ttk.Label(
                filters,
                text=label
            ).pack(side="left", padx=5)

            combo = ttk.Combobox(
                filters,
                textvariable=variable,
                values=values,
                state="readonly",
                width=18
            )

            combo.pack(side="left")

            combo.bind(
                "<<ComboboxSelected>>",
                self.apply_filter
            )

        body = ttk.Frame(
            self.root,
            padding=10
        )

        body.pack(
            fill="both",
            expand=True
        )

        body.columnconfigure(0, weight=1)
        body.columnconfigure(1, weight=0)
        body.rowconfigure(1, weight=1)

        self.info = ttk.Label(
            body,
            wraplength=800
        )

        self.info.grid(
            row=0,
            column=0,
            sticky="w"
        )

        self.canvas = tk.Canvas(
            body,
            background="#111827",
            highlightthickness=0
        )

        self.canvas.grid(
            row=1,
            column=0,
            sticky="nsew",
            padx=(0, 10)
        )

        self.canvas.bind(
            "<Configure>",
            self.on_resize
        )

        right = ttk.Frame(
            body,
            padding=5
        )

        right.grid(
            row=0,
            column=1,
            rowspan=3,
            sticky="ns"
        )

        ttk.Label(
            right,
            text="Pemeriksaan gambar aktif",
            font=("Segoe UI", 12, "bold")
        ).pack(anchor="w")

        self.overlay_var = tk.BooleanVar(
            value=True
        )

        ttk.Checkbutton(
            right,
            text="Tampilkan bounding box",
            variable=self.overlay_var,
            command=self.render
        ).pack(anchor="w", pady=5)

        self.watermark_var = tk.BooleanVar()

        ttk.Checkbutton(
            right,
            text="Terdapat watermark/logo",
            variable=self.watermark_var
        ).pack(anchor="w")

        ttk.Label(
            right,
            text="Hak penggunaan"
        ).pack(anchor="w", pady=(10, 2))

        self.rights_var = tk.StringVar(
            value="Belum diverifikasi"
        )

        ttk.Combobox(
            right,
            textvariable=self.rights_var,
            values=[
                "Belum diverifikasi",
                "Terverifikasi",
                "Tidak diizinkan"
            ],
            state="readonly",
            width=28
        ).pack(fill="x")

        ttk.Label(
            right,
            text="Catatan"
        ).pack(anchor="w", pady=(10, 2))

        self.notes = tk.Text(
            right,
            width=30,
            height=4,
            wrap="word"
        )

        self.notes.pack(fill="x")

        for text, decision, color in [
            (
                "TERIMA VISUAL [F1]",
                "accepted",
                "#15803D"
            ),
            (
                "TINJAU ULANG [F2]",
                "review",
                "#B45309"
            ),
            (
                "TOLAK GAMBAR [F3]",
                "rejected",
                "#B91C1C"
            )
        ]:

            tk.Button(
                right,
                text=text,
                bg=color,
                fg="white",
                relief="flat",
                pady=7,
                command=lambda d=decision: self.decide(d)
            ).pack(fill="x", pady=3)

        ttk.Separator(right).pack(
            fill="x",
            pady=8
        )

        self.summary = ttk.Label(
            right,
            justify="left"
        )

        self.summary.pack(anchor="w")

        ttk.Label(
            right,
            text=(
                "F4: tampilkan/sembunyikan box\n"
                "F5: gambar sebelumnya\n"
                "F6: gambar berikutnya\n\n"
                "Panel kiri: gambar aktif\n"
                "Panel kanan: kandidat mirip\n"
                "Keputusan hanya untuk gambar aktif."
            ),
            wraplength=240,
            justify="left"
        ).pack(anchor="w", pady=8)

        nav = ttk.Frame(body)

        nav.grid(
            row=2,
            column=0,
            sticky="ew",
            pady=5
        )

        ttk.Button(
            nav,
            text="Sebelumnya",
            command=lambda: self.navigate(-1)
        ).pack(side="left")

        ttk.Button(
            nav,
            text="Berikutnya",
            command=lambda: self.navigate(1)
        ).pack(side="left", padx=5)

        self.position = ttk.Label(nav)
        self.position.pack(side="right")

        self.root.bind(
            "<F1>",
            lambda e: self.decide("accepted")
        )

        self.root.bind(
            "<F2>",
            lambda e: self.decide("review")
        )

        self.root.bind(
            "<F3>",
            lambda e: self.decide("rejected")
        )

        self.root.bind(
            "<F4>",
            self.toggle_overlay
        )

        self.root.bind(
            "<F5>",
            lambda e: self.navigate(-1)
        )

        self.root.bind(
            "<F6>",
            lambda e: self.navigate(1)
        )

    def toggle_overlay(self, event=None):

        self.overlay_var.set(
            not self.overlay_var.get()
        )

        self.render()

    def apply_filter(self, event=None):

        self.filtered = []

        for key, record in self.records.items():

            split = self.split_var.get()
            category = self.category_var.get()
            status = self.status_var.get()

            if split != "Semua" and record["split"] != split:
                continue

            if category != "Semua" and record["category"] != category:
                continue

            decision = self.results.get(
                key, {}
            ).get("decision", "pending")

            if status == "Belum diperiksa":
                if decision != "pending":
                    continue

            elif status != "Semua":
                if decision != status:
                    continue

            self.filtered.append(key)

        self.index = 0
        self.show_record()

    def update_progress(self):

        valid = [
            result
            for key, result in self.results.items()
            if key in self.records
        ]

        counts = Counter(
            row["decision"]
            for row in valid
        )

        total = len(self.records)
        done = len(valid)

        rights_verified = sum(
            row.get("decision") == "accepted"
            and row.get("rights") == "Terverifikasi"
            and row.get("watermark") == "no"
            for row in valid
        )

        self.progress["value"] = done

        self.progress_label.configure(
            text=(
                f"Progres: {done}/{total} "
                f"({done / max(total, 1) * 100:.1f}%)"
            )
        )

        self.summary.configure(
            text=(
                f"Terima visual: {counts['accepted']}\n"
                f"Tinjau ulang: {counts['review']}\n"
                f"Ditolak: {counts['rejected']}\n"
                f"Belum diperiksa: {total - done}\n"
                f"Diterima + hak terverifikasi\n"
                f"tanpa watermark: {rights_verified}"
            )
        )

    def show_record(self):

        self.update_progress()
        self.image_ready = False

        self.notes.delete("1.0", "end")
        self.watermark_var.set(False)
        self.rights_var.set("Belum diverifikasi")

        if not self.filtered:

            self.info.configure(
                text="Tidak ada gambar pada filter ini."
            )

            self.position.configure(text="0/0")
            self.render()
            return

        key = self.filtered[self.index]
        record = self.records[key]
        previous = self.results.get(key, {})

        self.notes.insert(
            "1.0",
            previous.get("notes", "")
        )

        self.watermark_var.set(
            previous.get("watermark") == "yes"
        )

        self.rights_var.set(
            previous.get(
                "rights",
                "Belum diverifikasi"
            )
        )

        self.info.configure(
            text=(
                f"{record['split'].upper()} | "
                f"{record['category']} | "
                f"Boxes: {len(record['labels'])}\n"
                f"{record['image']}"
            )
        )

        self.position.configure(
            text=(
                f"{self.index + 1}/{len(self.filtered)} | "
                f"{previous.get('decision', 'pending')}"
            )
        )

        self.render()

    def on_resize(self, event=None):

        if self.resize_job is not None:
            self.root.after_cancel(
                self.resize_job
            )

        self.resize_job = self.root.after(
            120,
            self.finish_resize
        )

    def finish_resize(self):

        self.resize_job = None
        self.render()

    def prepare_image(self, key, size):

        record = self.records[key]

        with Image.open(record["path"]) as source:
            image = source.convert("RGB")

        width, height = image.size

        if self.overlay_var.get():

            draw = ImageDraw.Draw(image)

            for line in record["labels"]:

                cls, x, y, w, h = line.split()

                cls = int(cls)

                x, y, w, h = map(
                    float, (x, y, w, h)
                )

                x1 = (x - w / 2) * width
                y1 = (y - h / 2) * height
                x2 = (x + w / 2) * width
                y2 = (y + h / 2) * height

                color = COLORS.get(cls, "white")

                draw.rectangle(
                    (x1, y1, x2, y2),
                    outline=color,
                    width=max(3, width // 150)
                )

                draw.text(
                    (max(0, x1), max(0, y1 - 15)),
                    CLASSES.get(cls, "unknown"),
                    fill=color,
                    stroke_width=1,
                    stroke_fill="black"
                )

        image = ImageOps.contain(
            image,
            size,
            Image.Resampling.LANCZOS
        )

        return ImageTk.PhotoImage(image)

    def render(self):

        self.canvas.delete("all")
        self.photos = []
        self.image_ready = False

        width = self.canvas.winfo_width()
        height = self.canvas.winfo_height()

        if width < 50 or height < 50:
            return

        if not self.filtered:

            self.canvas.create_text(
                width // 2,
                height // 2,
                text="Filter selesai",
                fill="white"
            )

            return

        key = self.filtered[self.index]

        candidates = self.similar.get(
            key, []
        )[:3]

        main_width = (
            int(width * 0.65)
            if candidates
            else width
        )

        try:

            photo = self.prepare_image(
                key,
                (
                    max(1, main_width - 20),
                    max(1, height - 55)
                )
            )

            self.photos.append(photo)

            self.canvas.create_text(
                main_width // 2,
                15,
                text="GAMBAR AKTIF",
                fill="#22C55E"
            )

            self.canvas.create_image(
                main_width // 2,
                height // 2 + 10,
                image=photo
            )

            self.image_ready = True

        except Exception as error:

            self.canvas.create_text(
                main_width // 2,
                height // 2,
                text=str(error),
                fill="white",
                width=main_width - 20
            )

        if not candidates:
            return

        side_width = width - main_width
        slot_height = height // len(candidates)

        self.canvas.create_line(
            main_width, 0,
            main_width, height,
            fill="#64748B"
        )

        for index, (distance, other) in enumerate(candidates):

            top = index * slot_height

            try:

                photo = self.prepare_image(
                    other,
                    (
                        max(1, side_width - 12),
                        max(1, slot_height - 45)
                    )
                )

                self.photos.append(photo)

                status = self.results.get(
                    other, {}
                ).get("decision", "pending")

                self.canvas.create_text(
                    main_width + side_width // 2,
                    top + 12,
                    text=(
                        f"pHash: {distance} | {status}"
                    ),
                    fill="#CBD5E1"
                )

                self.canvas.create_image(
                    main_width + side_width // 2,
                    top + slot_height // 2 + 10,
                    image=photo
                )

            except Exception as error:

                self.canvas.create_text(
                    main_width + side_width // 2,
                    top + slot_height // 2,
                    text="Gagal membuka kandidat",
                    fill="white"
                )

    def navigate(self, direction):

        target = self.index + direction

        if 0 <= target < len(self.filtered):

            self.index = target
            self.show_record()

    def decide(self, decision):

        if not self.filtered or not self.image_ready:
            return

        key = self.filtered[self.index]
        record = self.records[key]

        notes = self.notes.get(
            "1.0", "end-1c"
        ).strip()

        rights = self.rights_var.get()

        if decision != "accepted" and not notes:

            messagebox.showwarning(
                "Catatan diperlukan",
                "Tuliskan alasan pemeriksaan."
            )

            return

        if decision == "accepted":

            if rights == "Tidak diizinkan":

                messagebox.showwarning(
                    "Hak penggunaan",
                    "Gambar tidak boleh diterima."
                )

                return

        previous = self.results.get(key)

        self.results[key] = {
            "split": record["split"],
            "image": record["image"],
            "category": record["category"],
            "boxes": len(record["labels"]),
            "decision": decision,
            "watermark": (
                "yes" if self.watermark_var.get()
                else "no"
            ),
            "rights": rights,
            "notes": notes,
            "reviewed_at": datetime.now().isoformat()
        }

        try:
            self.save_results()

        except OSError as error:

            if previous is None:
                self.results.pop(key, None)
            else:
                self.results[key] = previous

            messagebox.showerror(
                "Gagal menyimpan",
                str(error)
            )

            return

        print(
            f"{decision.upper()} | "
            f"{key[0]} | {key[1]}"
        )

        status = self.status_var.get()

        if status != "Semua" and status != decision:

            self.filtered.pop(self.index)

            self.index = max(
                0,
                min(
                    self.index,
                    len(self.filtered) - 1
                )
            )

        elif self.index < len(self.filtered) - 1:

            self.index += 1

        self.show_record()


if __name__ == "__main__":

    root = tk.Tk()
    app = DatasetReviewer(root)
    root.mainloop()
