# Model AI — GoPet Wound Detection V3

## Tujuan dan pemilihan metode

Object detection dipilih karena perlu lokasi area potensial luka, bukan hanya label gambar. YOLOv8n menawarkan model satu tahap yang ringkas untuk prototipe dengan bounding box. Tidak ada eksperimen pembanding arsitektur lain yang membuktikan YOLO paling unggul untuk luka hewan. Pemilihan V3 dilakukan berdasarkan validasi, bukan test set.

## Dataset

Sumber: PetPulse (2026), *newwound2 Dataset*, Roboflow Universe, versi 1, https://universe.roboflow.com/petpulse-vctdq/newwound2 . Lisensi yang dinyatakan pada dataset: CC BY 4.0; hak tiap foto belum diverifikasi. Jangan redistribusikan foto atau bobot turunan sebelum meninjau hak dan lisensi terkait. Kelas minor-wound dan severe-wound digabung menjadi `wound` (ID 0). Foto tanpa anotasi diperlakukan sebagai negatif dataset, bukan bukti hewan sehat.

720 gambar ekspor awal; audit struktur, kemiripan pHash, review visual, watermark dan potensi kebocoran antarsplit menghasilkan 261 gambar baseline. Satu gambar test yang terkait foto stok dikeluarkan sebelum evaluasi final (`cat18_jpg.rf.6cbb5bf0faf5fc4a868c62fe8d163610.jpg`). Dataset final evaluasi 260 gambar.

| Split | Gambar | Positif | Negatif | Box |
|---|---:|---:|---:|---:|
| Train |191|124|67|151|
| Validation |48|26|22|30|
| Test final |21|7|14|9|
| Total |260|157|103|190|

Audit pHash tidak menjamin semua duplikat atau kebocoran telah dihilangkan. Data berukuran kecil, banyak variasi augmentasi, dominasi kucing dan hak individual belum terverifikasi.

## Training dan pemilihan

Training Colab Tesla T4, seed 42, pretrained YOLOv8n. V1 640, 100 epoch maksimum, best 57; V2 640 AdamW, best 21; V3 960, batch 8, freeze 10, AdamW lr0 0.0005, maksimum 60 epoch, best 22, berhenti 37. V3 menggunakan augmentasi ringan (mosaic/mixup/copy-paste 0, degrees 3, translate .05, scale .15, fliplr .5). Perubahan beberapa hyperparameter sekaligus bukan ablation study.

| Model / ukuran evaluasi | Precision % | Recall % | F1 % | mAP50 % | mAP50–95 % |
|---|---:|---:|---:|---:|---:|
| V1 / 640 |34.353|36.632|35.456|19.993|6.987|
| V2 / 640 |36.981|36.667|36.823|28.469|7.941|
| V3 / 640 |54.860|36.667|43.955|31.249|10.201|
| V3 / 960 |42.537|30.000|35.185|25.174|9.153|

V3@640 dipilih karena mAP validasi terbaik di antara konfigurasi yang diuji. Evaluasi deteksi menggunakan conf .001, IoU NMS .7. Precision/recall evaluasi bukan otomatis pada threshold deployment .25.

## Test final dan deployment

Evaluasi deteksi Colab (21 gambar, 9 box): precision 31.087%, recall 22.222%, F1 25.918%, mAP50 15.854%, mAP50–95 8.488%. Angka ini berasal dari catatan eksperimen sebelumnya; simpan arsip Colab sebagai bukti terpisah.

Regresi API CPU pada threshold .25: TP 1, TN 14, FP 0, FN 6; accuracy 71.43%, precision 100%, recall 14.29%, specificity 100%, F1 25%. Ini klasifikasi keberadaan deteksi pada tingkat gambar, tanpa pencocokan IoU; tidak setara mAP. Baseline selalu negatif 66.67% accuracy. Precision 100% hanya dari satu prediksi positif. Enam dari tujuh gambar positif terlewat.

Model: `wound-yolov8n-v3-experimental`, `best.pt`, 6570538 bytes. SHA256: `c5bccbe4f9d4efff5597f87919e65693d99941cae7654a05f3935597f4334ef9`. Input 640, CPU, 2 thread. Confidence bukan severity atau probabilitas terkalibrasi. Tidak ada validasi klinis. Model hanya untuk demonstrasi akademik; jangan mengandalkan hasil negatif untuk menunda pemeriksaan.
