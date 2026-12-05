<?php

namespace App\Http\Controllers;

use App\Models\Hewan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** CRUD profil anabul milik pemilik yang sedang login. */
class HewanController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $request->user()->hewan()->create($data);

        return redirect()->route('riwayat', ['tab' => 'anabul'])
            ->with('status', "Profil {$data['nama_hewan']} berhasil ditambahkan.");
    }

    public function update(Request $request, Hewan $hewan): RedirectResponse
    {
        $this->pastikanMilik($request, $hewan);

        $hewan->update($this->validasi($request));

        return redirect()->route('riwayat', ['tab' => 'anabul'])
            ->with('status', "Profil {$hewan->nama_hewan} berhasil diperbarui.");
    }

    public function destroy(Request $request, Hewan $hewan): RedirectResponse
    {
        $this->pastikanMilik($request, $hewan);

        // Riwayat pesanan & rekam medis harus tetap utuh
        if ($hewan->punyaRiwayat()) {
            return redirect()->route('riwayat', ['tab' => 'anabul'])
                ->with('status', "{$hewan->nama_hewan} tidak bisa dihapus karena sudah punya riwayat pesanan atau rekam medis.");
        }

        $hewan->delete();

        return redirect()->route('riwayat', ['tab' => 'anabul'])
            ->with('status', "Profil {$hewan->nama_hewan} sudah dihapus.");
    }

    private function validasi(Request $request): array
    {
        $data = $request->validateWithBag('hewan', [
            'nama_hewan' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'in:Kucing,Anjing'],
            'ras' => ['nullable', 'string', 'max:120'],
            'umur' => ['required', 'string', 'max:60'],
            'berat_kg' => ['nullable', 'numeric', 'min:0.1', 'max:120'],
            'riwayat_penyakit' => ['nullable', 'string', 'max:500'],
        ]);

        $data['ras'] = ($data['ras'] ?? null) ?: $data['jenis'].' Domestik';
        $data['berat_kg'] = $data['berat_kg'] ?? null;
        $data['riwayat_penyakit'] = ($data['riwayat_penyakit'] ?? null) ?: 'Sehat, tidak ada riwayat penyakit berat';

        return $data;
    }

    private function pastikanMilik(Request $request, Hewan $hewan): void
    {
        abort_unless($hewan->id_user === $request->user()->id, 404);
    }
}
