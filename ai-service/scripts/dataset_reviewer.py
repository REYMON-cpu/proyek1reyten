
import tkinter as tk
from tkinter import ttk, messagebox
from pathlib import Path
from PIL import Image, ImageTk, ImageDraw, ImageOps
from datetime import datetime
from collections import Counter
import csv
import os


# ==========================================================
# CONFIGURATION
# ==========================================================

DATASET = Path(r"D:\GP\gopet-clean")

BASE_DIR = Path(__file__).resolve().parent.parent

REPORT = (
    BASE_DIR
    / "runs"
    / "dataset_audit"
    / "visual_review.csv"
)

SPLITS = ["train", "valid", "test"]

EXTENSIONS = {
    ".jpg",
    ".jpeg",
    ".png",
    ".webp",
}

CLASSES = {
    0: "minor-wound",
    1: "severe-wound",
}

COLORS = {
    0: "#22C55E",
    1: "#EF4444",
}

FIELDS = [
    "split",
    "image",
    "category",
    "boxes",
    "decision",
    "watermark",
    "rights",
    "notes",
    "reviewed_at",
]


# ==========================================================
# MAIN APPLICATION
# ==========================================================

class DatasetReviewer:

    def __init__(self, root):

        self.root = root

        self.root.title(
            "GoPet Dataset Reviewer v1.1"
        )

        self.root.geometry("1100x650")
        self.root.minsize(850, 550)
        self.root.state("zoomed")

        self.root.configure(bg="#F1F5F9")

        self.records = []
        self.filtered = []
        self.results = {}

        self.index = 0
        self.photo = None
        self.resize_job = None

        self.load_dataset()
        self.load_results()
        self.build_ui()
        self.apply_filter()

    # ======================================================
    # LOAD DATASET
    # ======================================================

    def load_dataset(self):

        if not DATASET.is_dir():

            raise SystemExit(
                f"Dataset tidak ditemukan: {DATASET}"
            )

        for split in SPLITS:

            image_dir = DATASET / split / "images"
            label_dir = DATASET / split / "labels"

            if not image_dir.is_dir():
                raise SystemExit(
                    f"Folder tidak ditemukan: {image_dir}"
                )

            if not label_dir.is_dir():
                raise SystemExit(
                    f"Folder tidak ditemukan: {label_dir}"
                )

            for path in sorted(image_dir.iterdir()):

                if not path.is_file():
                    continue

                if path.suffix.lower() not in EXTENSIONS:
                    continue

                label = label_dir / f"{path.stem}.txt"

                if not label.is_file():

                    raise SystemExit(
                        f"Label tidak ditemukan: {path.name}"
                    )

                lines = [
                    line
                    for line in label.read_text(
                        encoding="utf-8-sig"
                    ).splitlines()
                    if line.strip()
                ]

                self.records.append({
                    "split": split,
                    "image": path.name,
                    "path": path,
                    "labels": lines,
                    "category": (
                        "positive"
                        if lines
                        else "negative"
                    ),
                })

        print("=" * 60)
        print("GOPET DATASET REVIEWER v1.1")
        print("=" * 60)
        print(f"Dataset: {DATASET}")
        print(f"Dataset loaded: {len(self.records)} images")

    # ======================================================
    # LOAD PREVIOUS RESULTS
    # ======================================================

    def load_results(self):

        if not REPORT.is_file():
            return

        with REPORT.open(
            "r",
            encoding="utf-8-sig",
            newline=""
        ) as file:

            reader = csv.DictReader(file)

            for row in reader:

                key = (
                    row["split"],
                    row["image"]
                )

                self.results[key] = row

        print(
            f"Previous review loaded: "
            f"{len(self.results)} records"
        )

    # ======================================================
    # SAVE RESULTS
    # ======================================================

    def save_results(self):

        REPORT.parent.mkdir(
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

        os.replace(
            temporary,
            REPORT
        )

    # ======================================================
    # BUILD USER INTERFACE
    # ======================================================

    def build_ui(self):

        style = ttk.Style()

        if "clam" in style.theme_names():
            style.theme_use("clam")

        style.configure(
            "TFrame",
            background="#F1F5F9"
        )

        style.configure(
            "TLabel",
            background="#F1F5F9",
            foreground="#0F172A",
            font=("Segoe UI", 9)
        )

        style.configure(
            "TButton",
            font=("Segoe UI", 9),
            padding=5
        )

        style.configure(
            "TCheckbutton",
            background="#F1F5F9",
            font=("Segoe UI", 9)
        )

        style.configure(
            "Horizontal.TProgressbar",
            background="#16A34A",
            troughcolor="#E2E8F0"
        )

        main = ttk.Frame(
            self.root,
            padding=10
        )

        main.pack(
            fill="both",
            expand=True
        )

        main.columnconfigure(0, weight=1)
        main.rowconfigure(3, weight=1)

        # --------------------------------------------------
        # HEADER
        # --------------------------------------------------

        header = ttk.Frame(main)

        header.grid(
            row=0,
            column=0,
            sticky="ew",
            pady=(0, 6)
        )

        ttk.Label(
            header,
            text="GoPet Dataset Reviewer",
            font=("Segoe UI", 18, "bold")
        ).pack(side="left")

        ttk.Label(
            header,
            text="v1.1 | Local Review Tool"
        ).pack(side="right")

        # --------------------------------------------------
        # FILTER TOOLBAR
        # --------------------------------------------------

        toolbar = ttk.Frame(main)

        toolbar.grid(
            row=1,
            column=0,
            sticky="ew",
            pady=5
        )

        self.filter_var = tk.StringVar(
            value="Kandidat negatif"
        )

        ttk.Label(
            toolbar,
            text="Kategori:"
        ).pack(side="left")

        category = ttk.Combobox(
            toolbar,
            textvariable=self.filter_var,
            values=[
                "Semua gambar",
                "Kandidat negatif",
                "Gambar beranotasi",
            ],
            state="readonly",
            width=21
        )

        category.pack(
            side="left",
            padx=6
        )

        category.bind(
            "<<ComboboxSelected>>",
            self.apply_filter
        )

        self.split_var = tk.StringVar(
            value="Semua"
        )

        ttk.Label(
            toolbar,
            text="Split:"
        ).pack(
            side="left",
            padx=(12, 0)
        )

        split_box = ttk.Combobox(
            toolbar,
            textvariable=self.split_var,
            values=[
                "Semua",
                *SPLITS
            ],
            state="readonly",
            width=9
        )

        split_box.pack(
            side="left",
            padx=6
        )

        split_box.bind(
            "<<ComboboxSelected>>",
            self.apply_filter
        )

        self.pending_var = tk.BooleanVar(
            value=True
        )

        ttk.Checkbutton(
            toolbar,
            text="Belum diperiksa",
            variable=self.pending_var,
            command=self.apply_filter
        ).pack(
            side="left",
            padx=10
        )

        # --------------------------------------------------
        # PROGRESS
        # --------------------------------------------------

        progress_frame = ttk.Frame(main)

        progress_frame.grid(
            row=2,
            column=0,
            sticky="ew",
            pady=(4, 8)
        )

        self.progress_label = ttk.Label(
            progress_frame
        )

        self.progress_label.pack(
            anchor="w"
        )

        self.progress = ttk.Progressbar(
            progress_frame,
            mode="determinate"
        )

        self.progress.pack(
            fill="x",
            pady=4
        )

        # --------------------------------------------------
        # MAIN CONTENT
        # --------------------------------------------------

        content = ttk.Frame(main)

        content.grid(
            row=3,
            column=0,
            sticky="nsew"
        )

        content.columnconfigure(
            0,
            weight=1,
            minsize=300
        )

        content.columnconfigure(
            1,
            weight=0
        )

        content.rowconfigure(
            0,
            weight=1
        )

        # --------------------------------------------------
        # LEFT PANEL: IMAGE VIEWER
        # --------------------------------------------------

        left = ttk.Frame(content)

        left.grid(
            row=0,
            column=0,
            sticky="nsew",
            padx=(0, 10)
        )

        left.columnconfigure(
            0,
            weight=1
        )

        left.rowconfigure(
            1,
            weight=1
        )

        self.info_label = ttk.Label(
            left,
            wraplength=550,
            font=("Segoe UI", 9)
        )

        self.info_label.grid(
            row=0,
            column=0,
            sticky="ew",
            pady=(0, 6)
        )

        self.image_canvas = tk.Canvas(
            left,
            bg="#111827",
            highlightthickness=0,
            width=1,
            height=1
        )

        self.image_canvas.grid(
            row=1,
            column=0,
            sticky="nsew"
        )

        self.image_canvas.bind(
            "<Configure>",
            self.on_resize
        )

        # --------------------------------------------------
        # IMAGE NAVIGATION
        # --------------------------------------------------

        navigation = ttk.Frame(left)

        navigation.grid(
            row=2,
            column=0,
            sticky="ew",
            pady=(6, 0)
        )

        ttk.Button(
            navigation,
            text="<< Sebelumnya",
            command=lambda: self.navigate(-1)
        ).pack(side="left")

        self.status_label = ttk.Label(
            navigation,
            text="Ready"
        )

        self.status_label.pack(
            side="left",
            expand=True
        )

        ttk.Button(
            navigation,
            text="Selanjutnya >>",
            command=lambda: self.navigate(1)
        ).pack(side="right")

        # --------------------------------------------------
        # RIGHT PANEL: REVIEW CONTROLS
        # --------------------------------------------------

        right = ttk.Frame(
            content,
            padding=8,
            width=320
        )

        right.grid(
            row=0,
            column=1,
            sticky="ns"
        )

        right.grid_propagate(False)

        right.columnconfigure(
            0,
            weight=1
        )

        ttk.Label(
            right,
            text="Pemeriksaan Dataset",
            font=("Segoe UI", 13, "bold")
        ).grid(
            row=0,
            column=0,
            sticky="w",
            pady=(0, 6)
        )

        ttk.Separator(
            right,
            orient="horizontal"
        ).grid(
            row=1,
            column=0,
            sticky="ew",
            pady=4
        )

        # --------------------------------------------------
        # BOUNDING BOX OPTION
        # --------------------------------------------------

        self.overlay_var = tk.BooleanVar(
            value=True
        )

        ttk.Checkbutton(
            right,
            text="Tampilkan bounding box",
            variable=self.overlay_var,
            command=self.show_image
        ).grid(
            row=2,
            column=0,
            sticky="w",
            pady=3
        )

        # --------------------------------------------------
        # WATERMARK OPTION
        # --------------------------------------------------

        self.watermark_var = tk.BooleanVar(
            value=False
        )

        ttk.Checkbutton(
            right,
            text="Terdapat watermark/logo",
            variable=self.watermark_var
        ).grid(
            row=3,
            column=0,
            sticky="w",
            pady=3
        )

        # --------------------------------------------------
        # IMAGE RIGHTS
        # --------------------------------------------------

        ttk.Label(
            right,
            text="Hak penggunaan:",
            font=("Segoe UI", 9, "bold")
        ).grid(
            row=4,
            column=0,
            sticky="w",
            pady=(8, 3)
        )

        self.rights_var = tk.StringVar(
            value="Belum diverifikasi"
        )

        ttk.Combobox(
            right,
            textvariable=self.rights_var,
            values=[
                "Belum diverifikasi",
                "Terverifikasi",
                "Tidak diizinkan",
            ],
            state="readonly"
        ).grid(
            row=5,
            column=0,
            sticky="ew"
        )

        # --------------------------------------------------
        # REVIEW NOTES
        # --------------------------------------------------

        ttk.Label(
            right,
            text="Catatan pemeriksaan:",
            font=("Segoe UI", 9, "bold")
        ).grid(
            row=6,
            column=0,
            sticky="w",
            pady=(8, 3)
        )

        self.notes = tk.Text(
            right,
            height=3,
            wrap="word",
            font=("Segoe UI", 9),
            bg="#FFFFFF",
            fg="#0F172A",
            relief="solid",
            borderwidth=1
        )

        self.notes.grid(
            row=7,
            column=0,
            sticky="ew"
        )

        # --------------------------------------------------
        # DECISION BUTTONS
        # --------------------------------------------------

        actions = ttk.Frame(right)

        actions.grid(
            row=8,
            column=0,
            sticky="ew",
            pady=(8, 4)
        )

        buttons = [
            (
                "TERIMA VISUAL",
                "accepted",
                "#15803D"
            ),
            (
                "TINJAU ULANG",
                "review",
                "#B45309"
            ),
            (
                "TOLAK GAMBAR",
                "rejected",
                "#B91C1C"
            ),
        ]

        for label, decision, color in buttons:

            tk.Button(
                actions,
                text=label,
                bg=color,
                fg="#FFFFFF",
                activebackground=color,
                activeforeground="#FFFFFF",
                font=("Segoe UI", 9, "bold"),
                relief="flat",
                cursor="hand2",
                pady=5,
                command=lambda d=decision: self.decide(d)
            ).pack(
                fill="x",
                pady=2
            )

        # --------------------------------------------------
        # REVIEW SUMMARY
        # --------------------------------------------------

        ttk.Separator(
            right,
            orient="horizontal"
        ).grid(
            row=9,
            column=0,
            sticky="ew",
            pady=5
        )

        self.summary_label = ttk.Label(
            right,
            justify="left",
            wraplength=290
        )

        self.summary_label.grid(
            row=10,
            column=0,
            sticky="w"
        )

        # --------------------------------------------------
        # FOOTER
        # --------------------------------------------------

        footer = ttk.Frame(main)

        footer.grid(
            row=4,
            column=0,
            sticky="ew",
            pady=(5, 0)
        )

        ttk.Label(
            footer,
            text="GoPet AI | Dataset asli tidak diubah"
        ).pack(side="left")

        ttk.Label(
            footer,
            text="Auto-save CSV aktif"
        ).pack(side="right")

    # ======================================================
    # APPLY DATASET FILTER
    # ======================================================

    def apply_filter(self, event=None):

        category = self.filter_var.get()
        selected_split = self.split_var.get()

        self.filtered = []

        for record in self.records:

            key = (
                record["split"],
                record["image"]
            )

            if selected_split != "Semua":

                if record["split"] != selected_split:
                    continue

            if category == "Kandidat negatif":

                if record["category"] != "negative":
                    continue

            if category == "Gambar beranotasi":

                if record["category"] != "positive":
                    continue

            if self.pending_var.get():

                if key in self.results:
                    continue

            self.filtered.append(record)

        self.index = 0

        self.show_record()

    # ======================================================
    # UPDATE PROGRESS
    # ======================================================

    def update_progress(self):

        valid_keys = {
            (
                record["split"],
                record["image"]
            )
            for record in self.records
        }

        valid_results = [
            result
            for key, result in self.results.items()
            if key in valid_keys
        ]

        completed = len(valid_results)
        total = len(self.records)

        counts = Counter(
            result["decision"]
            for result in valid_results
        )

        percentage = (
            completed / total * 100
            if total
            else 0
        )

        self.progress.configure(
            maximum=total,
            value=completed
        )

        self.progress_label.configure(
            text=(
                f"Progres keseluruhan: "
                f"{completed}/{total} diperiksa "
                f"({percentage:.1f}%)"
            )
        )

        self.summary_label.configure(
            text=(
                f"Terima visual : {counts['accepted']}\n"
                f"Tinjau ulang : {counts['review']}\n"
                f"Ditolak : {counts['rejected']}\n"
                f"Belum diperiksa : {total - completed}"
            )
        )

    # ======================================================
    # DISPLAY CURRENT RECORD
    # ======================================================

    def show_record(self):

        self.update_progress()

        self.notes.delete(
            "1.0",
            "end"
        )

        self.watermark_var.set(False)

        self.rights_var.set(
            "Belum diverifikasi"
        )

        if not self.filtered:

            self.image_canvas.delete("all")

            self.image_canvas.create_text(
                max(
                    1,
                    self.image_canvas.winfo_width()
                ) // 2,
                max(
                    1,
                    self.image_canvas.winfo_height()
                ) // 2,
                text="Tidak ada gambar pada filter ini.",
                fill="#FFFFFF",
                font=("Segoe UI", 12)
            )

            self.photo = None

            self.info_label.configure(
                text="Tidak ada gambar."
            )

            self.status_label.configure(
                text="Filter selesai"
            )

            return

        record = self.filtered[self.index]

        key = (
            record["split"],
            record["image"]
        )

        previous = self.results.get(
            key,
            {}
        )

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

        category = (
            "Beranotasi"
            if record["category"] == "positive"
            else "Kandidat negatif"
        )

        self.info_label.configure(
            text=(
                f"Split: {record['split'].upper()} | "
                f"Kategori: {category} | "
                f"Boxes: {len(record['labels'])}\n"
                f"File: {record['image']}"
            )
        )

        self.status_label.configure(
            text=(
                f"{self.index + 1}/{len(self.filtered)} | "
                f"{previous.get('decision', 'pending')}"
            )
        )

        self.show_image()

    # ======================================================
    # RESPONSIVE IMAGE RESIZE
    # ======================================================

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

        if self.filtered:
            self.show_image()

    # ======================================================
    # DISPLAY IMAGE AND BOUNDING BOX
    # ======================================================

    def show_image(self):

        if not self.filtered:
            return

        record = self.filtered[self.index]

        try:

            with Image.open(record["path"]) as source:

                image = source.convert("RGB")

            width, height = image.size

            if self.overlay_var.get():

                draw = ImageDraw.Draw(image)

                for line in record["labels"]:

                    parts = line.split()

                    class_id = int(parts[0])

                    x, y, w, h = map(
                        float,
                        parts[1:]
                    )

                    x1 = (x - w / 2) * width
                    y1 = (y - h / 2) * height

                    x2 = (x + w / 2) * width
                    y2 = (y + h / 2) * height

                    color = COLORS.get(
                        class_id,
                        "#FFFFFF"
                    )

                    draw.rectangle(
                        (
                            x1,
                            y1,
                            x2,
                            y2
                        ),
                        outline=color,
                        width=max(
                            3,
                            width // 150
                        )
                    )

                    draw.text(
                        (
                            max(0, x1),
                            max(0, y1 - 15)
                        ),
                        CLASSES.get(
                            class_id,
                            "unknown"
                        ),
                        fill=color,
                        stroke_width=1,
                        stroke_fill="black"
                    )

            canvas_width = max(
                1,
                self.image_canvas.winfo_width()
            )

            canvas_height = max(
                1,
                self.image_canvas.winfo_height()
            )

            target_width = max(
                1,
                canvas_width - 12
            )

            target_height = max(
                1,
                canvas_height - 12
            )

            image = ImageOps.contain(
                image,
                (
                    target_width,
                    target_height
                ),
                Image.Resampling.LANCZOS
            )

            self.photo = ImageTk.PhotoImage(
                image
            )

            self.image_canvas.delete("all")

            self.image_canvas.create_image(
                canvas_width // 2,
                canvas_height // 2,
                image=self.photo,
                anchor="center"
            )

        except Exception as error:

            self.image_canvas.delete("all")

            self.image_canvas.create_text(
                15,
                15,
                anchor="nw",
                fill="#FFFFFF",
                text=f"Gagal membuka gambar:\n{error}"
            )

    # ======================================================
    # IMAGE NAVIGATION
    # ======================================================

    def navigate(self, direction):

        if not self.filtered:
            return

        target = self.index + direction

        if 0 <= target < len(self.filtered):

            self.index = target

            self.show_record()

    # ======================================================
    # SAVE REVIEW DECISION
    # ======================================================

    def decide(self, decision):

        if not self.filtered:
            return

        record = self.filtered[self.index]

        key = (
            record["split"],
            record["image"]
        )

        notes = self.notes.get(
            "1.0",
            "end-1c"
        ).strip()

        if decision != "accepted" and not notes:

            messagebox.showwarning(
                "Catatan diperlukan",
                "Tuliskan alasan penolakan "
                "atau pemeriksaan ulang."
            )

            return

        if (
            self.rights_var.get() == "Tidak diizinkan"
            and decision == "accepted"
        ):

            messagebox.showwarning(
                "Hak penggunaan",
                "Gambar dengan hak penggunaan "
                "yang tidak diizinkan tidak boleh diterima."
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
                "yes"
                if self.watermark_var.get()
                else "no"
            ),
            "rights": self.rights_var.get(),
            "notes": notes,
            "reviewed_at": datetime.now().isoformat(),
        }

        try:

            self.save_results()

        except OSError as error:

            if previous is None:

                self.results.pop(
                    key,
                    None
                )

            else:

                self.results[key] = previous

            messagebox.showerror(
                "Gagal menyimpan",
                str(error)
            )

            return

        print(
            f"{decision.upper()} | "
            f"{record['split']} | "
            f"{record['image']}"
        )

        print(
            f"Saved: {REPORT}"
        )

        if self.pending_var.get():

            self.filtered.pop(
                self.index
            )

            if self.filtered:

                self.index = min(
                    self.index,
                    len(self.filtered) - 1
                )

            else:

                self.index = 0

        elif self.index < len(self.filtered) - 1:

            self.index += 1

        self.show_record()


# ==========================================================
# RUN APPLICATION
# ==========================================================

if __name__ == "__main__":

    root = tk.Tk()

    app = DatasetReviewer(root)

    root.mainloop()
