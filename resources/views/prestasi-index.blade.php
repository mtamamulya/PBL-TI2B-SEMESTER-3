@extends('layouts.publik')

@section('title', 'Prestasi TRK')

@section('content')
    <div class="min-h-screen bg-white text-[#071E38]" style="font-family: 'Plus Jakarta Sans', sans-serif;">

        {{-- Navbar bersama --}}
        <x-navbar-publik />

        <main class="mx-auto max-w-[1200px] px-4 pb-16 pt-20 sm:px-6 md:pt-24 lg:px-8" x-data="prestasiFilter()">

            {{-- Breadcrumb + Judul --}}
            <div class="flex flex-col gap-2">
                <p class="text-sm leading-[22px] tracking-[-0.18px] text-[#737C8D]">
                    <a href="{{ route('home') }}" class="hover:text-[#27F] hover:underline">Beranda</a> / Prestasi
                </p>
                <h1
                    class="text-3xl font-bold leading-tight tracking-[-0.4px] text-[#071E38] sm:text-4xl md:text-5xl md:leading-[58px]">
                    Prestasi TRK
                </h1>
            </div>

            {{-- Searchbar + Filter Kategori & Urutan (instan client-side, fallback GET bila JS mati) --}}
            <form method="GET" action="{{ route('publik.prestasi.index') }}" @submit.prevent
                class="mt-5 flex flex-col gap-2.5 rounded-xl border border-[#E5E7EB] bg-[#F8FAFC] p-3 sm:flex-row sm:flex-wrap sm:items-center lg:flex-nowrap">
                {{-- Input Pencarian --}}
                <div class="relative min-w-0 flex-1">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#7D8999]"
                        xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input type="text" name="q" value="{{ $q ?? '' }}" x-model="q"
                        placeholder="Cari prestasi, bidang prestasi, atau capaian..." aria-label="Cari prestasi"
                        class="h-10 w-full rounded-lg border border-[#DCE3EC] bg-white pl-10 pr-8 text-sm text-[#071E38] placeholder-[#7D8999] outline-none transition focus:border-[#2277FF] focus:ring-2 focus:ring-[#2277FF]/15">
                    <button type="button" x-cloak x-show="q.trim() !== ''" @click="q = ''" aria-label="Hapus pencarian"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 cursor-pointer rounded p-0.5 text-[#7D8999] hover:text-[#071E38]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Filter Kategori & Urutan --}}
                <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                    <select name="kategori" x-model="kategori" aria-label="Filter kategori prestasi"
                        class="h-10 min-w-[160px] flex-1 cursor-pointer rounded-lg border border-[#DCE3EC] bg-white px-3 text-sm font-medium text-[#071E38] outline-none transition focus:border-[#2277FF] focus:ring-2 focus:ring-[#2277FF]/15 sm:flex-none">
                        <option value="">Semua Kategori</option>
                        @foreach ($kategoriList ?? [] as $kat)
                            <option value="{{ $kat }}" @selected(($kategoriAktif ?? '') === $kat)>{{ $kat }}</option>
                        @endforeach
                    </select>

                    <select name="urut" x-model="urut" aria-label="Urutkan prestasi"
                        class="h-10 min-w-[120px] flex-1 cursor-pointer rounded-lg border border-[#DCE3EC] bg-white px-3 text-sm font-medium text-[#071E38] outline-none transition focus:border-[#2277FF] focus:ring-2 focus:ring-[#2277FF]/15 sm:flex-none">
                        <option value="terbaru" @selected(($urut ?? 'terbaru') === 'terbaru')>Terbaru</option>
                        <option value="terlama" @selected(($urut ?? 'terbaru') === 'terlama')>Terlama</option>
                    </select>

                    <noscript>
                        <button type="submit"
                            class="h-10 cursor-pointer rounded-lg bg-[#2277FF] px-4 text-sm font-semibold text-white transition hover:bg-[#1A63D9]">
                            Cari
                        </button>
                    </noscript>

                    <button type="button" x-cloak x-show="adaFilter" @click="resetFilter()"
                        class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg border border-[#DCE3EC] bg-white px-3.5 text-sm font-medium text-[#64758A] transition hover:border-[#2277FF] hover:text-[#2277FF]">
                        Reset
                    </button>
                </div>
            </form>

            <p x-cloak x-show="q.trim() !== '' || kategori !== ''" class="mt-3 text-xs text-[#64758A]">
                Menampilkan <span class="font-semibold text-[#071E38]"
                    x-text="tersaring.length">{{ $prestasi->total() }}</span> prestasi
                <template x-if="q.trim() !== ''">
                    <span>untuk kata kunci <span class="font-semibold text-[#071E38]">“<span
                                x-text="q.trim()"></span>”</span></span>
                </template>
                <template x-if="kategori !== ''">
                    <span>di kategori <span class="font-semibold text-[#071E38]" x-text="kategori"></span></span>
                </template>
            </p>

            <div class="mt-6 flex flex-col gap-8 lg:flex-row lg:items-start lg:gap-10">

                {{-- Daftar prestasi + paginasi (Alpine instan) --}}
                <div class="flex w-full min-w-0 flex-col gap-5 lg:flex-1">
                    <div class="flex flex-col">
                        <template x-for="item in halamanPrestasi" :key="item.id">
                            <div class="flex flex-col gap-[18px] pt-2.5">
                                <div class="flex flex-col items-start gap-[15px] sm:flex-row sm:items-center">
                                    <a :href="item.url" :aria-label="'Lihat detail ' + item.judul"
                                        class="relative flex h-[170px] w-full shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#E4EDFB] text-[#2277FF] transition-opacity hover:opacity-90 sm:h-[155px] sm:w-[220px] md:w-[250px] lg:w-[240px] xl:h-[170px] xl:w-[280px]">
                                        <img x-show="item.img" x-cloak :src="item.img || null" x-on:error="item.img = null" alt="" class="absolute inset-0 h-full w-full object-cover">
                                        <svg x-show="!item.img" x-cloak xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                                            stroke-linejoin="round" aria-hidden="true">
                                            <path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z" />
                                            <path d="M7 6H4v2a4 4 0 0 0 4 4M17 6h3v2a4 4 0 0 1-4 4" />
                                        </svg>
                                    </a>
                                    <div class="flex min-w-0 flex-1 flex-col items-start gap-[5px]">
                                        <span
                                            class="rounded-full bg-[#CDDEF9] px-2.5 py-0.5 text-[11px] font-semibold text-[#0B3A8C]"
                                            x-text="item.capaian"></span>
                                        <h2 class="text-base font-semibold leading-[22px] tracking-[-0.18px]">
                                            <a :href="item.url" class="hover:text-[#27F] hover:underline"
                                                x-text="item.judul"></a>
                                        </h2>
                                        <p class="text-xs leading-4 tracking-[-0.12px] text-[#7D8999]">
                                            <span x-text="item.kategori"></span>
                                            <template x-if="item.bidang">
                                                <span x-text="' · ' + item.bidang"></span>
                                            </template>
                                            <template x-if="item.tanggal_ringkas">
                                                <span x-text="' · ' + item.tanggal_ringkas"></span>
                                            </template>
                                        </p>
                                        <p class="text-justify text-xs leading-5 tracking-[-0.12px] text-[#4B5563] sm:text-[13px]"
                                            x-text="item.ringkasan"></p>
                                        <a :href="item.url"
                                            class="text-xs font-semibold leading-4 tracking-[-0.12px] text-[#27F] hover:underline">
                                            Lihat selengkapnya »
                                        </a>
                                    </div>
                                </div>
                                <div class="h-px w-full bg-[#E6E9EE]"></div>
                            </div>
                        </template>

                        <template x-if="tersaring.length === 0">
                            <div
                                class="flex flex-col items-center gap-3 rounded-xl border border-[#E6E9EE] bg-[#F8FAFC] px-6 py-12 text-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                                    stroke-linejoin="round" class="text-[#8A8A90]" aria-hidden="true">
                                    <path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z" />
                                    <path d="M7 6H4v2a4 4 0 0 0 4 4M17 6h3v2a4 4 0 0 1-4 4" />
                                </svg>
                                <p class="text-sm font-medium text-[#64758A]">
                                    <span
                                        x-text="adaFilter ? 'Tidak ada prestasi yang cocok dengan pencarian atau filter Anda.' : 'Belum ada data prestasi.'"></span>
                                </p>
                                <button type="button" x-show="adaFilter" @click="resetFilter()"
                                    class="cursor-pointer rounded-lg border border-[#2277FF] px-4 py-1.5 text-xs font-semibold text-[#2277FF] transition hover:bg-[#2277FF] hover:text-white">
                                    Lihat Semua Prestasi
                                </button>
                            </div>
                        </template>
                    </div>

                    {{-- Paginasi instan --}}
                    <nav x-cloak x-show="totalHalaman > 1" class="flex flex-wrap items-center justify-center gap-2 py-5"
                        aria-label="Paginasi">
                        <button type="button" @click="bukaHalaman(halamanAktif - 1)" :disabled="halamanAktif <= 1"
                            aria-label="Sebelumnya"
                            :class="halamanAktif <= 1 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:opacity-90'"
                            class="flex h-8 w-8 items-center justify-center rounded bg-[#27F] text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M15 6l-6 6l6 6" />
                            </svg>
                        </button>

                        <template x-for="(p, idx) in daftarHalaman" :key="idx">
                            <span>
                                <template x-if="p === '...'">
                                    <span
                                        class="flex h-8 w-8 items-center justify-center rounded border border-[#DFE3E8] text-sm font-bold">...</span>
                                </template>
                                <template x-if="p !== '...'">
                                    <button type="button" @click="bukaHalaman(p)" x-text="p"
                                        :class="p === halamanAktif
                                                ? 'border-[#27F] bg-white text-[#27F]'
                                                : 'border-[#DFE3E8] bg-white text-[#0A0A0A] hover:border-[#27F] hover:text-[#27F] cursor-pointer'"
                                        class="flex h-8 w-8 items-center justify-center rounded border text-sm font-bold tracking-[-0.16px]"></button>
                                </template>
                            </span>
                        </template>

                        <button type="button" @click="bukaHalaman(halamanAktif + 1)"
                            :disabled="halamanAktif >= totalHalaman" aria-label="Berikutnya"
                            :class="halamanAktif >= totalHalaman ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:opacity-90'"
                            class="flex h-8 w-8 items-center justify-center rounded border border-[#27F] bg-[#CDDEF9] text-[#27F]">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 6l6 6l-6 6" />
                            </svg>
                        </button>
                    </nav>
                </div>

                {{-- Sidebar: Prestasi Terbaru & Prestasi Akademik (menempel/sticky) --}}
                <aside
                    class="flex w-full shrink-0 flex-col gap-6 lg:self-start lg:sticky lg:top-[90px] lg:w-[310px] xl:w-[360px]">
                    @foreach (['Prestasi Terbaru' => $terbaru, 'Prestasi Akademik' => $akademik] as $judulBlok => $daftarBlok)
                        <section class="w-full">
                            <h3 class="text-xl font-bold leading-[28px] tracking-[-0.15px] text-[#071E38] lg:text-2xl">
                                {{ $judulBlok }}</h3>
                            <div class="h-1 w-full bg-gradient-to-r from-[#3979BA] to-[#9CB7D5]"></div>

                            <div class="flex flex-col gap-3 pt-[14px]">
                                @forelse ($daftarBlok as $s)
                                    <a href="{{ $s['url'] }}"
                                        class="group flex items-center gap-[11px] rounded-lg p-1 transition-colors hover:bg-[#F8FAFC]">
                                        <div
                                            class="flex h-[64px] w-[96px] shrink-0 items-center justify-center overflow-hidden rounded-lg bg-[#E4EDFB] text-[#2277FF]">
                                            @if (! empty($s['img']))
                                                <img src="{{ $s['img'] }}" alt="" class="h-full w-full object-cover"
                                                    onerror="this.hidden = true; this.nextElementSibling.classList.remove('hidden');">
                                            @endif
                                            <svg class="{{ ! empty($s['img']) ? 'hidden' : '' }}" xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" aria-hidden="true">
                                                <path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z" />
                                                <path d="M7 6H4v2a4 4 0 0 0 4 4M17 6h3v2a4 4 0 0 1-4 4" />
                                            </svg>
                                        </div>
                                        <div class="flex min-w-0 flex-col gap-[5px]">
                                            <p
                                                class="line-clamp-2 text-[14px] font-bold leading-[19px] tracking-[-0.18px] text-[#071E38] group-hover:text-[#27F]">
                                                {{ $s['judul'] }}
                                            </p>
                                            <p class="text-xs leading-4 text-[#7D8999]">
                                                {{ $s['capaian'] }}{{ !empty($s['bidang']) ? ' · ' . $s['bidang'] : '' }}
                                            </p>
                                        </div>
                                    </a>
                                @empty
                                    <p class="text-sm text-[#7D8999]">Belum ada data.</p>
                                @endforelse
                                <div class="h-px w-full bg-[#E6E9EE]"></div>
                            </div>
                        </section>
                    @endforeach
                </aside>
            </div>
        </main>

        {{-- Footer bersama --}}
        <x-footer />
    </div>
@endsection

@push('scripts')
    @php
        $prestasiFilterData = [
            'items' => $semuaRingkas ?? [],
            'q' => $q ?? '',
            'kategori' => $kategoriAktif ?? '',
            'urut' => $urut ?? 'terbaru',
            'page' => $prestasi->currentPage(),
        ];
    @endphp
    <script type="application/json" id="prestasi-filter-data">@json($prestasiFilterData)</script>
    <script>
        window.prestasiFilter = function () {
            let awal = {};
            try {
                awal = JSON.parse(document.getElementById('prestasi-filter-data')?.textContent || '{}');
            } catch (e) {
                awal = {};
            }

            return {
                semua: Array.isArray(awal.items) ? awal.items : [],
                q: awal.q || '',
                kategori: awal.kategori || '',
                urut: awal.urut === 'terlama' ? 'terlama' : 'terbaru',
                halaman: Math.max(1, Number(awal.page || 1)),
                perHalaman: 4,

                init() {
                    this.$watch('q', () => {
                        this.halaman = 1;
                        this.syncUrl();
                    });
                    this.$watch('kategori', () => {
                        this.halaman = 1;
                        this.syncUrl();
                    });
                    this.$watch('urut', () => {
                        this.halaman = 1;
                        this.syncUrl();
                    });
                },

                get tersaring() {
                    const kata = this.q.trim().toLowerCase();
                    const kat = this.kategori.trim().toLowerCase();
                    let hasil = this.semua;

                    if (kata !== '') {
                        hasil = hasil.filter(item => {
                            const teks = `${item.judul || ''} ${item.ringkasan || ''} ${item.kategori || ''} ${item.capaian || ''} ${item.bidang || ''} ${item.penyelenggara || ''}`.toLowerCase();
                            return teks.includes(kata);
                        });
                    }

                    if (kat !== '') {
                        hasil = hasil.filter(item => (item.kategori || '').toLowerCase() === kat);
                    }

                    return [...hasil].sort((a, b) => {
                        const ta = Number(a.timestamp || 0);
                        const tb = Number(b.timestamp || 0);
                        if (ta !== tb) {
                            return this.urut === 'terlama' ? ta - tb : tb - ta;
                        }
                        const ia = Number(a.id || 0);
                        const ib = Number(b.id || 0);
                        return this.urut === 'terlama' ? ia - ib : ib - ia;
                    });
                },

                get totalHalaman() {
                    return Math.max(1, Math.ceil(this.tersaring.length / this.perHalaman));
                },

                get halamanAktif() {
                    return Math.min(this.halaman, this.totalHalaman);
                },

                get halamanPrestasi() {
                    const start = (this.halamanAktif - 1) * this.perHalaman;
                    return this.tersaring.slice(start, start + this.perHalaman);
                },

                get daftarHalaman() {
                    const now = this.halamanAktif;
                    const last = this.totalHalaman;
                    const nums = [...new Set([1, 2, now - 1, now, now + 1, last - 1, last].filter(p => p >= 1 && p <= last))].sort((a, b) => a - b);
                    const out = [];
                    let prev = 0;

                    for (const p of nums) {
                        if (p - prev > 1) out.push('...');
                        out.push(p);
                        prev = p;
                    }

                    return out;
                },

                get adaFilter() {
                    return this.q.trim() !== '' || this.kategori !== '' || this.urut !== 'terbaru';
                },

                bukaHalaman(p) {
                    if (p === '...' || p < 1 || p > this.totalHalaman || p === this.halamanAktif) return;
                    this.halaman = p;
                    this.syncUrl();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                resetFilter() {
                    this.q = '';
                    this.kategori = '';
                    this.urut = 'terbaru';
                    this.halaman = 1;
                    this.syncUrl();
                },

                syncUrl() {
                    const params = new URLSearchParams();
                    if (this.q.trim() !== '') params.set('q', this.q.trim());
                    if (this.kategori !== '') params.set('kategori', this.kategori);
                    if (this.urut !== 'terbaru') params.set('urut', this.urut);
                    if (this.halamanAktif > 1) params.set('page', String(this.halamanAktif));
                    const qs = params.toString();
                    window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
                },
            };
        };
    </script>
@endpush
