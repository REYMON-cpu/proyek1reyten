<?php

namespace App\Http\Controllers;

use App\Models\ChatPesan;
use App\Models\PenyediaJasa;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Chat persisten antara pemilik hewan dan mitra (dokter / sitter).
 * Dipanggil oleh widget chat (Alpine.js) lewat fetch JSON, diperbarui tiap beberapa detik.
 *
 * "lawan" = lawan bicara:
 *   - kalau yang login pemilik → lawan = id penyedia_jasa
 *   - kalau yang login mitra   → lawan = id user pemilik
 */
class ChatController extends Controller
{
    /** Link /chat?mitra=ID → kembali ke halaman sebelumnya dengan jendela chat terbuka. */
    public function buka(Request $request): RedirectResponse
    {
        return redirect()->to(url()->previous() !== url()->current() ? url()->previous() : route('beranda'))
            ->with('buka_chat', (int) $request->query('mitra', 0) ?: true);
    }

    /** Daftar percakapan + jumlah pesan belum dibaca. */
    public function percakapan(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json($user->isPemilik() ? $this->daftarUntukPemilik($user) : $this->daftarUntukMitra($user));
    }

    /** Isi percakapan. ?setelah=ID untuk mengambil pesan baru saja. Pesan lawan otomatis ditandai dibaca. */
    public function pesan(Request $request, int $lawan): JsonResponse
    {
        [$userId, $mitraId] = $this->pasangan($request, $lawan);
        $sayaPemilik = $request->user()->isPemilik();

        $query = ChatPesan::where('id_pemilik', $userId)->where('id_penyedia', $mitraId);

        // Tandai pesan dari lawan sebagai sudah dibaca
        (clone $query)->where('pengirim', $sayaPemilik ? 'penyedia' : 'pemilik')->where('dibaca', false)->update(['dibaca' => true]);

        $pesan = $query->when($request->integer('setelah'), fn ($q, $id) => $q->where('id', '>', $id))
            ->orderBy('id')
            ->limit(200)
            ->get()
            ->map(fn (ChatPesan $p) => $this->formatPesan($p, $sayaPemilik));

        return response()->json(['pesan' => $pesan]);
    }

    public function kirim(Request $request, int $lawan): JsonResponse
    {
        [$userId, $mitraId] = $this->pasangan($request, $lawan, untukKirim: true);
        $sayaPemilik = $request->user()->isPemilik();

        $data = $request->validate(['pesan' => ['required', 'string', 'max:1000']]);

        $pesan = ChatPesan::create([
            'id_pemilik' => $userId,
            'id_penyedia' => $mitraId,
            'pengirim' => $sayaPemilik ? 'pemilik' : 'penyedia',
            'pesan' => trim($data['pesan']),
            'dibaca' => false,
        ]);

        return response()->json(['pesan' => $this->formatPesan($pesan, $sayaPemilik)], 201);
    }

    // ------------------------------------------------------------------

    /**
     * Tentukan pasangan (user pemilik, mitra) dan cek hak akses.
     * - Pemilik boleh chat dengan mitra di katalog (terverifikasi & tidak disembunyikan) untuk konsultasi sebelum memesan,
     *   atau dengan mitra yang sudah pernah diajak chat.
     * - Mitra hanya boleh membalas pemilik yang sudah pernah chat atau pernah memesan dirinya.
     */
    private function pasangan(Request $request, int $lawan, bool $untukKirim = false): array
    {
        $user = $request->user();

        if ($user->isPemilik()) {
            $mitra = PenyediaJasa::findOrFail($lawan);
            $sudahPernah = ChatPesan::where('id_pemilik', $user->id)->where('id_penyedia', $mitra->id)->exists();
            $diKatalog = $mitra->status === PenyediaJasa::STATUS_DISETUJUI && $mitra->tampil;
            abort_unless($diKatalog || $sudahPernah, 403, 'Mitra ini tidak tersedia untuk chat.');

            return [$user->id, $mitra->id];
        }

        $mitra = $user->penyediaJasa;
        abort_unless($mitra, 403);
        $pemilik = User::findOrFail($lawan);

        $terhubung = ChatPesan::where('id_pemilik', $pemilik->id)->where('id_penyedia', $mitra->id)->exists()
            || $mitra->pemesanan()->where('id_user', $pemilik->id)->exists();
        abort_unless($terhubung, 403, 'Anda hanya bisa membalas pemilik yang sudah menghubungi atau memesan Anda.');

        return [$pemilik->id, $mitra->id];
    }

    private function formatPesan(ChatPesan $p, bool $sayaPemilik): array
    {
        $waktu = $p->created_at;

        return [
            'id' => $p->id,
            'pesan' => $p->pesan,
            'saya' => $sayaPemilik ? $p->pengirim === 'pemilik' : $p->pengirim === 'penyedia',
            'waktu' => $waktu->isToday() ? $waktu->format('H:i') : $waktu->translatedFormat('d M, H:i'),
            'dibaca' => $p->dibaca,
        ];
    }

    private function daftarUntukPemilik(User $user): array
    {
        $ringkas = ChatPesan::where('id_pemilik', $user->id)
            ->orderBy('id')
            ->get()
            ->groupBy('id_penyedia');

        $mitra = PenyediaJasa::with('user')
            // Mitra di katalog + mitra yang pernah diajak chat (riwayat chat lama tetap bisa dibuka)
            ->where(fn ($q) => $q->where(fn ($k) => $k->where('status', PenyediaJasa::STATUS_DISETUJUI)->where('tampil', true))
                ->orWhereIn('id_penyedia', $ringkas->keys()))
            ->get();

        $daftar = $mitra->map(function (PenyediaJasa $m) use ($ringkas) {
            $pesan = $ringkas->get($m->id, collect());
            $terakhir = $pesan->last();

            return [
                'id' => $m->id,
                'nama' => $m->nama,
                'sub' => $m->jenis_label.' · '.$m->status_ketersediaan,
                'foto' => $m->foto_url,
                'cuplikan' => $terakhir?->pesan ?? $m->jenis_label.' · Rp '.number_format((int) $m->tarif, 0, ',', '.'),
                'urut' => $terakhir?->id ?? 0,
                'belumDibaca' => $pesan->where('pengirim', 'penyedia')->where('dibaca', false)->count(),
                'linkPesan' => route('pesan.create', ['mitra' => $m->id]),
            ];
        })->sortByDesc('urut')->values();

        return ['daftar' => $daftar, 'totalBelumDibaca' => $daftar->sum('belumDibaca')];
    }

    private function daftarUntukMitra(User $user): array
    {
        $mitra = $user->penyediaJasa;
        abort_unless($mitra, 403);

        $ringkas = ChatPesan::where('id_penyedia', $mitra->id)->orderBy('id')->get()->groupBy('id_pemilik');
        $idPemilik = $ringkas->keys()->merge($mitra->pemesanan()->pluck('id_user'))->unique();

        $daftar = User::with('hewan')->whereIn('id_user', $idPemilik)->get()->map(function (User $u) use ($ringkas) {
            $pesan = $ringkas->get($u->id, collect());
            $terakhir = $pesan->last();
            $hewan = $u->hewan->pluck('nama_hewan')->take(3)->join(', ');

            return [
                'id' => $u->id,
                'nama' => $u->name,
                'sub' => $hewan ? 'Pemilik '.$hewan : 'Pemilik hewan',
                'foto' => null,
                'cuplikan' => $terakhir?->pesan ?? 'Belum ada percakapan',
                'urut' => $terakhir?->id ?? 0,
                'belumDibaca' => $pesan->where('pengirim', 'pemilik')->where('dibaca', false)->count(),
                'linkPesan' => null,
            ];
        })->sortByDesc('urut')->values();

        return ['daftar' => $daftar, 'totalBelumDibaca' => $daftar->sum('belumDibaca')];
    }
}
