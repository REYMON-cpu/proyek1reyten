<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD jenis layanan oleh admin (Admin → Kelola Layanan).
 * Layanan yang sudah dipakai pesanan tidak bisa dihapus (riwayat & invoice butuh datanya),
 * hanya bisa disembunyikan dari katalog.
 */
class AdminLayananController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('kategori', 'Semua');
        $cari = trim((string) $request->query('cari'));

        $layanan = Layanan::withCount('pemesanan')
            ->when(in_array($filter, Layanan::KATEGORI, true), fn ($q) => $q->where('kategori', $filter))
            ->when($cari !== '', fn ($q) => $q->where('nama_layanan', 'like', "%{$cari}%"))
            ->orderByDesc('tampil')
            ->orderBy('kategori')
            ->orderBy('id_layanan')
            ->get();

        return view('admin.layanan.index', compact('layanan', 'filter', 'cari'));
    }

    public function create(): View
    {
        return view('admin.layanan.form', ['layanan' => new Layanan(['tampil' => true, 'durasi_menit' => 60])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $layanan = Layanan::create($this->validasi($request));

        return redirect()->route('admin.layanan.index')
            ->with('status', "Layanan \"{$layanan->nama_layanan}\" ditambahkan".($layanan->tampil ? ' dan langsung tampil di katalog.' : ' (disembunyikan).'));
    }

    public function edit(Layanan $layanan): View
    {
        return view('admin.layanan.form', ['layanan' => $layanan->loadCount('pemesanan')]);
    }

    public function update(Request $request, Layanan $layanan): RedirectResponse
    {
        $data = $this->validasi($request, $layanan);

        // Kategori tidak boleh kosong layanan sama sekali (kalau kosong, pemilik tidak bisa memesan dokter/sitter)
        $pindahKategori = $data['kategori'] !== $layanan->kategori;
        if (($pindahKategori || ! $data['tampil']) && $layanan->satuSatunyaYangTampil()) {
            return back()->withInput()->withErrors(['tampil' => "\"{$layanan->nama_layanan}\" adalah satu-satunya layanan {$layanan->kategori} yang tampil. Tambahkan layanan {$layanan->kategori} lain dulu."]);
        }

        $layanan->update($data);

        return redirect()->route('admin.layanan.index')->with('status', "Layanan \"{$layanan->nama_layanan}\" diperbarui.");
    }

    /** Tampilkan / sembunyikan dari katalog (tombol cepat di tabel). */
    public function tampil(Layanan $layanan): RedirectResponse
    {
        if ($layanan->satuSatunyaYangTampil()) {
            return back()->with('status', "\"{$layanan->nama_layanan}\" tidak bisa disembunyikan karena satu-satunya layanan {$layanan->kategori} yang tampil.");
        }

        $layanan->update(['tampil' => ! $layanan->tampil]);

        return back()->with('status', "\"{$layanan->nama_layanan}\" ".($layanan->tampil ? 'ditampilkan di katalog.' : 'disembunyikan dari katalog.'));
    }

    public function destroy(Layanan $layanan): RedirectResponse
    {
        $nama = $layanan->nama_layanan;
        $dipakai = $layanan->pemesanan()->count();

        if ($dipakai > 0) {
            return back()->with('status', "\"{$nama}\" sudah dipakai {$dipakai} pesanan, jadi tidak bisa dihapus (riwayat & invoice membutuhkannya). Gunakan Sembunyikan.");
        }
        if ($layanan->satuSatunyaYangTampil()) {
            return back()->with('status', "\"{$nama}\" tidak bisa dihapus karena satu-satunya layanan {$layanan->kategori} yang tampil.");
        }

        $layanan->delete();

        return redirect()->route('admin.layanan.index')->with('status', "Layanan \"{$nama}\" dihapus.");
    }

    private function validasi(Request $request, ?Layanan $layanan = null): array
    {
        $data = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100', Rule::unique('layanan', 'nama_layanan')->ignore($layanan?->getKey(), 'id_layanan')],
            'kategori' => ['required', Rule::in(Layanan::KATEGORI)],
            'durasi_menit' => ['required', 'integer', 'min:15', 'max:480'],
            'harga' => ['required', 'integer', 'min:10000', 'max:5000000'],
            'deskripsi' => ['required', 'string', 'max:500'],
            'tampil' => ['nullable', 'boolean'],
        ], [
            'nama_layanan.required' => 'Nama layanan wajib diisi.',
            'nama_layanan.unique' => 'Nama layanan ini sudah ada.',
            'kategori.in' => 'Pilih kategori Dokter Hewan atau Pet Sitter.',
            'durasi_menit.min' => 'Durasi minimal 15 menit.',
            'durasi_menit.max' => 'Durasi maksimal 480 menit (8 jam).',
            'harga.min' => 'Harga minimal Rp10.000.',
            'harga.max' => 'Harga maksimal Rp5.000.000.',
            'deskripsi.required' => 'Deskripsi wajib diisi supaya pemilik tahu isi layanannya.',
        ]);

        $data['tampil'] = $request->boolean('tampil');

        return $data;
    }
}
