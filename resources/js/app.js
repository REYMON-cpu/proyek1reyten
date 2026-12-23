import Alpine from 'alpinejs';
import { animate as gerak, inView, stagger as jedaGerak } from 'motion'; // motion.dev → animasi muncul & perpindahan
import { animate as anime } from 'animejs'; // anime.js → grafik, angka, rute GPS

const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* =========================================================
 * Rumus jarak & biaya (sama dengan app/Support/GeoJarak.php)
 * ========================================================= */
function jarakKm(a, b) {
    const R = 6371;
    const rad = (d) => (d * Math.PI) / 180;
    const dLat = rad(b.lat - a.lat);
    const dLng = rad(b.lng - a.lng);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;
    const km = R * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h)) * 1.28;
    return Math.max(0.5, Number(km.toFixed(1)));
}

const etaMenit = (km) => Math.max(6, Math.round(km * 3.8 + 4));

function ongkosTransport(km) {
    const raw = 10000 + Math.max(0, km - 1.5) * 3000;
    return Math.max(10000, Math.round(raw / 500) * 500);
}

window.rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

/* =========================================================
 * Konfigurator Cepat di beranda:
 * pilih jenis anabul + layanan + area → tampil mitra terdekat
 * ========================================================= */
Alpine.data('konfigurator', (mitra, lokasi, urlPesan, urlChat) => ({
    hewan: 'Kucing',
    jenis: 'Dokter Hewan',
    lokasiIdx: 0,

    get hasil() {
        const titik = lokasi[this.lokasiIdx] ?? lokasi[0];
        const kataKunci = this.hewan.toLowerCase();

        const urut = mitra
            .filter((m) => m.jenis === this.jenis)
            .map((m) => {
                const km = jarakKm({ lat: m.lat, lng: m.lng }, titik);
                const skorStatus = m.status === 'Tersedia' ? 0 : m.status === 'Dalam Perjalanan' ? 2 : 4;
                const cocok = `${m.spesialis} ${m.bio}`.toLowerCase().includes(kataKunci) ? -0.8 : 0;
                return { ...m, km, eta: etaMenit(km), transport: ongkosTransport(km), skor: skorStatus + km + cocok };
            })
            .sort((a, b) => a.skor - b.skor);

        return urut[0] ?? null;
    },

    namaPendek(nama) {
        return nama.split(' ').slice(0, 2).join(' ');
    },

    linkPesan() {
        return this.hasil ? `${urlPesan}?mitra=${this.hasil.id}&lokasi=${this.lokasiIdx}` : urlPesan;
    },

    linkChat() {
        return this.hasil ? `${urlChat}?mitra=${this.hasil.id}` : urlChat;
    },
}));

/* =========================================================
 * Pencarian & filter kategori direktori mitra
 * ========================================================= */
Alpine.data('direktoriMitra', (daftar) => ({
    cari: '',
    kategori: 'Semua',

    get sedangFilter() {
        return this.cari.trim() !== '' || this.kategori !== 'Semua';
    },

    cocok(jenis, teks) {
        const q = this.cari.trim().toLowerCase();
        return (this.kategori === 'Semua' || jenis === this.kategori) && (!q || teks.includes(q));
    },

    get jumlahCocok() {
        return daftar.filter((m) => this.cocok(m.jenis, m.teks)).length;
    },
}));

/* Angka yang naik pelan (misal 0 → 500+) — anime.js */
Alpine.data('angkaNaik', (target, akhiran = '', formatRupiah = false) => ({
    tampil: (formatRupiah ? rupiah(target) : target.toLocaleString('id-ID')) + akhiran,
    init() {
        if (kurangiGerak) return;
        const nilai = { n: 0 };
        const tulis = (n) => (formatRupiah ? rupiah(Math.round(n)) : Math.round(n).toLocaleString('id-ID')) + akhiran;
        this.tampil = tulis(0);
        inView(this.$el, () => {
            anime(nilai, {
                n: target,
                duration: 850,
                ease: 'outExpo',
                onUpdate: () => (this.tampil = tulis(nilai.n)),
            });
        });
    },
}));

/* =========================================================
 * Halaman Pesan Kunjungan (3 langkah)
 * Angka di sini hanya untuk tampilan. Server menghitung ulang semuanya.
 * ========================================================= */
Alpine.data('checkout', (cfg) => ({
    step: cfg.stepAwal,
    lokasiIdx: cfg.nilai.lokasi,
    kategori: cfg.nilai.kategori,
    mitraId: cfg.nilai.mitra,
    layananId: cfg.nilai.layanan,
    hewanMode: cfg.nilai.hewanMode,
    hewanId: cfg.nilai.hewan,
    baru: cfg.nilai.baru,
    tanggal: cfg.nilai.tanggal,
    jam: cfg.nilai.jam,
    alamat: cfg.nilai.alamat,
    patokan: cfg.nilai.patokan,
    keluhan: cfg.nilai.keluhan,
    metode: cfg.nilai.metode,
    galat: null,
    mengirim: false,
    tersalin: false,

    init() {
        // Mitra dari link tidak cocok / tidak ada → pilih yang terdekat
        const awal = cfg.mitra.find((m) => m.id === this.mitraId && m.bisaDipesan);
        if (awal) {
            this.kategori = awal.jenis;
        } else {
            this.pilihTerdekat();
        }
        this.sesuaikanLayanan();
        if (!this.alamat) this.alamat = cfg.lokasi[this.lokasiIdx]?.alamat ?? '';

        // Panel langkah bergeser halus saat pindah langkah (motion.dev)
        this.$watch('step', (n) => this.$nextTick(() => {
            const panel = this.$root.querySelector(`[data-langkah="${n}"]`);
            if (panel && !kurangiGerak) gerak(panel, { opacity: [0, 1], x: [16, 0] }, { duration: 0.25, ease: 'easeOut' });
        }));
    },

    get titik() {
        return cfg.lokasi[this.lokasiIdx] ?? cfg.lokasi[0];
    },

    /** Mitra satu kategori, urut: yang bisa dipesan & tersedia dulu, lalu yang terdekat */
    get urutanMitra() {
        return cfg.mitra
            .filter((m) => m.jenis === this.kategori)
            .map((m) => {
                const km = jarakKm({ lat: m.lat ?? -6.9175, lng: m.lng ?? 107.6191 }, this.titik);
                const skorStatus = !m.bisaDipesan ? 10 : m.status === 'Tersedia' ? 0 : 2;
                return { ...m, km, eta: etaMenit(km), transport: ongkosTransport(km), skor: skorStatus + km };
            })
            .sort((a, b) => a.skor - b.skor);
    },

    get mitra() {
        return this.urutanMitra.find((m) => m.id === this.mitraId) ?? null;
    },

    get layananCocok() {
        return cfg.layanan.filter((l) => l.kategori === this.kategori);
    },

    get hewanTerpilih() {
        return cfg.hewan.find((h) => h.id === this.hewanId) ?? null;
    },

    get total() {
        return this.mitra ? this.mitra.tarif + this.mitra.transport + cfg.biayaPlatform : 0;
    },

    get tunai() {
        return this.metode === 'Tunai (Cash)';
    },

    gantiKategori(kat) {
        this.kategori = kat;
        this.pilihTerdekat();
        this.sesuaikanLayanan();
    },

    gantiLokasi() {
        this.alamat = this.titik.alamat;
        // Mitra yang dipilih tetap, hanya jarak & ongkos yang berubah
    },

    pilihTerdekat() {
        this.mitraId = this.urutanMitra.find((m) => m.bisaDipesan)?.id ?? null;
    },

    pilihMitra(m) {
        if (!m.bisaDipesan) return;
        this.mitraId = m.id;
    },

    sesuaikanLayanan() {
        if (!this.layananCocok.some((l) => l.id === this.layananId)) {
            this.layananId = this.layananCocok[0]?.id ?? null;
        }
    },

    hariIni() {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    },

    keAtas() {
        this.$nextTick(() => this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    },

    lanjut1() {
        this.galat = null;
        if (!this.mitraId) {
            this.galat = 'Pilih dokter hewan / pet sitter terlebih dahulu.';
        } else if (!this.layananId) {
            this.galat = 'Pilih jenis layanan terlebih dahulu.';
        } else if (this.hewanMode === 'pilih' && !this.hewanId) {
            this.galat = 'Pilih hewan peliharaan yang akan dirawat.';
        } else if (this.hewanMode === 'baru' && (!this.baru.nama_hewan.trim() || !this.baru.umur.trim())) {
            this.galat = 'Mohon isi nama dan umur anabul terlebih dahulu.';
        }
        if (!this.galat) this.step = 2;
        this.keAtas();
    },

    lanjut2() {
        this.galat = null;
        const sekarang = new Date();
        const jamSekarang = `${String(sekarang.getHours()).padStart(2, '0')}:${String(sekarang.getMinutes()).padStart(2, '0')}`;

        if (!this.tanggal || !this.alamat.trim()) {
            this.galat = 'Mohon lengkapi tanggal kunjungan dan alamat lengkap.';
        } else if (this.tanggal < this.hariIni()) {
            this.galat = 'Tanggal kunjungan tidak boleh sebelum hari ini.';
        } else if (this.tanggal === this.hariIni() && this.jam.slice(0, 5) <= jamSekarang) {
            this.galat = `Jam ${this.jam} hari ini sudah lewat. Pilih jam lain atau tanggal besok.`;
        }
        if (!this.galat) this.step = 3;
        this.keAtas();
    },

    kembali() {
        this.galat = null;
        this.step = Math.max(1, this.step - 1);
        this.keAtas();
    },

    salinVa(nomor) {
        navigator.clipboard?.writeText(nomor.replace(/\s/g, ''));
        this.tersalin = true;
        setTimeout(() => (this.tersalin = false), 1800);
    },
}));

/* =========================================================
 * Halaman Riwayat: tab, pencarian, filter, modal ulasan & batal
 * ========================================================= */
Alpine.data('riwayat', (tabAwal, modalAwal = null) => ({
    tab: tabAwal,
    cari: '',
    filterStatus: 'Semua',
    filterHewan: 'Semua',
    modal: modalAwal, // { jenis: 'ulas' | 'batal', url, judul, sub }
    rating: 5,

    cocokPesanan(status, teks) {
        const q = this.cari.trim().toLowerCase();
        const aktif = !['Selesai', 'Dibatalkan'].includes(status);
        const okStatus =
            this.filterStatus === 'Semua' ||
            (this.filterStatus === 'Aktif' && aktif) ||
            (this.filterStatus === 'Selesai' && status === 'Selesai') ||
            (this.filterStatus === 'Dibatalkan' && status === 'Dibatalkan');
        return okStatus && (!q || teks.includes(q));
    },

    cocokMedis(hewan, teks) {
        const q = this.cari.trim().toLowerCase();
        return (this.filterHewan === 'Semua' || hewan === this.filterHewan) && (!q || teks.includes(q));
    },

    init() {
        // Panel tab muncul halus setiap kali tab diganti (motion.dev)
        this.$watch('tab', (t) => this.$nextTick(() => {
            const panel = this.$root.querySelector(`[data-tab-panel="${t}"]`);
            if (panel && !kurangiGerak) {
                gerak(panel, { opacity: [0, 1], y: [10, 0] }, { duration: 0.22, ease: 'easeOut' });
                window.putarUlangGrafik(panel); // grafik tumbuh lagi saat kembali ke tab ini
            }
        }));
    },

    bukaModal(data) {
        this.rating = 5;
        this.modal = data;
    },
}));

/* =========================================================
 * Widget chat melayang (pemilik ↔ dokter / pet sitter)
 * Data diambil dari server lewat fetch JSON dan diperbarui tiap 4 detik.
 * ========================================================= */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function ambilJson(url, opsi = {}) {
    // `...opsi` dulu, baru headers: kalau dibalik, headers dari opsi menimpa token CSRF (→ 419)
    const res = await fetch(url, {
        credentials: 'same-origin',
        ...opsi,
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf(), ...(opsi.headers ?? {}) },
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const pesan = {
            419: 'Sesi kedaluwarsa. Muat ulang halaman (F5) lalu coba lagi.',
            429: 'Terlalu banyak pesan dalam waktu singkat. Tunggu sebentar.',
        }[res.status];
        throw new Error(pesan || data.message || `Terjadi kesalahan (kode ${res.status}), coba lagi.`);
    }
    return data;
}

Alpine.data('chatWidget', (cfg) => ({
    buka: false,
    daftar: [],
    aktifId: null,
    pesan: [],
    draft: '',
    mengirim: false,
    galat: null,
    daftarHp: false,
    totalBelumDibaca: cfg.belumDibaca ?? 0,
    _hitung: 0,

    init() {
        window.addEventListener('buka-chat', (e) => this.bukaChat(e.detail?.lawan ?? null));
        if (cfg.bukaAwal) this.bukaChat(cfg.bukaAwal === true ? null : cfg.bukaAwal);
        else this.muatDaftar();

        // Saat jendela terbuka: cek pesan baru tiap 4 detik. Saat tertutup: cek badge tiap 20 detik.
        setInterval(() => {
            this._hitung++;
            if (this.buka) {
                if (this.aktifId) this.muatPesan(true);
                if (this._hitung % 3 === 0) this.muatDaftar();
            } else if (this._hitung % 5 === 0) {
                this.muatDaftar();
            }
        }, 4000);
    },

    get aktif() {
        return this.daftar.find((d) => d.id === this.aktifId) ?? null;
    },

    async bukaChat(lawan = null) {
        this.buka = true;
        await this.muatDaftar();
        const tujuan = lawan ?? this.aktifId ?? this.daftar[0]?.id ?? null;
        if (tujuan) await this.pilih(tujuan);
        if (!kurangiGerak) this.$nextTick(() => this.$refs.panel && gerak(this.$refs.panel, { opacity: [0, 1], scale: [0.95, 1], y: [20, 0] }, { type: 'spring', stiffness: 340, damping: 28 }));
    },

    async muatDaftar() {
        try {
            const data = await ambilJson(cfg.urlDaftar);
            this.daftar = data.daftar;
            this.totalBelumDibaca = data.totalBelumDibaca;
        } catch (e) {
            this.galat = e.message;
        }
    },

    async pilih(id) {
        this.aktifId = id;
        this.pesan = [];
        this.galat = null;
        this.daftarHp = false;
        await this.muatPesan(false);
        await this.muatDaftar(); // badge berkurang karena pesan sudah dibaca
    },

    async muatPesan(hanyaBaru) {
        if (!this.aktifId) return;
        const idTerakhir = hanyaBaru && this.pesan.length ? this.pesan[this.pesan.length - 1].id : 0;
        try {
            const url = cfg.urlPesan.replace('__ID__', this.aktifId) + (idTerakhir ? `?setelah=${idTerakhir}` : '');
            const data = await ambilJson(url);
            if (data.pesan.length) {
                this.pesan.push(...data.pesan);
                this.gulirKeBawah();
            }
        } catch (e) {
            this.galat = e.message;
        }
    },

    async kirim(teks = null) {
        const isi = (teks ?? this.draft).trim();
        if (!isi || !this.aktifId || this.mengirim) return;
        this.mengirim = true;
        this.galat = null;
        try {
            // Ambil dulu pesan baru dari lawan supaya urutannya tidak loncat
            await this.muatPesan(true);
            const data = await ambilJson(cfg.urlPesan.replace('__ID__', this.aktifId), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ pesan: isi }),
            });
            this.pesan.push(data.pesan);
            if (!teks) this.draft = '';
            this.gulirKeBawah();
            this.muatDaftar();
        } catch (e) {
            this.galat = e.message;
        } finally {
            this.mengirim = false;
        }
    },

    gulirKeBawah() {
        this.$nextTick(() => {
            const el = this.$refs.isi;
            if (el) el.scrollTop = el.scrollHeight;
        });
    },
}));

/* =========================================================
 * Peta Lacak GPS (Leaflet + OpenStreetMap, tanpa API key)
 * Penanda mitra digeser halus dengan anime.js setiap ada posisi baru.
 * ========================================================= */
Alpine.data('lacakGps', (cfg) => {
    // Objek peta disimpan di luar data Alpine (supaya tidak dibungkus Proxy reaktif)
    let peta = null;

    return {
        posisi: cfg.posisi,
        siap: false,
        pakaiGoogle: false,
        jenis: 'peta',

        get persen() {
            return Math.round((this.posisi?.progress ?? 0) * 100);
        },

        async init() {
            // Pakai Google Maps asli kalau ada API key; kalau gagal / tidak ada → peta gratis gaya Google
            if (cfg.googleKey) {
                try {
                    peta = await buatPetaGoogle(this.$refs.peta, cfg, this.posisi);
                    this.pakaiGoogle = true;
                } catch (e) {
                    console.warn('Google Maps gagal dimuat, memakai peta gratis.', e);
                    this.$refs.peta.innerHTML = '';
                }
            }
            if (!peta) peta = await buatPetaLeaflet(this.$refs.peta, cfg, this.posisi);
            this.siap = true;

            // Rute masih garis lurus (server gagal ambil rute jalan) → ambil dari browser
            if (cfg.rute.length <= 6) this.ambilRuteJalan();

            if (cfg.status === 'Dalam Perjalanan') setInterval(() => this.perbarui(), 5000);
        },

        async ambilRuteJalan() {
            try {
                const a = cfg.rute[0];
                const b = cfg.tujuan;
                const res = await fetch(`https://router.project-osrm.org/route/v1/driving/${a.lng},${a.lat};${b.lng},${b.lat}?overview=full&geometries=geojson`);
                const rute = (await res.json()).routes?.[0];
                if (!rute) return;

                let titik = rute.geometry.coordinates.map(([lng, lat]) => ({ lat: +lat.toFixed(6), lng: +lng.toFixed(6) }));
                if (titik.length > 150) titik = Array.from({ length: 150 }, (_, i) => titik[Math.round((i * (titik.length - 1)) / 149)]);
                peta.gantiRute(titik);

                // Simpan ke server supaya posisi mitra ikut berjalan di jalan raya
                await ambilJson(cfg.urlRute, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ titik, jarak_km: rute.distance / 1000 }),
                });
                const baru = await ambilJson(cfg.urlPosisi);
                peta.geserPenanda(baru.lat, baru.lng);
                this.posisi = baru;
            } catch (e) {
                console.warn('Rute jalan tidak bisa diambil, tetap memakai garis sederhana.', e);
            }
        },

        gantiJenis(jenis) {
            this.jenis = jenis;
            peta?.gantiJenis(jenis);
        },

        pusatkan() {
            peta?.pusatkan();
        },

        layarPenuh() {
            const el = this.$refs.bingkai;
            if (document.fullscreenElement) document.exitFullscreen();
            else el.requestFullscreen?.();
            setTimeout(() => peta?.segarkan(), 300);
        },

        async perbarui() {
            try {
                const baru = await ambilJson(cfg.urlPosisi);
                if (baru.status !== this.posisi.status) {
                    window.location.reload(); // status berubah (misal mitra sudah mulai layanan)
                    return;
                }
                const titik = { ...peta.posisiPenanda() };
                anime(titik, {
                    lat: baru.lat,
                    lng: baru.lng,
                    duration: 1200,
                    ease: 'inOutSine',
                    onUpdate: () => peta.geserPenanda(titik.lat, titik.lng),
                });
                this.posisi = baru;
            } catch (e) {
                // Tandai data lama jika koneksi putus.
                if (this.posisi.status === 'Dalam Perjalanan') {
                    this.posisi = {...this.posisi, sumber: this.posisi.sumber === 'gps' ? 'gps-lama' : this.posisi.sumber, eta: null, jarak: null, tiba: false};
                }
            }
        },
    };
});

/* --- Isi HTML penanda (dipakai Google Maps & Leaflet) --- */
const htmlPenanda = {
    klinik: (nama) => `<div style="display:flex;flex-direction:column;align-items:center;transform:translateY(4px)"><div style="padding:3px 8px;border-radius:6px;background:#202124;color:#fff;font:700 11px/1.3 'Plus Jakarta Sans',sans-serif;white-space:nowrap;margin-bottom:4px;box-shadow:0 1px 3px rgba(0,0,0,.3)">${nama}</div><div style="width:30px;height:30px;border-radius:50%;background:#202124;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="#fff" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg></div></div>`,
    rumah: () => `<svg viewBox="0 0 27 43" width="30" height="46" style="filter:drop-shadow(0 2px 2px rgba(0,0,0,.3))"><path d="M13.5 0C6 0 0 6 0 13.4 0 23.5 13.5 43 13.5 43S27 23.5 27 13.4C27 6 21 0 13.5 0z" fill="#EA4335"/><path d="M13.5 0C6 0 0 6 0 13.4 0 23.5 13.5 43 13.5 43S27 23.5 27 13.4C27 6 21 0 13.5 0z" fill="none" stroke="#B31412" stroke-width="1"/><circle cx="13.5" cy="13.5" r="5" fill="#B31412"/></svg>`,
    mitra: (nama, foto) => `<div style="display:flex;flex-direction:column;align-items:center"><div style="padding:3px 8px;border-radius:6px;background:#14533C;color:#fff;font:700 11px/1.3 'Plus Jakarta Sans',sans-serif;white-space:nowrap;margin-bottom:4px;box-shadow:0 1px 3px rgba(0,0,0,.3)">${nama}</div><img src="${foto}" alt="" style="width:42px;height:42px;border-radius:50%;border:3px solid #14533C;object-fit:cover;background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.35)"></div>`,
};

function elemen(html) {
    const div = document.createElement('div');
    div.innerHTML = html;
    return div.firstElementChild;
}

/* --- Google Maps asli (butuh GOOGLE_MAPS_KEY di .env) --- */
function muatGoogleMaps(key) {
    if (window.google?.maps?.importLibrary) return Promise.resolve();
    return new Promise((resolve, reject) => {
        window.__gopetGmapsSiap = resolve;
        window.gm_authFailure = () => reject(new Error('API key Google Maps ditolak'));
        const s = document.createElement('script');
        s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&v=weekly&language=id&region=ID&loading=async&callback=__gopetGmapsSiap`;
        s.async = true;
        s.onerror = () => reject(new Error('Skrip Google Maps tidak bisa dimuat'));
        document.head.appendChild(s);
        setTimeout(() => reject(new Error('Google Maps terlalu lama dimuat')), 10000);
    });
}

async function buatPetaGoogle(wadah, cfg, posisi) {
    await muatGoogleMaps(cfg.googleKey);
    const { Map } = await google.maps.importLibrary('maps');
    const { AdvancedMarkerElement } = await google.maps.importLibrary('marker');

    const map = new Map(wadah, {
        mapId: 'DEMO_MAP_ID', // wajib untuk AdvancedMarker; bisa diganti Map ID sendiri
        center: posisi,
        zoom: 14,
        mapTypeControl: true,
        mapTypeControlOptions: { position: google.maps.ControlPosition.TOP_LEFT },
        fullscreenControl: true,
        streetViewControl: true,
        gestureHandling: 'cooperative',
    });

    const garis = cfg.rute.map((t) => ({ lat: t.lat, lng: t.lng }));
    const garisRute = new google.maps.Polyline({ path: garis, map, strokeColor: '#14533C', strokeOpacity: 0.95, strokeWeight: 6 });

    new AdvancedMarkerElement({ map, position: cfg.asal, content: elemen(htmlPenanda.klinik(cfg.namaKlinik)), title: cfg.namaKlinik });
    new AdvancedMarkerElement({ map, position: cfg.tujuan, content: elemen(htmlPenanda.rumah()), title: 'Rumah Anda' });
    const penanda = new AdvancedMarkerElement({ map, position: posisi, content: elemen(htmlPenanda.mitra(cfg.namaMitra, cfg.foto)), zIndex: 1000, title: cfg.namaMitra });

    const batas = new google.maps.LatLngBounds();
    [cfg.asal, cfg.tujuan, posisi].forEach((t) => batas.extend(t));
    map.fitBounds(batas, 70);

    const ambilPos = () => {
        const p = penanda.position;
        return typeof p.lat === 'function' ? { lat: p.lat(), lng: p.lng() } : { lat: p.lat, lng: p.lng };
    };

    return {
        posisiPenanda: ambilPos,
        geserPenanda: (lat, lng) => (penanda.position = { lat, lng }),
        gantiRute: (titik) => garisRute.setPath(titik),
        gantiJenis: (j) => map.setMapTypeId(j === 'satelit' ? 'hybrid' : 'roadmap'),
        pusatkan: () => map.panTo(ambilPos()),
        segarkan: () => {},
    };
}

/* --- Peta gratis (Leaflet) dengan tampilan mirip Google Maps --- */
async function buatPetaLeaflet(wadah, cfg, posisi) {
    const { default: L } = await import('leaflet');
    await import('leaflet/dist/leaflet.css');

    const map = L.map(wadah, { zoomControl: false, scrollWheelZoom: false, attributionControl: true });
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    map.attributionControl.setPrefix(false);

    // "Peta": Esri World Street Map (gratis tanpa API key, gayanya mirip Google Maps)
    const esri = (layanan, opsi = {}) => L.tileLayer(`https://server.arcgisonline.com/ArcGIS/rest/services/${layanan}/MapServer/tile/{z}/{y}/{x}`, { maxZoom: 19, ...opsi });
    let lapisanPeta = esri('World_Street_Map', { attribution: 'Peta &copy; Esri, OpenStreetMap' });
    // "Satelit": citra Esri + nama jalan & tempat di atasnya
    const lapisanSatelit = L.layerGroup([
        esri('World_Imagery', { attribution: 'Citra &copy; Esri' }),
        esri('Reference/World_Transportation'),
        esri('Reference/World_Boundaries_and_Places'),
    ]);

    // Kalau server Esri gagal dimuat, pindah otomatis ke OpenStreetMap
    let gagal = 0;
    lapisanPeta.on('tileerror', () => {
        if (++gagal !== 4) return;
        map.removeLayer(lapisanPeta);
        lapisanPeta = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    });
    lapisanPeta.addTo(map);

    const ikon = (html, ukuran, jangkar) => L.divIcon({ html, className: '', iconSize: ukuran, iconAnchor: jangkar ?? [ukuran[0] / 2, ukuran[1]] });

    // Rute gaya Google: garis tebal dengan pinggiran lebih gelap
    const garis = cfg.rute.map((t) => [t.lat, t.lng]);
    const garisLuar = L.polyline(garis, { color: '#0B3B2A', weight: 9, opacity: 0.9, lineCap: 'round', lineJoin: 'round' }).addTo(map);
    const garisDalam = L.polyline(garis, { color: '#1E8A5F', weight: 6, opacity: 1, lineCap: 'round', lineJoin: 'round' }).addTo(map);

    L.marker([cfg.asal.lat, cfg.asal.lng], { icon: ikon(htmlPenanda.klinik(cfg.namaKlinik), [160, 56]) }).addTo(map);
    L.marker([cfg.tujuan.lat, cfg.tujuan.lng], { icon: ikon(htmlPenanda.rumah(), [30, 46]), title: 'Rumah Anda' }).addTo(map);
    const penanda = L.marker([posisi.lat, posisi.lng], { zIndexOffset: 1000, icon: ikon(htmlPenanda.mitra(cfg.namaMitra, cfg.foto), [160, 70]) }).addTo(map);

    map.fitBounds(L.latLngBounds([[cfg.asal.lat, cfg.asal.lng], [cfg.tujuan.lat, cfg.tujuan.lng], [posisi.lat, posisi.lng]]), { padding: [70, 70] });

    return {
        posisiPenanda: () => {
            const p = penanda.getLatLng();
            return { lat: p.lat, lng: p.lng };
        },
        geserPenanda: (lat, lng) => penanda.setLatLng([lat, lng]),
        gantiRute: (titik) => {
            const g = titik.map((t) => [t.lat, t.lng]);
            garisLuar.setLatLngs(g);
            garisDalam.setLatLngs(g);
        },
        gantiJenis: (j) => {
            if (j === 'satelit') {
                map.removeLayer(lapisanPeta);
                lapisanSatelit.addTo(map);
            } else {
                map.removeLayer(lapisanSatelit);
                lapisanPeta.addTo(map);
            }
        },
        pusatkan: () => map.panTo(penanda.getLatLng()),
        segarkan: () => map.invalidateSize(),
    };
}

/* =========================================================
 * Cek Luka: sistem pakar MYCIN Certainty Factor
 * Rumus & basis pengetahuan sama dengan app/Support/SistemPakar.php.
 * Di sini hanya untuk tampilan langsung; hasil yang disimpan dihitung ulang server.
 * ========================================================= */
Alpine.data('cekLuka', (cfg) => ({
    pakar: cfg.pakar,
    anabul: String(cfg.awal.anabul),
    lokasiIdx: cfg.awal.lokasi,
    visual: cfg.awal.visual,
    jawaban: { ...cfg.awal.jawaban },
    dokterId: cfg.awal.dokter,
    fotoUrl: '',
    fotoNama: '',
    fotoKb: 0,
    fotoGalat: '',
    sedangSkrining: false,
    aksiSkrining: 'simpan',
    tampilJejak: false,
    persenTampil: 0,

    init() {
        if (!this.dokterId || !this.dokterUrut.some((d) => d.id === this.dokterId)) this.dokterId = this.dokterUrut[0]?.id ?? null;
        // Ganti area → otomatis sorot dokter terdekat yang tersedia
        this.$watch('lokasiIdx', () => (this.dokterId = this.dokterUrut[0]?.id ?? null));
        // Angka keyakinan "berlari" ke nilai baru (anime.js)
        this.persenTampil = this.hasil.utama.persen;
        this.$watch('hasil.utama.persen', (baru) => {
            if (kurangiGerak) return (this.persenTampil = baru);
            const n = { v: this.persenTampil };
            anime(n, { v: baru, duration: 500, ease: 'outExpo', onUpdate: () => (this.persenTampil = Math.round(n.v)) });
        });
    },

    get hasil() {
        const { kategori, gejala, visual: v } = this.pakar;
        const kandidat = Object.entries(kategori).map(([id, kat]) => {
            const cfPakarVisual = id === this.visual ? v.cocok : v.lain;
            let cf = +(cfPakarVisual * v.user).toFixed(4);
            const jejak = [{ kode: 'V01', label: `Klasifikasi Visual: ${id === this.visual ? 'Cocok Utama' : 'Kemiripan Sekunder'}`, cfPakar: cfPakarVisual, cfUser: v.user, cfHasil: cf, cfGabungan: cf }];
            Object.entries(gejala).forEach(([kode, g]) => {
                const cfUser = Number(this.jawaban[kode] ?? 0);
                if (cfUser <= 0) return;
                const cfAturan = +(g.bobot[id] * cfUser).toFixed(4);
                cf = cf + cfAturan * (1 - cf); // CF gabungan MYCIN
                jejak.push({ kode, label: g.pertanyaan, cfPakar: g.bobot[id], cfUser, cfHasil: cfAturan, cfGabungan: +cf.toFixed(4) });
            });
            const skor = Math.min(0.99, Math.max(0.05, +cf.toFixed(4)));
            return { id, ...kat, cf: skor, persen: Math.round(skor * 100), jejak };
        });
        kandidat.sort((a, b) => b.cf - a.cf);
        const utama = kandidat[0];

        const j = (k) => Number(this.jawaban[k] ?? 0);
        const sistemik = j('G05') >= 0.6, perdarahan = j('G01') >= 0.8, nanah = j('G02') >= 0.8, lama = j('G06') >= 0.6;
        let urgensi = 'Perawatan Awal';
        let alasan = 'Kondisi tergolong ringan-sedang berdasarkan input gejala. Terapkan pertolongan awal aman dan pantau 24 jam.';
        if ((sistemik && (perdarahan || nanah)) || (utama.bisa_darurat && utama.persen >= 90)) {
            urgensi = 'Darurat Klinik';
            alasan = 'Terdapat kombinasi luka akut/bernanah dengan gejala sistemik atau keyakinan tinggi. Disarankan segera ditangani Dokter Hewan.';
        } else if (utama.persen >= 68 || nanah || perdarahan || lama) {
            urgensi = 'Perlu Home Visit Dokter';
            alasan = 'Memerlukan pembersihan luka steril, evaluasi antibiotik/antijamur, atau pemeriksaan fisik langsung oleh Dokter Hewan GoPet.';
        }
        return { utama, ranking: kandidat.slice(0, 3), urgensi, alasan };
    },

    get gayaUrgensi() {
        return { 'Darurat Klinik': 'bg-red-50 border-red-200 text-red-900', 'Perlu Home Visit Dokter': 'bg-amber-50 border-amber-200 text-amber-900' }[this.hasil.urgensi] ?? 'bg-emerald-50 border-emerald-200 text-emerald-900';
    },

    get namaAnabul() {
        if (this.anabul === 'manual-anjing') return 'Anabul Anjing';
        if (this.anabul === 'manual-kucing') return 'Anabul Kucing';
        return cfg.hewan.find((h) => String(h.id) === this.anabul)?.nama ?? 'Anabul';
    },

    get areaTerpilih() {
        return cfg.lokasi[this.lokasiIdx]?.label.split('(')[0].trim() ?? '';
    },

    /** Dokter diurutkan: yang bisa dipesan dulu, lalu jarak terdekat dari area rumah. */
    get dokterUrut() {
        const titik = cfg.lokasi[this.lokasiIdx] ?? cfg.lokasi[0];
        return cfg.dokter
            .map((d) => {
                const km = jarakKm({ lat: d.lat, lng: d.lng }, titik);
                return { ...d, km, eta: etaMenit(km), transport: ongkosTransport(km), skor: (d.bisaDipesan && d.status === 'Tersedia' ? 0 : 50) + km };
            })
            .sort((a, b) => a.skor - b.skor);
    },

    get dokterAktif() {
        return this.dokterUrut.find((d) => d.id === this.dokterId) ?? null;
    },

    mulaiSkrining(e) {
        if (this.sedangSkrining || this.fotoGalat) {
            e.preventDefault();
            return;
        }
        this.aksiSkrining = e.submitter?.value || 'simpan';
        this.sedangSkrining = true;
    },

    pilihFoto(e) {
        this.fotoGalat = '';
        const file = e.target.files?.[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            this.fotoGalat = 'Format berkas harus berupa gambar (JPG, PNG, atau WEBP).';
            return this.hapusFoto(false);
        }
        if (file.size === 0) {
            this.fotoGalat = 'Berkas foto kosong. Pilih foto lain.';
            return this.hapusFoto(false);
        }
        if (file.size > 5 * 1024 * 1024) {
            this.fotoGalat = 'Ukuran foto maksimal 5 MB agar cepat diproses.';
            return this.hapusFoto(false);
        }
        if (this.fotoUrl) URL.revokeObjectURL(this.fotoUrl);
        this.fotoUrl = URL.createObjectURL(file);
        this.fotoNama = file.name;
        this.fotoKb = Math.max(1, Math.round(file.size / 1024));
    },

    hapusFoto(bersihkanGalat = true) {
        if (this.fotoUrl) URL.revokeObjectURL(this.fotoUrl);
        this.fotoUrl = '';
        this.fotoNama = '';
        this.fotoKb = 0;
        if (bersihkanGalat) this.fotoGalat = '';
        this.$refs.foto.value = '';
    },

    terapkan(skenario) {
        this.visual = skenario.visual;
        this.jawaban = { ...skenario.jawaban };
    },

    reset() {
        this.visual = 'luka-terbuka';
        this.jawaban = {};
        this.hapusFoto();
    },
}));

/* =========================================================
 * Mitra: bagikan lokasi asli dari HP selama perjalanan
 * ========================================================= */
Alpine.data('bagiGps', (url) => ({
    aktif: false,
    status: '',
    _watch: null,
    _terakhirKirim: 0,

    mulai() {
        if (!navigator.geolocation) {
            this.status = 'Browser ini tidak mendukung GPS.';
            return;
        }
        this.aktif = true;
        this.status = 'Mencari sinyal GPS...';
        this._watch = navigator.geolocation.watchPosition(
            (pos) => this.kirim(pos.coords),
            (err) => {
                this.status = err.code === 1 ? 'Izin lokasi ditolak. Lokasi aktual tidak dapat diperbarui.' : 'Sinyal GPS belum didapat.';
            },
            { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 },
        );
    },

    berhenti() {
        if (this._watch !== null) navigator.geolocation.clearWatch(this._watch);
        this.aktif = false;
        this.status = 'Berbagi lokasi dihentikan.';
    },

    async kirim(koordinat) {
        // Kirim paling sering tiap 10 detik
        if (Date.now() - this._terakhirKirim < 10000) return;
        this._terakhirKirim = Date.now();
        try {
            const data = await ambilJson(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ lat: koordinat.latitude, lng: koordinat.longitude }),
            });
            this.status = `Lokasi terkirim ${new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })} · sisa ${data.posisi.jarak} km`;
        } catch (e) {
            this.status = e.message;
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();

/* =========================================================
 * Animasi halaman
 * ========================================================= */
function jalankanAnimasi() {
    if (kurangiGerak) return;

    // 1) Elemen muncul dari bawah saat terlihat (motion.dev). Pakai: data-muncul atau data-muncul="0.1" (delay detik)
    document.querySelectorAll('[data-muncul]').forEach((el) => {
        el.style.opacity = '0';
        inView(el, () => {
            gerak(el, { opacity: [0, 1], y: [14, 0] }, { duration: 0.35, ease: 'easeOut', delay: Number(el.dataset.muncul) || 0 });
        }, { amount: 0.15 });
    });

    // 2) Anak-anak elemen muncul bergantian (motion.dev). Pakai: data-muncul-grup
    document.querySelectorAll('[data-muncul-grup]').forEach((grup) => {
        const anak = [...grup.children];
        anak.forEach((a) => (a.style.opacity = '0'));
        inView(grup, () => {
            gerak(anak, { opacity: [0, 1], y: [12, 0] }, { duration: 0.3, ease: 'easeOut', delay: jedaGerak(0.06) });
        }, { amount: 0.1 });
    });

    // 3) Garis rute GPS putus-putus berjalan (anime.js)
    document.querySelectorAll('.rute-animasi').forEach((jalur) => {
        anime(jalur, { strokeDashoffset: [24, 0], duration: 1400, ease: 'linear', loop: true });
    });

    // 4) Grafik batang & donat beranimasi saat terlihat (anime.js)
    document.querySelectorAll('[data-grafik-batang], [data-grafik-donat], [data-grafik-area]').forEach((grafik) => {
        siapkanGrafik(grafik);
        inView(grafik, () => animasikanGrafik(grafik), { amount: 0.3 });
    });
}

/** Kembalikan grafik ke posisi awal (batang 0, donat kosong) */
function siapkanGrafik(grafik) {
    grafik.querySelectorAll('[data-batang]').forEach((b) => {
        b.setAttribute('y', b.dataset.dasar);
        b.setAttribute('height', 0);
    });
    grafik.querySelectorAll('[data-donat-segmen]').forEach((s) => s.setAttribute('stroke-dasharray', `0 ${s.dataset.keliling}`));
    grafik.querySelectorAll('[data-garis]').forEach((g) => {
        g.style.strokeDasharray = '1 1';
        g.style.strokeDashoffset = '1';
    });
    grafik.querySelectorAll('[data-isi]').forEach((a) => (a.style.opacity = '0'));
}

/** Batang tumbuh dari bawah, donat tergambar melingkar (anime.js) */
function animasikanGrafik(grafik) {
    grafik.querySelectorAll('[data-batang]').forEach((b, i) => {
        anime(b, {
            y: [Number(b.dataset.dasar), Number(b.dataset.y)],
            height: [0, Number(b.dataset.h)],
            duration: 700,
            delay: i * 70,
            ease: 'outCubic',
        });
    });
    grafik.querySelectorAll('[data-donat-segmen]').forEach((s, i) => {
        const nilai = { p: 0 };
        anime(nilai, {
            p: Number(s.dataset.panjang),
            duration: 900,
            delay: i * 250,
            ease: 'inOutQuad',
            onUpdate: () => s.setAttribute('stroke-dasharray', `${nilai.p} ${s.dataset.keliling}`),
        });
    });
    // Grafik area: garis tergambar dari kiri ke kanan, lalu isinya memudar masuk
    grafik.querySelectorAll('[data-garis]').forEach((g, i) => {
        anime(g, { strokeDashoffset: [1, 0], duration: 1100, delay: i * 150, ease: 'inOutQuad' });
    });
    grafik.querySelectorAll('[data-isi]').forEach((a, i) => {
        anime(a, { opacity: [0, 1], duration: 700, delay: 500 + i * 150, ease: 'outQuad' });
    });
}

/** Putar ulang animasi semua grafik di dalam sebuah elemen (dipakai saat pindah tab) */
window.putarUlangGrafik = (wadah) => {
    if (kurangiGerak) return;
    wadah.querySelectorAll('[data-grafik-batang], [data-grafik-donat], [data-grafik-area]').forEach((g) => {
        siapkanGrafik(g);
        animasikanGrafik(g);
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', jalankanAnimasi);
} else {
    jalankanAnimasi();
}

