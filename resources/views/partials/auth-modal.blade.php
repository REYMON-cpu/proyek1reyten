@php
    $demo = (bool) config('gopet.demo');
    $sudahLogin = auth()->check();
    $peranAktif = auth()->user()?->peran;

    // Modal dibuka otomatis kalau: diarahkan dari /login, atau login/daftar gagal validasi
    $tabGagal = $errors->any() ? old('auth_tab') : null;
    $bukaAwal = session('buka_auth') || $tabGagal;
    $tabAwal = $tabGagal ?: session('buka_auth') ?: ($sudahLogin ? ($demo ? 'switcher' : 'akun') : 'login');

    $peran = [
        ['id' => 'pemilik', 'judul' => 'Pemilik Hewan', 'ikon' => 'user', 'sub' => 'Cari dokter/sitter, pesan kunjungan, lacak GPS, bayar & lihat rekam medis', 'akun' => 'Budi Santoso · Sarijadi, Bandung'],
        ['id' => 'dokter', 'judul' => 'Dokter Hewan', 'ikon' => 'stethoscope', 'sub' => 'Konfirmasi jadwal home visit, input rekam medis pasien & ajukan tarif', 'akun' => 'drh. Jinten Anggraeni · Spesialis Kucing & Anjing'],
        ['id' => 'sitter', 'judul' => 'Pet Sitter', 'ikon' => 'users', 'sub' => 'Kelola jadwal penitipan, tulis catatan harian hewan & atur ketersediaan', 'akun' => 'Rian Hidayat · Setiabudi, Bandung'],
        ['id' => 'admin', 'judul' => 'Administrator', 'ikon' => 'shield', 'sub' => 'Verifikasi dokumen mitra, setujui pengajuan tarif, pantau transaksi & pesan', 'akun' => 'Admin Utama GoPet · Bandung'],
    ];

    // Nama akun demo diambil dari database sesuai email di config/gopet.php
    if ($demo) {
        $namaDemo = \App\Models\User::whereIn('email', array_values(config('gopet.akun_demo')))->pluck('nama', 'email');
        foreach ($peran as &$p) {
            $email = config('gopet.akun_demo.'.$p['id']);
            $p['akun'] = ($namaDemo[$email] ?? 'Akun belum ada').' · '.$email;
        }
        unset($p);
    }

    $tabAktifCls = 'bg-white text-slate-900 shadow-xs';
    $tabPasifCls = 'text-slate-600 hover:text-slate-900';
@endphp

<div x-data="{
        buka: @js((bool) $bukaAwal),
        tab: @js($tabAwal),
        notice: @js(session('auth_notice')),
        bawaan: @js($sudahLogin ? ($demo ? 'switcher' : 'akun') : 'login'),
     }"
     @buka-auth.window="buka = true; tab = $event.detail?.tab ?? bawaan; notice = $event.detail?.notice ?? null"
     @keydown.escape.window="buka = false"
     class="no-print">
    <div x-show="buka" x-cloak x-transition.opacity.duration.180ms
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 backdrop-blur-[2px] p-4"
         role="dialog" aria-modal="true" aria-labelledby="auth-modal-title">
        <div x-show="buka" x-transition.scale.95.duration.200ms @click.outside="buka = false"
             class="bg-white border border-slate-200 rounded-xl w-full max-w-2xl overflow-hidden max-h-[92vh] overflow-y-auto">

            {{-- Judul --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
                <div>
                    <h2 id="auth-modal-title" class="text-lg font-bold text-slate-900">
                        {{ $sudahLogin ? 'Akun & Peran Pengguna GoPet' : 'Masuk ke Akun GoPet' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Masuk atau daftar akun terlebih dahulu untuk membuka fitur Cek Luka, riwayat medis, dan pemesanan.
                    </p>
                </div>
                <button type="button" @click="buka = false" aria-label="Tutup jendela"
                        class="w-9 h-9 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            {{-- Pemberitahuan + tab --}}
            <div class="px-6 pt-4 space-y-3">
                <div x-show="notice" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 flex items-start gap-2">
                    <x-icon name="info" class="w-4 h-4 text-amber-700 shrink-0 mt-0.5" />
                    <span x-text="notice"></span>
                </div>

                <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-lg">
                    @if ($demo)
                        <button type="button" @click="tab = 'switcher'" :class="tab === 'switcher' ? '{{ $tabAktifCls }}' : '{{ $tabPasifCls }}'"
                                class="px-3.5 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap cursor-pointer">Ganti Peran Cepat</button>
                    @elseif ($sudahLogin)
                        <button type="button" @click="tab = 'akun'" :class="tab === 'akun' ? '{{ $tabAktifCls }}' : '{{ $tabPasifCls }}'"
                                class="px-3.5 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap cursor-pointer">Akun Saya</button>
                    @endif
                    @guest
                        <button type="button" @click="tab = 'login'" :class="tab === 'login' ? '{{ $tabAktifCls }}' : '{{ $tabPasifCls }}'"
                                class="px-3.5 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap cursor-pointer">Masuk</button>
                        <button type="button" @click="tab = 'daftar'" :class="tab === 'daftar' ? '{{ $tabAktifCls }}' : '{{ $tabPasifCls }}'"
                                class="px-3.5 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap cursor-pointer">Daftar Akun</button>
                    @endguest
                </div>
            </div>

            <div class="p-6">
                {{-- ===== Tab: Ganti Peran Cepat (mode demo) ===== --}}
                @if ($demo)
                    <div x-show="tab === 'switcher'" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($peran as $p)
                                @php $aktif = $peranAktif === $p['id']; @endphp
                                <form method="POST" action="{{ route('demo.ganti-peran') }}">
                                    @csrf
                                    <input type="hidden" name="role" value="{{ $p['id'] }}">
                                    <button type="submit"
                                            class="w-full h-full text-left p-4 rounded-xl border transition-colors cursor-pointer flex flex-col justify-between gap-3 {{ $aktif ? 'border-[#14533C] bg-[#14533C]/[0.04]' : 'border-slate-200 hover:border-slate-300 bg-white' }}">
                                        <div class="flex items-start justify-between gap-2 w-full">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $aktif ? 'bg-[#14533C] text-white' : 'bg-slate-100 text-slate-700' }}">
                                                    <x-icon :name="$p['ikon']" class="w-4 h-4" />
                                                </div>
                                                <span class="font-display font-semibold text-sm text-slate-900">{{ $p['judul'] }}</span>
                                            </div>
                                            @if ($aktif)
                                                <x-icon name="check" class="w-4 h-4 text-[#14533C] shrink-0" />
                                            @endif
                                        </div>
                                        <div>
                                            <p class="text-xs text-slate-600 leading-relaxed">{{ $p['sub'] }}</p>
                                            <p class="text-[11px] font-medium text-slate-500 mt-2">{{ $p['akun'] }}</p>
                                        </div>
                                    </button>
                                </form>
                            @endforeach
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs text-slate-500">Mode demo aktif · masuk cepat tanpa kata sandi (matikan dengan <span class="font-mono">GOPET_DEMO=false</span>).</span>
                            @auth
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-medium text-red-700 hover:bg-red-50 px-3 py-1.5 rounded-lg border border-red-200 cursor-pointer whitespace-nowrap">
                                        <x-icon name="log-out" class="w-3.5 h-3.5" />
                                        Keluar
                                    </button>
                                </form>
                            @endauth
                        </div>
                    </div>
                @endif

                {{-- ===== Tab: Akun Saya (kalau mode demo dimatikan) ===== --}}
                @auth
                    <div x-show="tab === 'akun'" class="space-y-4">
                        <div class="p-4 rounded-xl border border-slate-200 bg-[#F8FAF9]">
                            <p class="text-sm font-bold text-slate-900">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-slate-600 mt-0.5">{{ auth()->user()->email }} · <span class="capitalize">{{ auth()->user()->peran }}</span></p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="flex justify-end">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-medium text-red-700 hover:bg-red-50 px-3 py-1.5 rounded-lg border border-red-200 cursor-pointer">
                                <x-icon name="log-out" class="w-3.5 h-3.5" />
                                Keluar
                            </button>
                        </form>
                    </div>
                @endauth

                @guest
                    {{-- ===== Tab: Masuk ===== --}}
                    <form x-show="tab === 'login'" method="POST" action="{{ route('login.proses') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="auth_tab" value="login">

                        @if ($errors->any() && old('auth_tab') === 'login')
                            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->first() }}</div>
                        @endif

                        <div>
                            <label for="login-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                            <input id="login-email" type="email" name="email" value="{{ old('auth_tab') === 'login' ? old('email') : '' }}" required placeholder="nama@email.com"
                                   class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                        </div>

                        <div>
                            <label for="login-sandi" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                            <input id="login-sandi" type="password" name="password" required placeholder="Minimal 6 karakter"
                                   class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" name="ingat" value="1" class="rounded border-slate-300 accent-[#14533C]">
                                Ingat saya di perangkat ini
                            </label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#14533C] hover:underline">Lupa kata sandi?</a>
                        </div>

                        <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                            @if ($demo)
                                <button type="submit" form="form-demo-budi" class="text-xs font-semibold text-[#14533C] hover:underline cursor-pointer">
                                    Masuk Cepat Akun Demo Pemilik
                                </button>
                            @else
                                <span></span>
                            @endif
                            <div class="flex items-center gap-3">
                                <button type="button" @click="buka = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 cursor-pointer">Batal</button>
                                <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-[#14533C] rounded-lg hover:bg-[#0F3F2E] transition-colors cursor-pointer">Masuk ke GoPet</button>
                            </div>
                        </div>
                    </form>

                    @if ($demo)
                        <form id="form-demo-budi" method="POST" action="{{ route('demo.ganti-peran') }}" class="hidden">
                            @csrf
                            <input type="hidden" name="role" value="pemilik">
                        </form>
                    @endif

                    {{-- ===== Tab: Daftar Akun ===== --}}
                    <form x-show="tab === 'daftar'" x-cloak method="POST" action="{{ route('daftar.proses') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="auth_tab" value="daftar">

                        @if ($errors->any() && old('auth_tab') === 'daftar')
                            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->first() }}</div>
                        @endif

                        <div>
                            <label for="daftar-nama" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                            <input id="daftar-nama" type="text" name="name" value="{{ old('auth_tab') === 'daftar' ? old('name') : '' }}" required placeholder="Contoh: Nadia Larasati"
                                   class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                        </div>

                        <div>
                            <label for="daftar-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                            <input id="daftar-email" type="email" name="email" value="{{ old('auth_tab') === 'daftar' ? old('email') : '' }}" required placeholder="nama@email.com"
                                   class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="daftar-sandi" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                                <input id="daftar-sandi" type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                                       class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                            </div>
                            <div>
                                <label for="daftar-peran" class="block text-xs font-semibold text-slate-700 mb-1.5">Daftar Sebagai</label>
                                <select id="daftar-peran" name="role" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-[#14533C]">
                                    <option value="pemilik" @selected(old('role') === 'pemilik')>Pemilik Hewan</option>
                                    <option value="dokter" @selected(old('role') === 'dokter')>Dokter Hewan</option>
                                    <option value="sitter" @selected(old('role') === 'sitter')>Pet Sitter</option>
                                </select>
                            </div>
                        </div>

                        <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-[11px] text-slate-500">Akun dokter & sitter perlu diverifikasi admin dulu.</span>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="buka = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 cursor-pointer">Batal</button>
                                <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-[#14533C] rounded-lg hover:bg-[#0F3F2E] transition-colors cursor-pointer">Daftar Sekarang</button>
                            </div>
                        </div>
                    </form>
                @endguest
            </div>
        </div>
    </div>
</div>
