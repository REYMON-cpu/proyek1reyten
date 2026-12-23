<?php
namespace App\Http\Controllers;
use App\Models\SkriningLuka;
use App\Models\Pemesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SkriningPasienController extends Controller
{
    private function dokter(Request $request)
    {
        $mitra = $request->user()->penyediaJasa;
        abort_unless($mitra && $mitra->isDokter(), 403);
        return $mitra;
    }
    private function query($mitra)
    {
        return SkriningLuka::query()->where(function ($q) use ($mitra) {
            $q->where(function ($q) use ($mitra) {
                $q->where('id_penyedia', $mitra->id)->whereNotNull('dibagikan_at');
            })->orWhereIn('id_skrining', Pemesanan::query()->where('id_penyedia', $mitra->id)->select('id_skrining'));
        });
    }
    public function index(Request $request)
    {
        $mitra = $this->dokter($request);
        $daftar = $this->query($mitra)->with('pemilik')->latest('id_skrining')->paginate(10);
        $reviews = DB::table('skrining_review')->where('id_penyedia', $mitra->id)->whereIn('id_skrining', $daftar->pluck('id_skrining'))->get()->keyBy('id_skrining');
        return view('mitra.skrining-pasien', compact('mitra', 'daftar', 'reviews'));
    }
    public function review(Request $request, SkriningLuka $skrining)
    {
        $mitra = $this->dokter($request);
        $this->query($mitra)->findOrFail($skrining->id);
        $data = $request->validate(['catatan' => ['required','string','max:3000']]);
        DB::table('skrining_review')->upsert([['id_skrining'=>$skrining->id,'id_penyedia'=>$mitra->id,'catatan'=>$data['catatan'],'reviewed_at'=>now()]], ['id_skrining','id_penyedia'], ['catatan','reviewed_at']);
        return back()->with('status','Review dokter berhasil disimpan.');
    }
}
