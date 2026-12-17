@php
    $headerUser = auth()->user();
    $headerMahasiswa = $headerUser?->mahasiswa;
    $headerNama = $headerMahasiswa?->nama ?? $headerUser?->email ?? 'Mahasiswa';
    $headerNim = $headerMahasiswa?->nim ?? '—';
    $headerFotoUrl = $headerUser?->urlFotoProfil();
    $jumlahNotifikasi = request()->routeIs('mahasiswa.notifikasi') && isset($notifikasi)
        ? collect($notifikasi)->where('unread', true)->count()
        : app(\App\BackendKel3\Dashboard\NotifikasiMahasiswa::class)->jumlahBelumDibaca($headerUser);
    $notifikasiKonfig = [
        'urlRingkasan' => route('mahasiswa.notifikasi.ringkasan'),
        'urlBaca' => route('mahasiswa.notifikasi.baca', 'k-0'),
        'urlHalaman' => route('mahasiswa.notifikasi'),
        'csrf' => csrf_token(),
        'jumlahAwal' => (int) $jumlahNotifikasi,
        'kunciSimpan' => 'sikap-mahasiswa-notifikasi-ditutup-'.($headerUser?->getKey() ?? 'anonim'),
    ];
    $pengajuanOpen = request()->routeIs('pengajuan.*');
    $mahasiswaLandingActive = request()->routeIs('mahasiswa.index');
    $mahasiswaSubmenuOpen = request()->routeIs('mahasiswa.mata-kuliah*', 'mahasiswa.prestasi*');
@endphp
<div x-data="{ openLogoutModal: false }">
<header class="sticky top-0 z-40 flex w-full shrink-0 flex-col bg-white/95 backdrop-blur-sm">
    <div class="flex h-14 w-full items-center px-3 sm:px-5 lg:h-[68px]">
        <a href="{{ route('pengajuan.index') }}" class="flex min-w-0 items-center gap-2 lg:hidden">
            <img src="{{ asset('images/logo_trk remove.png') }}" alt="Logo TRK" class="size-8 shrink-0" />
            <span class="text-[10px] font-bold leading-tight text-[#1f66e5]">TEKNOLOGI<br>REKAYASA KOMPUTER</span>
        </a>

        <div class="ml-auto flex items-center gap-2 sm:gap-3">
            <div x-data="mahasiswaNotifBell(@js($notifikasiKonfig))"
                 x-init="mulai()"
                 x-on:notif-count.window="jumlah = Number($event.detail)"
                 x-on:mahasiswa-notif-read.window="sudahDibaca($event.detail)"
                 x-on:mahasiswa-notif-all-read.window="semuaDibaca()"
                 class="relative">
                <a href="{{ route('mahasiswa.notifikasi') }}"
                   :aria-label="jumlah > 0 ? `Notifikasi, ${jumlah} belum dibaca` : 'Notifikasi'"
                   @if (request()->routeIs('mahasiswa.notifikasi')) aria-current="page" @endif
                   class="relative flex size-10 shrink-0 items-center justify-center rounded-lg transition {{ request()->routeIs('mahasiswa.notifikasi') ? 'bg-blue-100 text-brand' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15zM10 20.5a2 2 0 0 0 4 0"/>
                    </svg>
                    <span x-cloak x-show="jumlah > 0" x-text="jumlah > 99 ? '99+' : jumlah" aria-hidden="true"
                          class="absolute right-0 top-0 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white"></span>
                </a>

                <div x-show="popup" x-cloak x-transition
                     x-on:click.outside="tutup()"
                     class="fixed inset-x-3 top-16 z-[60] max-h-[calc(100dvh-5rem)] overflow-x-hidden overflow-y-auto overscroll-contain rounded-xl border border-gray-200 bg-white shadow-xl lg:absolute lg:inset-x-auto lg:right-0 lg:top-full lg:mt-2 lg:max-h-[calc(100dvh-6rem)] lg:w-80 lg:max-w-[calc(100vw-2rem)]"
                     role="region" aria-label="Notifikasi terbaru">
                    <div class="flex items-center justify-between border-b border-gray-100 px-3.5 py-3">
                        <span class="text-sm font-semibold text-gray-900">Notifikasi terbaru</span>
                        <button type="button" x-on:click="tutup()" aria-label="Tutup notifikasi"
                                class="flex size-7 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                            <i class="ti ti-x text-base" aria-hidden="true"></i>
                        </button>
                    </div>
                    <a href="#"
                       x-on:click.prevent="bukaPopup()"
                       class="flex gap-3 px-3.5 py-3.5 transition hover:bg-blue-50">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg"
                              :class="warnaIcon[popup?.type] || warnaIcon.pengajuan">
                            <i class="ti text-lg" :class="ikon[popup?.type] || ikon.pengajuan" aria-hidden="true"></i>
                        </span>
                        <span class="flex min-w-0 flex-1 flex-col gap-1">
                            <span class="flex items-start justify-between gap-2">
                                <span class="line-clamp-2 min-w-0 break-words text-sm font-semibold text-gray-900" x-text="popup?.title"></span>
                                <span class="shrink-0 whitespace-nowrap text-[11px] text-gray-400" x-text="popup?.time"></span>
                            </span>
                            <span class="line-clamp-3 break-words text-xs leading-5 text-gray-600" x-text="popup?.body"></span>
                            <span class="mt-1 text-xs font-semibold text-blue-700">Buka notifikasi</span>
                        </span>
                    </a>
                </div>

                <div x-show="pollError && !popup" x-cloak role="alert"
                     class="fixed inset-x-3 top-16 z-[60] max-h-[calc(100dvh-5rem)] overflow-y-auto overscroll-contain rounded-lg border border-red-200 bg-white p-3 text-xs text-red-700 shadow-lg lg:absolute lg:inset-x-auto lg:right-0 lg:top-full lg:mt-2 lg:w-72">
                    <span class="break-words" x-text="pollError"></span>
                    <button type="button" x-on:click="muatTerbaru()" class="ml-1 font-semibold underline">Coba lagi</button>
                </div>
            </div>

        <div x-data="{ openProfile: false }" class="relative">
            <button x-on:click="openProfile = !openProfile" @click.outside="openProfile = false" type="button" aria-label="Menu profil mahasiswa" class="flex items-center gap-1 rounded-lg p-1 transition hover:bg-[#F3F4F6] sm:gap-3">
                @if ($headerFotoUrl)
                    <img src="{{ $headerFotoUrl }}" alt="Foto profil {{ $headerNama }}" class="size-10 shrink-0 rounded-full object-cover">
                @else
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#DBEAFE] text-base font-semibold text-[#1f66e5]" aria-hidden="true">{{ strtoupper(\Illuminate\Support\Str::substr($headerNama, 0, 1)) }}</span>
                @endif
                <div class="hidden flex-col text-left sm:flex">
                    <span class="text-xs font-bold leading-tight text-[#111827] sm:text-sm">{{ $headerNama }}</span>
                    <span class="text-xs text-[#6B7280]">Mahasiswa</span>
                </div>
                <svg class="hidden size-4 text-[#6B7280] transition-transform duration-200 sm:block" x-bind:class="openProfile ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>

            <div x-show="openProfile" x-cloak
                 x-transition:enter="transition ease-out duration-100"
                 x-transition:enter-start="transform opacity-0 scale-95"
                 x-transition:enter-end="transform opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-75"
                 x-transition:leave-start="transform opacity-100 scale-100"
                 x-transition:leave-end="transform opacity-0 scale-95"
                 class="absolute right-0 top-full z-50 mt-2 w-64 rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-[0_10px_25px_rgba(0,0,0,0.08)]">
                <div class="flex flex-col gap-0.5 border-b border-[#E5E7EB] pb-4">
                    <span class="text-lg font-bold text-[#111827]">{{ $headerNama }}</span>
                    <span class="text-sm text-[#6B7280]">Mahasiswa • NIM {{ $headerNim }}</span>
                </div>

                <div class="flex flex-col gap-2 pt-4">
                    <a href="{{ route('mahasiswa.profil') }}" class="flex items-center gap-3 rounded-xl px-2 py-1.5 text-base font-medium text-[#374151] transition hover:bg-[#F3F4F6]">
                        <svg class="size-5 text-[#6B7280]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7z"></path>
                        </svg>
                        <span>Profil Saya</span>
                    </a>

                    @if (Route::has('logout'))
                        <button type="button"
                                x-on:click="openProfile = false; openLogoutModal = true"
                                class="flex w-full items-center gap-3 rounded-xl px-2 py-1.5 text-left text-base font-semibold text-[#E5484D] transition hover:bg-[#FEF2F2]">
                            <svg class="size-5 text-[#E5484D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0-4-4m4 4H7m6 4v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1"></path>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

</header>

<div data-student-mobile-nav x-data="{ open: false }" class="w-full bg-linear-to-r from-[#1f66e5] via-[#1550bd] to-[#0b2f7a] text-white lg:hidden">
        <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="mobile-pengajuan-nav"
                class="flex h-11 w-full items-center gap-2 px-4 text-sm font-semibold">
            <i class="ti ti-menu-2 text-lg"></i>
            <span>Menu navigasi</span>
            <i class="ti ti-chevron-down ml-auto transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
        </button>
        <nav id="mobile-pengajuan-nav" aria-label="Navigasi mahasiswa" x-show="open" x-cloak x-transition class="flex w-full flex-col gap-1 px-3 pb-3">
            <a @click="open = false" href="{{ route('mahasiswa.dashboard') }}" @if (request()->routeIs('mahasiswa.dashboard')) aria-current="page" @endif
               class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm transition {{ request()->routeIs('mahasiswa.dashboard') ? 'bg-white text-[#1f66e5] font-semibold' : 'text-white hover:bg-white/10' }}">
                <i class="ti ti-category text-lg"></i>Dashboard
            </a>
            <div x-data="{ openSubmenu: @js($pengajuanOpen) }" class="flex flex-col gap-1">
                <button type="button" @click="openSubmenu = !openSubmenu" :aria-expanded="openSubmenu"
                        class="flex h-10 items-center gap-3 rounded-lg px-3 text-left text-sm transition {{ request()->routeIs('pengajuan.*') ? 'bg-white/10 font-semibold text-white' : 'text-white hover:bg-white/10' }}">
                    <i class="ti ti-book text-lg"></i>
                    <span class="flex-1">Pengajuan</span>
                    <i class="ti ti-chevron-down transition-transform" :class="openSubmenu ? 'rotate-180' : ''"></i>
                </button>
                <div x-show="openSubmenu" x-cloak class="flex flex-col gap-1 pl-10">
                    <a @click="open = false" href="{{ route('pengajuan.index') }}"
                       class="flex h-9 items-center gap-2 rounded-lg px-3 text-sm transition {{ request()->routeIs('pengajuan.index', 'pengajuan.create', 'pengajuan.show', 'pengajuan.edit', 'pengajuan.store', 'pengajuan.update') ? 'bg-white text-[#1f66e5] font-semibold' : 'text-white hover:bg-white/10' }}">
                        <i class="ti ti-calendar-event text-base" aria-hidden="true"></i>
                        Kegiatan Mahasiswa
                    </a>
                    <a @click="open = false" href="{{ route('pengajuan.berita.index') }}"
                       class="flex h-9 items-center gap-2 rounded-lg px-3 text-sm transition {{ request()->routeIs('pengajuan.berita.*') ? 'bg-white text-[#1f66e5] font-semibold' : 'text-white hover:bg-white/10' }}">
                        <i class="ti ti-news text-base" aria-hidden="true"></i>
                        Berita
                    </a>
                </div>
            </div>
            <div x-data="{ openMhs: @js($mahasiswaSubmenuOpen) }" class="flex flex-col gap-1">
                <div class="flex items-center rounded-lg {{ $mahasiswaLandingActive ? 'bg-white text-[#1f66e5]' : '' }}">
                    <a @click="open = false" href="{{ route('mahasiswa.index') }}"
                       @if (request()->routeIs('mahasiswa.index')) aria-current="page" @endif
                       class="flex h-10 flex-1 items-center gap-3 rounded-l-lg px-3 text-sm font-semibold transition-colors {{ $mahasiswaLandingActive ? 'text-[#1f66e5]' : 'text-white hover:bg-white/10' }}">
                        <i class="ti ti-users text-lg"></i>
                        <span class="flex-1">Mahasiswa</span>
                    </a>
                    <button type="button" x-on:click="openMhs = !openMhs" :aria-expanded="openMhs"
                            aria-controls="mobile-mahasiswa-submenu" aria-label="Buka atau tutup submenu Mahasiswa"
                            class="flex h-10 items-center rounded-r-lg px-3 transition-colors {{ $mahasiswaLandingActive ? 'text-[#1f66e5]' : 'text-white hover:bg-white/10' }}">
                        <i class="ti ti-chevron-down text-base transition-transform duration-200" :class="openMhs ? 'rotate-180' : ''"></i>
                    </button>
                </div>
                <div id="mobile-mahasiswa-submenu" x-show="openMhs" x-cloak x-transition class="flex flex-col gap-1">
                    @foreach (['Mata kuliah' => 'mahasiswa.mata-kuliah', 'Prestasi' => 'mahasiswa.prestasi'] as $label => $routeName)
                        <a @click="open = false" href="{{ route($routeName) }}"
                           class="flex h-9 items-center gap-2 rounded-lg pl-10 pr-3 text-sm transition {{ request()->routeIs($routeName.'*') ? 'bg-white text-[#1f66e5] font-semibold' : 'text-white hover:bg-white/10' }}">
                            <i class="ti {{ $label === 'Mata kuliah' ? 'ti-book-2' : 'ti-trophy' }} text-base" aria-hidden="true"></i>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
            <a @click="open = false" href="{{ route('kegiatan.index') }}"
               class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm transition {{ request()->routeIs('kegiatan.*') ? 'bg-white text-[#1f66e5] font-semibold' : 'text-white hover:bg-white/10' }}">
                <i class="ti ti-rocket text-lg"></i>Kegiatan
            </a>
        </nav>
</div>

@if (Route::has('logout'))
    <div x-show="openLogoutModal" x-cloak x-transition.opacity
         x-on:keydown.escape.window="openLogoutModal = false"
         class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
         x-on:click.self="openLogoutModal = false">
        <div role="alertdialog" aria-modal="true" aria-labelledby="judul-logout-header"
             class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div class="flex items-start gap-3.5">
                <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-red-100 text-[#EF4444]">
                    <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </div>
                <div class="flex flex-col gap-1">
                    <h3 id="judul-logout-header" class="text-base font-bold text-[#111827] sm:text-lg">Keluar dari aplikasi?</h3>
                    <p class="text-xs leading-relaxed text-[#6B7280]">
                        Apakah Anda yakin ingin keluar dari akun ini? Anda perlu masuk kembali untuk mengakses halaman mahasiswa.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2 border-t border-[#F3F4F6] pt-4">
                <button type="button" x-on:click="openLogoutModal = false"
                        class="rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-semibold text-[#4B5563] transition hover:bg-gray-50">
                    Batal
                </button>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="rounded-xl bg-[#EF4444] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-red-600">
                        Ya, Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('mahasiswaNotifBell', (konfig) => ({
                    jumlah: konfig.jumlahAwal,
                    popup: null,
                    pollError: '',
                    sedangMemuat: false,
                    dismissedId: '',
                    interval: null,
                    onVisibilityChange: null,
                    ikon: {
                        pengajuan: 'ti-clipboard-check',
                        kegiatan: 'ti-calendar-event',
                        tim: 'ti-users',
                        sistem: 'ti-speakerphone',
                    },
                    warnaIcon: {
                        pengajuan: 'bg-blue-100 text-blue-700',
                        kegiatan: 'bg-amber-100 text-amber-700',
                        tim: 'bg-violet-100 text-violet-700',
                        sistem: 'bg-emerald-100 text-emerald-700',
                    },

                    mulai() {
                        try {
                            this.dismissedId = window.localStorage.getItem(konfig.kunciSimpan) || '';
                        } catch (error) {
                            this.pollError = 'Preferensi popup notifikasi tidak dapat disimpan.';
                            console.error('Gagal membaca preferensi popup notifikasi.', error);
                        }

                        this.muatTerbaru();
                        this.interval = window.setInterval(() => {
                            if (!document.hidden) this.muatTerbaru();
                        }, 15000);
                        this.onVisibilityChange = () => {
                            if (!document.hidden) this.muatTerbaru();
                        };
                        document.addEventListener('visibilitychange', this.onVisibilityChange);
                    },

                    destroy() {
                        window.clearInterval(this.interval);
                        if (this.onVisibilityChange) {
                            document.removeEventListener('visibilitychange', this.onVisibilityChange);
                        }
                    },

                    simpanDismissed(id) {
                        if (!id) return;
                        this.dismissedId = String(id);
                        try {
                            window.localStorage.setItem(konfig.kunciSimpan, this.dismissedId);
                        } catch (error) {
                            this.pollError = 'Preferensi popup notifikasi tidak dapat disimpan.';
                            console.error('Gagal menyimpan preferensi popup notifikasi.', error);
                        }
                    },

                    async muatTerbaru() {
                        if (this.sedangMemuat) return;
                        this.sedangMemuat = true;
                        try {
                            const response = await fetch(konfig.urlRingkasan, {
                                credentials: 'same-origin',
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            });
                            const hasil = await response.json();
                            if (!response.ok || hasil.ok !== true || !hasil.data) {
                                throw new Error(hasil.message || 'Ringkasan notifikasi gagal dimuat.');
                            }

                            this.jumlah = Number(hasil.data.jumlah_belum_dibaca) || 0;
                            const terbaru = hasil.data.terbaru;
                            this.popup = terbaru && terbaru.unread && String(terbaru.id) !== this.dismissedId
                                ? terbaru
                                : null;
                            this.pollError = '';
                        } catch (error) {
                            this.pollError = 'Notifikasi gagal diperbarui. Periksa koneksi lalu coba lagi.';
                            console.error('Gagal memuat ringkasan notifikasi mahasiswa.', error);
                        } finally {
                            this.sedangMemuat = false;
                        }
                    },

                    tutup() {
                        if (this.popup) this.simpanDismissed(this.popup.id);
                        this.popup = null;
                    },

                    sudahDibaca(id) {
                        this.simpanDismissed(id);
                        if (this.popup && String(this.popup.id) === String(id)) this.popup = null;
                    },

                    semuaDibaca() {
                        if (this.popup) this.simpanDismissed(this.popup.id);
                        this.popup = null;
                        this.jumlah = 0;
                    },

                    async bukaPopup() {
                        if (!this.popup) return;
                        const notifikasi = this.popup;
                        try {
                            if (notifikasi.unread) {
                                const response = await fetch(konfig.urlBaca.replace('k-0', encodeURIComponent(notifikasi.id)), {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: {
                                        'X-CSRF-TOKEN': konfig.csrf,
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'application/json',
                                    },
                                });
                                const hasil = await response.json();
                                if (!response.ok || hasil.ok !== true) {
                                    throw new Error(hasil.message || 'Notifikasi gagal ditandai dibaca.');
                                }
                                this.jumlah = Math.max(0, this.jumlah - 1);
                            }

                            this.simpanDismissed(notifikasi.id);
                            this.popup = null;
                            window.location.assign(notifikasi.href && notifikasi.href !== '#' ? notifikasi.href : konfig.urlHalaman);
                        } catch (error) {
                            this.pollError = error.message || 'Notifikasi gagal dibuka.';
                            console.error('Gagal membuka notifikasi terbaru.', error);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endonce
