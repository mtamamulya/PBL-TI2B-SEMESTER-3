@extends('layouts.mahasiswa-tim')

@section('title', 'Mata Kuliah')

@section('content')
@php
    $subjudul = [
        'semua'    => 'Telusuri catatan mata kuliah Anda dari semester sebelumnya.',
        'berjalan' => 'Pantau mata kuliah dan beban studi Anda pada semester aktif.',
        'katalog'  => 'Lihat seluruh mata kuliah dari Tingkat 1 sampai Tingkat 4.',
    ][$tab];

    $judulKartu = [
        'semua'    => 'Riwayat Mata Kuliah',
        'berjalan' => 'Paket Mata Kuliah',
        'katalog'  => 'Semua Mata Kuliah',
    ][$tab];

    $ketKartu = [
        'semua'    => 'Temukan mata kuliah berdasarkan tingkat, semester, tahun akademik, atau nama mata kuliah.',
        'berjalan' => 'Daftar mata kuliah yang ditetapkan untuk semester aktif Anda.',
        'katalog'  => 'Temukan mata kuliah berdasarkan tingkat, semester, tahun akademik, atau nama mata kuliah.',
    ][$tab];

    $tabs = [
        ['berjalan', 'Semester Berjalan',   'mahasiswa.mata-kuliah.berjalan'],
        ['katalog',  'Semua Mata Kuliah',   'mahasiswa.mata-kuliah.katalog'],
        ['semua',    'Riwayat Mata Kuliah', 'mahasiswa.mata-kuliah.riwayat'],
    ];

    $n = $rows->count();
    $pakaiSks = $tab === 'berjalan';
    $kolomAkhir = $pakaiSks ? 'SKS' : 'Tahun Akademik';
    $tingkatOpsi = [1 => 'Tingkat 1', 2 => 'Tingkat 2', 3 => 'Tingkat 3', 4 => 'Tingkat 4'];
    $tahunOptions = array_combine($tahunList, $tahunList) ?: [];
    $selects = [
        ['semester', 'Semua Semester', ['Ganjil' => 'Ganjil', 'Genap' => 'Genap']],
        ['tingkat', 'Semua Tingkat', $tingkatOpsi],
        ['tahun', 'Tahun Akademik', $tahunOptions],
    ];

    $adaFilterAktif = ($filter['q'] ?? '') !== ''
        || ($filter['semester'] ?? '') !== ''
        || ($filter['tingkat'] ?? '') !== ''
        || ($filter['tahun'] ?? '') !== '';

    $teksKosong = $adaFilterAktif
        ? 'Tidak ada mata kuliah yang cocok dengan filter.'
        : ($pesanKosong ?? 'Belum ada data untuk ditampilkan');

    $perPage = 5;
    $totalHal = max(1, (int) ceil($n / $perPage));
    $halaman = max(1, min((int) request()->query('page', 1), $totalHal));
    $barisTampil = $rows->forPage($halaman, $perPage)->values();
    $dari = $n ? ($halaman - 1) * $perPage + 1 : 0;
    $sampai = min($halaman * $perPage, $n);
    $urlHal = fn (int $p) => request()->fullUrlWithQuery(['page' => $p]).'#daftar-mata-kuliah';
    $nomor = $totalHal <= 7
        ? range(1, $totalHal)
        : collect([1, $halaman - 1, $halaman, $halaman + 1, $totalHal])
            ->filter(fn ($p) => $p >= 1 && $p <= $totalHal)
            ->unique()->sort()->values()->all();

    $cardCls  = 'rounded-lg bg-white p-4 shadow-sm sm:p-5';
    $badgeCls = 'shrink-0 rounded-md bg-blue-100 px-3.5 py-2 text-sm font-medium text-brand';
    $selCls   = 'h-11 w-full appearance-none rounded-lg border border-gray-300 bg-white pl-3.5 pr-9 text-sm text-gray-800 outline-none transition focus:border-brand';
@endphp

<div class="mahasiswa-course-page flex flex-col gap-5">
    {{-- Judul halaman (Style Pengajuan) --}}
    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-bold tracking-tight text-gray-900">Mata Kuliah</h1>
        <p class="text-2xl text-gray-400">{{ $subjudul }}</p>
        <x-mahasiswa.breadcrumb :items="[
            ['Dashboard', 'mahasiswa.dashboard'],
            ['Mahasiswa', 'mahasiswa.index'],
            ['Mata Kuliah'],
        ]" />
    </div>

    {{-- Tab navigasi --}}
    <nav aria-label="Tampilan mata kuliah" class="max-w-full overflow-x-auto">
        <div class="inline-flex gap-2">
            @foreach ($tabs as [$key, $label, $rute])
                <a href="{{ Route::has($rute) ? route($rute) : '#' }}" @if ($tab === $key) aria-current="page" @endif
                   class="whitespace-nowrap rounded-md px-4 py-2 text-sm font-medium transition {{ $tab === $key ? 'bg-brand text-white shadow-sm' : 'bg-blue-100 text-brand hover:bg-blue-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </nav>

    @if (! empty($pesanApi))
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $pesanApi }}
        </div>
    @endif

    {{-- Ringkasan paket (hanya tab Semester berjalan — style kartu statistik Pengajuan) --}}
    @if ($tab === 'berjalan')
        <section class="flex flex-col gap-4">
            <div class="mahasiswa-course-summary-grid grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="mahasiswa-course-stat flex min-h-[150px] flex-col justify-between rounded-lg bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-lg font-medium text-gray-900">Jumlah Mata Kuliah</span>
                        <span class="flex size-7 items-center justify-center rounded-full text-gray-700" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9.5"/><path d="M9 15l6-6M10 9h5v5"/>
                            </svg>
                        </span>
                    </div>
                    <div class="pt-4">
                        <span class="text-4xl font-bold tracking-tight text-gray-900 tabular-nums">{{ $ringkasan['jumlah_berjalan'] }}</span>
                    </div>
                </div>

                <div class="mahasiswa-course-stat flex min-h-[150px] flex-col justify-between rounded-lg bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-lg font-medium text-gray-900">Total Beban Studi</span>
                        <span class="flex size-7 items-center justify-center rounded-full text-gray-700" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9.5"/><path d="M9 15l6-6M10 9h5v5"/>
                            </svg>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2 pt-4">
                        <span class="text-4xl font-bold tracking-tight text-gray-900 tabular-nums">{{ $ringkasan['sks_diambil'] }}</span>
                        <span class="text-sm text-gray-500">SKS</span>
                    </div>
                </div>

                <div class="mahasiswa-course-stat flex min-h-[150px] flex-col justify-between rounded-lg bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-lg font-medium text-gray-900">Status Paket</span>
                        <span class="flex size-7 items-center justify-center rounded-full text-gray-700" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9.5"/><path d="M9 15l6-6M10 9h5v5"/>
                            </svg>
                        </span>
                    </div>
                    <div class="flex flex-col gap-1 pt-4">
                        <span class="text-xl font-bold text-emerald-700">Sudah ditetapkan</span>
                        <span class="text-xs text-gray-500">{{ $ringkasan['tahun_akademik'] }} • Semester {{ $ringkasan['semester_ke'] }}</span>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Kartu daftar mata kuliah (Style Daftar Pengajuan) --}}
    <section id="daftar-mata-kuliah" class="mahasiswa-course-list {{ $cardCls }} flex scroll-mt-24 flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-0.5">
                <h2 class="text-xl font-medium text-gray-900">{{ $judulKartu }}</h2>
                <p class="text-sm text-gray-500">{{ $ketKartu }}</p>
            </div>
            <span class="mahasiswa-course-count {{ $badgeCls }}">{{ $n }} mata kuliah</span>
        </div>

        @if ($tab !== 'berjalan')
            {{-- Panel filter --}}
            <form method="GET" action="{{ url()->current() }}#daftar-mata-kuliah"
                  class="mahasiswa-course-filters grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_180px_180px_180px_auto]">
                <div class="mahasiswa-course-search flex h-11 items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 transition focus-within:border-brand sm:col-span-2 xl:col-span-1">
                    <input type="search" name="q" value="{{ $filter['q'] }}" data-live-search
                           placeholder="Cari kode atau nama mata kuliah..."
                           class="min-w-0 flex-1 bg-transparent text-sm text-gray-900 outline-none placeholder:text-gray-400">
                    <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0-14 0"/><path d="M21 21l-6-6"/></svg>
                </div>

                @foreach ($selects as [$field, $placeholder, $options])
                    @php
                        $dropdownOptions = collect($options)
                            ->map(fn ($text, $value) => ['value' => (string) $value, 'label' => $text])
                            ->values()
                            ->all();
                    @endphp
                    <div class="mahasiswa-course-select relative"
                         x-data="{ open: false, value: @js((string) $filter[$field]), options: @js($dropdownOptions) }"
                         x-on:click.outside="open = false"
                         x-on:keydown.escape.stop="open = false; $refs.trigger.focus()">
                        <input type="hidden" name="{{ $field }}" x-model="value">
                        <button type="button" x-ref="trigger" x-on:click="open = !open"
                                aria-label="{{ $placeholder }}"
                                aria-controls="filter-{{ $field }}-options"
                                :aria-expanded="open"
                                class="{{ $selCls }} flex items-center justify-between gap-2 text-left">
                            <span class="min-w-0 flex-1 truncate"
                                  x-text="options.find(option => option.value === value)?.label ?? @js($placeholder)"></span>
                            <svg class="size-4 shrink-0 text-gray-400 transition-transform" :class="{ 'rotate-180': open }"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 9l6 6l6-6"/>
                            </svg>
                        </button>
                        <div id="filter-{{ $field }}-options" x-cloak x-show="open" x-transition
                             role="group" aria-label="Pilihan {{ strtolower($placeholder) }}"
                             class="mahasiswa-course-menu absolute left-0 right-0 top-full z-30 mt-1 max-h-40 overflow-y-auto rounded-lg border border-gray-200 bg-white p-1 shadow-lg">
                            <template x-for="option in options" :key="option.value">
                                <button type="button"
                                        class="flex min-h-9 w-full items-center rounded-md px-2.5 py-2 text-left text-sm text-gray-700 transition hover:bg-blue-50 focus:bg-blue-50 focus:outline-none"
                                        :class="{ 'bg-blue-50 font-medium text-brand': value === option.value }"
                                        x-on:click="value = option.value; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        x-text="option.label"></button>
                            </template>
                        </div>
                    </div>
                @endforeach

                <a href="{{ url()->current() }}#daftar-mata-kuliah"
                   class="mahasiswa-course-reset inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-brand transition hover:bg-blue-50">
                    Reset
                </a>
                <button type="submit" class="sr-only">Terapkan</button>
            </form>
        @endif

        {{-- Tabel desktop --}}
        <div class="hidden overflow-x-auto rounded-md border border-gray-200 md:block">
            <table class="w-full min-w-[640px] table-fixed border-collapse text-left text-sm">
                <colgroup>
                    <col class="w-[46%]">
                    <col class="w-[18%]">
                    <col class="w-[18%]">
                    <col class="w-[18%]">
                </colgroup>
                <thead class="bg-gray-100">
                    <tr class="text-gray-700">
                        <th scope="col" class="px-4 py-3 font-medium">Mata Kuliah</th>
                        <th scope="col" class="px-4 py-3 font-medium">Tingkat</th>
                        <th scope="col" class="px-4 py-3 font-medium">Semester</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ $kolomAkhir }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($barisTampil as $r)
                        <tr class="transition hover:bg-gray-50">
                            <td class="truncate px-4 py-3.5 text-gray-900" title="{{ $r['mk'] }}">{{ $r['mk'] }}</td>
                            <td class="px-4 py-3.5 text-gray-700">Tingkat {{ $r['tingkat'] }}</td>
                            <td class="px-4 py-3.5 text-gray-700">{{ $r['periode'] }}</td>
                            <td class="px-4 py-3.5 text-gray-700">{{ $pakaiSks ? ($r['sks'] ?? '—') : ($r['tahun'] ?? '—') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500">{{ $teksKosong }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tampilan mobile --}}
        <div class="flex flex-col gap-3 md:hidden">
            @forelse ($barisTampil as $r)
                <article class="mahasiswa-course-item flex min-w-0 flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4">
                    <div class="min-w-0">
                        <h3 class="break-words text-sm font-medium text-gray-900">{{ $r['mk'] }}</h3>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 border-t border-gray-200 pt-3 text-xs">
                        <div>
                            <dt class="text-gray-500">Tingkat</dt>
                            <dd class="mt-0.5 font-medium text-gray-900">Tingkat {{ $r['tingkat'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Semester</dt>
                            <dd class="mt-0.5 font-medium text-gray-900">{{ $r['periode'] }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-gray-500">{{ $kolomAkhir }}</dt>
                            <dd class="mt-0.5 font-medium text-gray-900">{{ $pakaiSks ? ($r['sks'] ?? '—') : ($r['tahun'] ?? '—') }}</dd>
                        </div>
                    </dl>
                </article>
            @empty
                <p class="rounded-lg border border-gray-200 px-4 py-8 text-center text-sm text-gray-500">{{ $teksKosong }}</p>
            @endforelse
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1 text-xs text-gray-500">
            <span>
                @if ($n)
                    {{ $dari }}–{{ $sampai }} dari {{ $n }} mata kuliah
                    @if ($tab === 'katalog') • Tingkat 1 – Tingkat 4 @endif
                @else
                    0 mata kuliah ditampilkan
                @endif
            </span>
            <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-1.5">
                @php
                    $pgBase = 'inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2.5 text-xs font-medium transition';
                    $pgOn = $pgBase.' border-brand bg-brand text-white';
                    $pgLink = $pgBase.' border-gray-300 bg-white text-brand hover:bg-blue-50';
                    $pgOff = $pgBase.' cursor-not-allowed border-gray-200 bg-gray-50 text-gray-400';
                @endphp
                @if ($halaman > 1)
                    <a href="{{ $urlHal($halaman - 1) }}" rel="prev" class="{{ $pgLink }}">Sebelumnya</a>
                @else
                    <span class="{{ $pgOff }}" aria-disabled="true">Sebelumnya</span>
                @endif

                @php $sebelum = null; @endphp
                @foreach ($nomor as $p)
                    @if ($sebelum !== null && $p - $sebelum > 1)
                        <span class="px-1 text-gray-400">…</span>
                    @endif
                    @if ($p === $halaman)
                        <span class="{{ $pgOn }}" aria-current="page">{{ $p }}</span>
                    @else
                        <a href="{{ $urlHal($p) }}" aria-label="Halaman {{ $p }}" class="{{ $pgLink }}">{{ $p }}</a>
                    @endif
                    @php $sebelum = $p; @endphp
                @endforeach

                @if ($halaman < $totalHal)
                    <a href="{{ $urlHal($halaman + 1) }}" rel="next" class="{{ $pgLink }}">Berikutnya</a>
                @else
                    <span class="{{ $pgOff }}" aria-disabled="true">Berikutnya</span>
                @endif
            </nav>
        </div>
    </section>
</div>
@endsection