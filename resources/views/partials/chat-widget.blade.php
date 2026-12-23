{{-- Widget chat melayang di pojok kanan bawah (pemilik & mitra). Logika di resources/js/app.js → chatWidget --}}
@guest
    <div x-data @buka-chat.window="$dispatch('buka-auth', { tab: 'login', notice: 'Masuk atau daftar akun GoPet terlebih dahulu untuk chat langsung dengan dokter atau pet sitter.' })"
         class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-40 no-print">
        <button type="button"
                @click="$dispatch('buka-auth', { tab: 'login', notice: 'Masuk atau daftar akun GoPet terlebih dahulu untuk chat langsung dengan dokter atau pet sitter.' })"
                class="group flex items-center gap-2.5 px-4 py-3 rounded-xl bg-[#14533C] text-white shadow-lg hover:bg-[#0F3F2E] hover:scale-[1.03] active:scale-[0.97] transition-transform cursor-pointer">
            <x-icon name="lock" class="w-4 h-4 shrink-0" />
            <span class="text-sm font-semibold whitespace-nowrap">Masuk untuk Chat</span>
        </button>
    </div>
@endguest

@auth
    @php
        $userChat = auth()->user();
        $pemilikChat = $userChat->isPemilik();
    @endphp
    @if ($pemilikChat || $userChat->isMitra())
        @php
            $belumDibacaChat = \App\Models\ChatPesan::belumDibacaUntuk($userChat);
            $cfgChat = [
                'peran' => $pemilikChat ? 'pemilik' : 'mitra',
                'urlDaftar' => route('chat.percakapan'),
                'urlPesan' => str_replace('999999', '__ID__', route('chat.pesan', 999999)),
                'bukaAwal' => session('buka_chat'),
                'belumDibaca' => $belumDibacaChat,
            ];
            $promptCepat = $pemilikChat
                ? ['Kapan estimasi tiba di lokasi?', 'Jadwal besok pagi apakah tersedia?', 'Apakah perlu persiapan khusus sebelum pemeriksaan?']
                : ['Saya sudah dalam perjalanan menuju lokasi Anda.', 'Saya sudah tiba di depan pagar rumah.', 'Pemeriksaan selesai, catatan sudah saya simpan.'];
        @endphp
        <div x-data="chatWidget(@js($cfgChat))" class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-40 no-print">
            {{-- Tombol pembuka --}}
            <button type="button" x-show="!buka" @click="bukaChat()"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl bg-[#14533C] text-white shadow-lg hover:bg-[#0F3F2E] hover:scale-[1.03] active:scale-[0.97] transition-transform cursor-pointer">
                <x-icon name="message-square" class="w-5 h-5 shrink-0" />
                <span class="text-sm font-semibold whitespace-nowrap">{{ $pemilikChat ? 'Chat Dokter & Sitter' : 'Chat Pemilik Hewan' }}</span>
                <span x-show="totalBelumDibaca > 0" x-text="totalBelumDibaca"
                      class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-md bg-amber-400 text-slate-950 text-xs font-bold tabular-nums"></span>
            </button>

            {{-- Panel chat --}}
            <div x-show="buka" x-cloak x-ref="panel" role="region" aria-label="Panel Chat GoPet"
                 class="w-[calc(100vw-2rem)] sm:w-[580px] h-[520px] max-h-[80vh] bg-white border border-slate-200 rounded-2xl shadow-xl flex flex-col overflow-hidden origin-bottom-right">
                {{-- Header --}}
                <div class="px-4 py-3 bg-[#14533C] text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <button type="button" @click="daftarHp = !daftarHp" class="sm:hidden p-1 rounded hover:bg-white/10 cursor-pointer" aria-label="Daftar percakapan">
                            <x-icon name="chevron-down" class="w-4 h-4" />
                        </button>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold truncate" x-text="aktif?.nama ?? 'GoPet Chat'"></p>
                            <p class="text-[11px] text-emerald-100/90 truncate" x-text="aktif?.sub ?? 'Pilih percakapan'"></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a x-show="aktif?.linkPesan" :href="aktif?.linkPesan"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-semibold text-white transition-colors whitespace-nowrap">
                            <x-icon name="calendar" class="w-3.5 h-3.5" />
                            <span>Pesan</span>
                        </a>
                        <button type="button" @click="buka = false" aria-label="Perkecil jendela chat" class="p-1.5 rounded-lg hover:bg-white/15 text-white/90 hover:text-white cursor-pointer">
                            <x-icon name="x" class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <div class="flex-1 flex min-h-0">
                    {{-- Daftar percakapan --}}
                    <aside :class="daftarHp ? 'flex' : 'hidden sm:flex'" class="w-full sm:w-52 border-r border-slate-200 flex-col bg-slate-50/70 overflow-y-auto shrink-0">
                        <div class="px-3 py-2 text-[11px] font-semibold text-slate-500 border-b border-slate-200/80">Percakapan Aktif</div>
                        <template x-for="d in daftar" :key="d.id">
                            <button type="button" @click="pilih(d.id)"
                                    :class="d.id === aktifId ? 'bg-white border-r-2 border-r-[#14533C]' : 'hover:bg-white/70'"
                                    class="w-full text-left px-3 py-2.5 border-b border-slate-200/60 transition-colors cursor-pointer">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-xs font-semibold text-slate-900 truncate" x-text="d.nama"></span>
                                    <span x-show="d.belumDibaca > 0" x-text="d.belumDibaca" class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-[#14533C] text-white tabular-nums"></span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="d.cuplikan"></p>
                            </button>
                        </template>
                        <p x-show="daftar.length === 0" class="p-3 text-[11px] text-slate-500">Belum ada percakapan.</p>
                    </aside>

                    {{-- Isi percakapan --}}
                    <div :class="daftarHp ? 'hidden sm:flex' : 'flex'" class="flex-1 flex-col min-w-0 bg-white">
                        <div x-ref="isi" class="flex-1 overflow-y-auto p-4 space-y-3">
                            <template x-if="aktif && pesan.length === 0">
                                <div class="h-full flex flex-col items-center justify-center text-center px-4">
                                    <p class="text-sm font-semibold text-slate-700" x-text="`Mulai percakapan dengan ${aktif.nama}`"></p>
                                    <p class="text-xs text-slate-500 mt-1 max-w-xs">{{ $pemilikChat ? 'Tanyakan ketersediaan jadwal kunjungan, keluhan anabul, atau detail layanan.' : 'Kabari pemilik tentang jadwal, perjalanan, atau hasil kunjungan.' }}</p>
                                </div>
                            </template>
                            <template x-for="m in pesan" :key="m.id">
                                <div :class="m.saya ? 'items-end' : 'items-start'" class="flex flex-col">
                                    <div :class="m.saya ? 'bg-[#14533C] text-white rounded-br-xs' : 'bg-slate-100 text-slate-800 rounded-bl-xs'"
                                         class="max-w-[82%] px-3.5 py-2.5 rounded-xl text-xs leading-relaxed whitespace-pre-line break-words">
                                        <template x-if="/^\[Hasil Cek Luka GoPet #[1-9][0-9]{0,9}\] Detail:/.test(m.pesan)">
                                            <div class="space-y-2"><strong class="block" x-text="m.pesan.split(']')[0].slice(1)"></strong><p x-text="m.pesan.split(' | ').filter(v => /^(Anabul|Prediksi|Urgensi):/.test(v)).join('\n')"></p><a class="block rounded-lg bg-white text-[#14533C] border border-emerald-200 px-3 py-2 font-semibold" :href="'/cek-luka/' + m.pesan.match(/^\[Hasil Cek Luka GoPet #([1-9][0-9]{0,9})\]/)[1] + '/detail'">Lihat detail skrining</a><p class="opacity-80">Ringkasan pesan; periksa data asli melalui detail.</p></div>
                                        </template>
                                        <template x-if="!/^\[Hasil Cek Luka GoPet #[1-9][0-9]{0,9}\] Detail:/.test(m.pesan)"><span x-text="m.pesan"></span></template>
                                    </div>
                                    <span class="text-[10px] text-slate-400 mt-1 tabular-nums" x-text="m.saya ? `${m.waktu} · ${m.dibaca ? 'Dibaca' : 'Terkirim'}` : m.waktu"></span>
                                </div>
                            </template>
                        </div>

                        <p x-show="galat" x-text="galat" class="px-3 py-1.5 text-[11px] text-red-700 bg-red-50 border-t border-red-100"></p>

                        <div class="px-3 py-2 border-t border-slate-100 flex items-center gap-1.5 overflow-x-auto bg-slate-50/50">
                            @foreach ($promptCepat as $prompt)
                                <button type="button" @click="kirim(@js($prompt))" :disabled="!aktifId || mengirim"
                                        class="text-[11px] text-slate-700 bg-white border border-slate-200 hover:border-[#14533C] hover:text-[#14533C] px-2.5 py-1 rounded-md whitespace-nowrap shrink-0 transition-colors cursor-pointer disabled:opacity-50">{{ $prompt }}</button>
                            @endforeach
                        </div>

                        <form @submit.prevent="kirim()" class="p-3 border-t border-slate-200 flex items-center gap-2 bg-white">
                            <input type="text" x-model="draft" maxlength="1000" placeholder="Tulis pesan..." :disabled="!aktifId"
                                   class="flex-1 px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C] disabled:bg-slate-50">
                            <button type="submit" aria-label="Kirim pesan" :disabled="!draft.trim() || mengirim"
                                    class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[#14533C] text-white hover:bg-[#0F3F2E] transition-colors shrink-0 cursor-pointer disabled:opacity-50">
                                <x-icon name="send" class="w-4 h-4" />
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endauth
