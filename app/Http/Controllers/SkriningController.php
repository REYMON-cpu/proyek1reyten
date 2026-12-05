<?php

namespace App\Http\Controllers;

use App\Models\ChatPesan;
use App\Models\PenyediaJasa;
use App\Models\SkriningLuka;
use App\Support\GeoJarak;
use App\Support\SistemPakar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Cek Luka: skrining awal luka kulit anabul dengan sistem pakar MYCIN Certainty Factor. */
class SkriningController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $lokasi = config('gopet.lokasi_bandung');
        $hewan = $user->hewan()->orderBy('id_hewan')->get();

        // Isi awal form: hasil yang baru disimpan / dipilih dari riwayat (?muat=ID)
        $idMuat = session('skrining_terakhir') ?? $request->integer('muat');
        $dimuat = $idMuat ? $user->skriningLuka()->find($idMuat) : null;

        $dokter = PenyediaJasa::with('user')->diKatalog()->jenis('Dokter Hewan')->orderBy('id_penyedia')->get();

        return view('pemilik.cek-luka', [
            'pakar' => SistemPakar::untukJs(),
            'hewan' => $hewan,
            'lokasi' => $lokasi,
            'dokterJs' => $dokter->map(fn (PenyediaJasa $m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'klinik' => $m->nama_klinik ?: $m->spesialis,
                'lokasiBase' => $m->lokasi_base ?: 'Kota Bandung',
                'status' => $m->status_ketersediaan,
                'bisaDipesan' => $m->bisaDipesan(),
                'tarif' => $m->tarif,
                'rating' => (float) $m->rating_rata,
                'lat' => (float) $m->lat,
                'lng' => (float) $m->lng,
                'foto' => $m->foto_url,
            ])->values()->all(),
            'awal' => [
                'anabul' => old('anabul', $dimuat ? ($dimuat->id_hewan ?: 'manual-'.strtolower($dimuat->jenis_hewan)) : ($hewan->first()?->id ?? 'manual-kucing')),
                'lokasi' => (int) old('lokasi', $dimuat->lokasi_idx ?? $this->lokasiTerdekat($user->lat, $user->lng, $lokasi)),
                'visual' => old('pola_visual', $dimuat->pola_visual ?? 'luka-terbuka'),
                'jawaban' => array_map('floatval', (array) old('jawaban', $dimuat->jawaban ?? ['G01' => 0.8, 'G04' => 0.6])),
                'dokter' => (int) old('penyedia_jasa_id', $dimuat->id_penyedia ?? 0) ?: null,
            ],
            'dimuat' => $dimuat,
            'riwayat' => $user->skriningLuka()->latest('id_skrining')->take(6)->get(),
        ]);
    }

    /**
     * Simpan hasil skrining. aksi:
     *  - simpan → hanya simpan ke riwayat
     *  - chat   → simpan + kirim ringkasan ke chat dokter yang dipilih
     *  - pesan  → simpan + lanjut ke halaman Pesan Kunjungan dengan dokter & keluhan terisi
     */
    public function simpan(Request $request): RedirectResponse
    {
        $user = $request->user();
        $lokasi = config('gopet.lokasi_bandung');
        $nilaiSah = SistemPakar::nilaiKeyakinan();

        $data = $request->validate([
            'aksi' => ['required', Rule::in(['simpan', 'chat', 'pesan'])],
            'anabul' => ['required', 'string'],
            'lokasi' => ['required', 'integer', 'min:0', 'max:'.(count($lokasi) - 1)],
            'pola_visual' => ['required', Rule::in(array_keys(SistemPakar::KATEGORI))],
            'jawaban' => ['nullable', 'array'],
            'jawaban.*' => ['numeric', Rule::in($nilaiSah)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'penyedia_jasa_id' => ['nullable', 'integer', Rule::requiredIf(in_array($request->input('aksi'), ['chat', 'pesan'], true))],
        ], [
            'penyedia_jasa_id.required' => 'Pilih dokter hewan terlebih dahulu.',
            'foto.image' => 'Format berkas harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto.max' => 'Ukuran foto maksimal 5 MB agar cepat diproses.',
        ]);

        // Anabul: milik sendiri, atau "Kucing/Anjing Lainnya"
        if (in_array($data['anabul'], ['manual-kucing', 'manual-anjing'], true)) {
            $hewan = null;
            $jenis = $data['anabul'] === 'manual-anjing' ? 'Anjing' : 'Kucing';
            $namaHewan = 'Anabul '.$jenis;
        } else {
            $hewan = $user->hewan()->find((int) $data['anabul']);
            if (! $hewan) {
                return back()->withInput()->withErrors(['anabul' => 'Profil anabul tidak ditemukan.']);
            }
            $jenis = in_array($hewan->jenis, ['Kucing', 'Anjing'], true) ? $hewan->jenis : 'Kucing';
            $namaHewan = $hewan->nama_hewan;
        }

        // Dokter: harus dokter hewan terverifikasi
        $dokter = null;
        if (! empty($data['penyedia_jasa_id'])) {
            $dokter = PenyediaJasa::diKatalog()->jenis('Dokter Hewan')->find($data['penyedia_jasa_id']);
            if (! $dokter) {
                return back()->withInput()->withErrors(['penyedia_jasa_id' => 'Dokter hewan tidak tersedia.']);
            }
        }
        if ($data['aksi'] === 'pesan' && ! $dokter->bisaDipesan()) {
            return back()->withInput()->withErrors(['penyedia_jasa_id' => "{$dokter->nama} sedang tidak menerima pesanan. Pilih dokter lain atau kirim lewat chat."]);
        }

        // Hanya simpan kode gejala yang dikenal & bernilai > 0
        $jawaban = collect($data['jawaban'] ?? [])
            ->only(array_keys(SistemPakar::GEJALA))
            ->map(fn ($v) => (float) $v)
            ->filter(fn ($v) => $v > 0)
            ->all();

        // Hasil dihitung ulang di server (angka dari browser tidak dipercaya)
        $hasil = SistemPakar::hitung($data['pola_visual'], $jawaban);

        $foto = $request->file('foto');

        $skrining = $user->skriningLuka()->create([
            'id_hewan' => $hewan?->id,
            'nama_hewan' => $namaHewan,
            'jenis_hewan' => $jenis,
            'lokasi_idx' => $data['lokasi'],
            'pola_visual' => $data['pola_visual'],
            'jawaban' => $jawaban,
            'hasil_kategori' => $hasil['utama']['id'],
            'cf_persen' => $hasil['utama']['persen'],
            'urgensi' => $hasil['urgensi'],
            'ranking' => array_map(fn ($k) => ['id' => $k['id'], 'label' => $k['label'], 'persen' => $k['persen']], $hasil['ranking']),
            'foto' => $foto?->store('foto-luka'), // storage privat
            'foto_nama' => $foto?->getClientOriginalName(),
            'id_penyedia' => $dokter?->id,
        ]);

        $namaLokasi = trim(explode('(', $lokasi[$data['lokasi']]['label'])[0]);

        if ($data['aksi'] === 'chat') {
            ChatPesan::create([
                'id_pemilik' => $user->id,
                'id_penyedia' => $dokter->id,
                'pengirim' => 'pemilik',
                'pesan' => Str::limit($skrining->ringkasan($namaLokasi), 1000),
                'dibaca' => false,
            ]);

            return redirect()->route('skrining')
                ->with('skrining_terakhir', $skrining->id)
                ->with('buka_chat', $dokter->id)
                ->with('status', "Hasil Cek Luka terkirim ke chat {$dokter->nama}.");
        }

        if ($data['aksi'] === 'pesan') {
            return redirect()->route('pesan.create', [
                'mitra' => $dokter->id,
                'lokasi' => $data['lokasi'],
                'hewan' => $hewan?->id,
                'skrining' => $skrining->id,
            ])->with('status', 'Hasil Cek Luka sudah dimasukkan ke keluhan. Lengkapi jadwal & alamat kunjungan.');
        }

        return redirect()->route('skrining')
            ->with('skrining_terakhir', $skrining->id)
            ->with('status', 'Hasil skrining berhasil disimpan ke riwayat Cek Luka Anda.');
    }

    /** Foto luka (privat): pemiliknya, atau dokter yang terkait dengan skrining tersebut. */
    public function foto(Request $request, SkriningLuka $skrining): Response
    {
        $user = $request->user();
        $mitraId = $user->isMitra() ? $user->penyediaJasa?->id : null;
        $boleh = $skrining->id_user === $user->id
            // Dokter yang dipilih di Cek Luka, atau mitra yang dipesan dengan lampiran skrining ini
            || ($mitraId && ($skrining->id_penyedia === $mitraId
                || \App\Models\Pemesanan::where('id_skrining', $skrining->id)->where('id_penyedia', $mitraId)->exists()));

        abort_unless($boleh && $skrining->foto && Storage::exists($skrining->foto), 404);

        return Storage::response($skrining->foto, $skrining->foto_nama);
    }

    public function hapus(Request $request, SkriningLuka $skrining): RedirectResponse
    {
        abort_unless($skrining->id_user === $request->user()->id, 404);

        if ($skrining->foto) {
            Storage::delete($skrining->foto);
        }
        $skrining->delete();

        return redirect()->route('skrining')->with('status', 'Riwayat Cek Luka dihapus.');
    }

    /** Area Bandung terdekat dari alamat user (untuk pilihan awal). */
    private function lokasiTerdekat($lat, $lng, array $lokasi): int
    {
        if (! $lat || ! $lng) {
            return 0;
        }

        $jarak = array_map(fn ($l) => GeoJarak::jarakKm((float) $lat, (float) $lng, $l['lat'], $l['lng']), $lokasi);

        return (int) array_keys($jarak, min($jarak))[0];
    }
}
