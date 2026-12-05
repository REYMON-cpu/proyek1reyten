<?php

namespace App\Http\Controllers;

use App\Models\KontakPesan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KontakController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'pesan' => ['required', 'string', 'max:2000'],
        ]);

        KontakPesan::create($data);

        return redirect(route('tentang').'#kontak')->with('kontak_terkirim', true);
    }
}
