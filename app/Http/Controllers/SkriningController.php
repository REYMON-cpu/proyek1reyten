<?php

namespace App\Http\Controllers;

use App\Models\ChatPesan;
use App\Models\PenyediaJasa;
use App\Models\SkriningLuka;
use App\Services\WoundDetectionService;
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
                'jawaban' => array_map('floatval', (array) old('jawaban', $dimuat->jawaban ?? [])),
                'dokter' => (int) old('penyedia_jasa_id', $dimuat->id_penyedia ?? 0) ?: null,
            ],
            'dimuat' => $dimuat,
            'reviews' => $dimuat ? $this->reviewUntuk($dimuat, $user) : collect(),
            'riwayat' => $user->skriningLuka()->latest('id_skrining')->take(6)->get(),
        ]);
    }

    /**
     * Simpan hasil skrining. aksi:
     *  - simpan â†’ hanya simpan ke riwayat
     *  - chat   â†’ simpan + kirim ringkasan ke chat dokter yang dipilih
     *  - pesan  â†’ simpan + lanjut ke halaman Pesan Kunjungan dengan dokter & keluhan terisi
     */
    public function simpan(Request $request, WoundDetectionService $aiService): RedirectResponse
    {
        $user = $request->user();
        $lokasi = config('gopet.lokasi_bandung');
        if (in_array($request->input('aksi'), ['chat_tersimpan', 'pesan_tersimpan'], true)) {
            return $this->teruskan($request);
        }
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

        if ($data['aksi'] === 'pesan' && $hasil['urgensi'] === 'Darurat Klinik') {
            return back()->withInput()->withErrors(['aksi' => 'Segera hubungi klinik hewan. Jangan menunggu Home Visit.']);
        }

        $foto = $request->file('foto');

        $ai = $foto ? $aiService->predict($foto) : null;
        $aiReady = ($ai['model_ready'] ?? false) === true
            && ($ai['is_simulation'] ?? true) === false;

        $fotoPath = $foto?->store('foto-luka', 'local');
        if ($foto && ! $fotoPath) {
            return back()->withInput()->withErrors(['foto' => 'Foto gagal disimpan. Silakan coba lagi.']);
        }

        try {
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
            'foto' => $fotoPath,
            'foto_nama' => $foto?->getClientOriginalName(),
            'id_penyedia' => $data['aksi'] === 'chat' ? $dokter?->id : null,
            'dibagikan_at' => $data['aksi'] === 'chat' ? now() : null,
            'ai_status' => $ai['status'] ?? 'no_image',
            'ai_wound_detected' => $aiReady ? $ai['wound_detected'] : null,
            'ai_confidence' => $aiReady ? $ai['max_confidence'] : null,
            'ai_detection_count' => $aiReady ? $ai['detection_count'] : null,
            'ai_detections' => $aiReady ? $ai['detections'] : null,
            'ai_image' => $aiReady ? $ai['image'] : null,
            'ai_model_version' => $aiReady ? $ai['model_version'] : null,
            'ai_analyzed_at' => $aiReady ? now() : null,
            ]);
        } catch (\Throwable $exception) {
            if ($fotoPath) {
                Storage::disk('local')->delete($fotoPath);
            }
            throw $exception;
        }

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

    private function teruskan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'skrining_tersimpan_id' => ['required', 'integer'],
            'penyedia_jasa_id' => ['required', 'integer'],
        ]);
        $user = $request->user();
        $s = $user->skriningLuka()->findOrFail($data['skrining_tersimpan_id']);
        $dokter = PenyediaJasa::diKatalog()->jenis('Dokter Hewan')->findOrFail($data['penyedia_jasa_id']);
        if ($request->input('aksi') === 'pesan_tersimpan') {
            if ($s->urgensi === 'Darurat Klinik' || ! $dokter->bisaDipesan()) {
                return back()->withErrors(['aksi' => 'Home Visit tidak tersedia atau tidak sesuai urgensi skrining.']);
            }
            return redirect()->route('pesan.create', [
                'mitra' => $dokter->id, 'lokasi' => $s->lokasi_idx,
                'hewan' => $s->id_hewan, 'skrining' => $s->id,
            ]);
        }
        // Satu dokter penerima langsung per skrining; jangan mencabut akses penerima lama.
        $sent = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $s, $dokter) {
            $locked = $user->skriningLuka()->lockForUpdate()->findOrFail($s->id);
            if ($locked->dibagikan_at && $locked->id_penyedia && (int) $locked->id_penyedia !== (int) $dokter->id) {
                return false;
            }
            $locked->update(['id_penyedia' => $dokter->id, 'dibagikan_at' => now()]);
            ChatPesan::create([
                'id_pemilik' => $user->id, 'id_penyedia' => $dokter->id,
                'pengirim' => 'pemilik', 'dibaca' => false,
                'pesan' => Str::limit($locked->ringkasan(), 1000),
            ]);
            return true;
        });
        if (! $sent) {
            return back()->withErrors(['aksi' => 'Skrining ini sudah terkait dokter lain. Buat skrining baru untuk mengganti penerima chat.']);
        }
        return redirect()->route('skrining', ['muat' => $s->id])
            ->with('buka_chat', $dokter->id)->with('status', 'Hasil skrining tersimpan dikirim ke dokter.');
    }

    private function reviewUntuk(SkriningLuka $skrining, $user)
    {
        $q = \Illuminate\Support\Facades\DB::table('skrining_review')->where('id_skrining', $skrining->id);
        if ((int) $skrining->id_user !== (int) $user->id) {
            $q->where('id_penyedia', $user->penyediaJasa?->id);
        }
        return $q->orderByDesc('reviewed_at')->get();
    }

    public function detail(Request $request, SkriningLuka $skrining): View
    {
        $user = $request->user();
        $mitraId = $user->isMitra() ? $user->penyediaJasa?->id : null;
        abort_unless((int) $skrining->id_user === (int) $user->id
            || ($mitraId && (($skrining->dibagikan_at && (int) $skrining->id_penyedia === (int) $mitraId)
                || \App\Models\Pemesanan::where('id_skrining', $skrining->id)->where('id_penyedia', $mitraId)->exists())), 404);
        return view('skrining.detail', ['skrining' => $skrining, 'reviews' => $this->reviewUntuk($skrining, $user)]);
    }

    /** Foto luka (privat): pemiliknya, atau dokter yang terkait dengan skrining tersebut. */
    public function foto(Request $request, SkriningLuka $skrining): Response
    {
        $user = $request->user();
        $mitraId = $user->isMitra() ? $user->penyediaJasa?->id : null;
        $boleh = $skrining->id_user === $user->id
            // Dokter yang dipilih di Cek Luka, atau mitra yang dipesan dengan lampiran skrining ini
            || ($mitraId && (($skrining->dibagikan_at && (int) $skrining->id_penyedia === (int) $mitraId)
                || \App\Models\Pemesanan::where('id_skrining', $skrining->id)->where('id_penyedia', $mitraId)->exists()));

        abort_unless($boleh && $skrining->foto && Storage::disk('local')->exists($skrining->foto), 404);

        return Storage::disk('local')->response($skrining->foto, $skrining->foto_nama, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function hapus(Request $request, SkriningLuka $skrining): RedirectResponse
    {
        abort_unless($skrining->id_user === $request->user()->id, 404);

        if ($skrining->foto) {
            Storage::disk('local')->delete($skrining->foto);
        }
        \Illuminate\Support\Facades\DB::table('skrining_review')->where('id_skrining', $skrining->id)->delete();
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
