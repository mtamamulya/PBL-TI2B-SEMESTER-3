@extends('layouts.mahasiswa-tim')

@section('title', 'Prestasi mahasiswa')

@section('content')
@php
    $prestasi = $prestasi ?? [];
    $total = $total ?? count($prestasi);
    $akademik = $akademik ?? 0;
    $nonakademik = $nonakademik ?? 0;

    // URL aksi memakai route mahasiswa.prestasi.* yang terdaftar di routes/web.php.
    $urlEdit  = Route::has('mahasiswa.prestasi.edit')  ? route('mahasiswa.prestasi.edit', '__ID__')  : null;
    $urlHapus = Route::has('mahasiswa.prestasi.hapus') ? route('mahasiswa.prestasi.hapus', '__ID__') : null;

    // Ikon inline (Heroicons outline) supaya tidak perlu paket tambahan.
    $paths = [
        'plus' => 'M12 4.5v15m7.5-7.5h-15',
        'search' => 'm21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z',
        'down' => 'm19.5 8.25-7.5 7.5-7.5-7.5',
        'link' => 'M13.19 8.53 9.84 11.88a3 3 0 0 0 4.24 4.24l3.54-3.54a5 5 0 0 0-7.07-7.07L8.52 7.54m2.29 7.93 3.35-3.35a3 3 0 0 0-4.24-4.24l-3.54 3.54a5 5 0 0 0 7.07 7.07l2.03-2.03',
        'info' => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z',
        'close' => 'M6 18 18 6M6 6l12 12',
        'external' => 'M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25',
        'eye' => 'M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        'pencil' => 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.862 4.487Zm0 0L19.5 7.125',
        'trash' => 'm14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0',
    ];
    $icon = fn (string $n, string $c = 'size-5') => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="' . $c . '" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . $paths[$n] . '"/></svg>';

    $filter = 'h-11 w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-brand';
    $th = 'px-4 py-3 text-sm font-medium text-gray-700';
    $td = 'px-4 py-3.5 align-middle text-sm text-gray-700';
    $pageBtn = 'inline-flex h-8 items-center justify-center rounded-md border border-gray-300 bg-white px-3 text-xs font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:border-gray-200 disabled:bg-gray-50 disabled:text-gray-400';

    // Tombol aksi di tabel: kotak 32px, warna lembut (biru = lihat, oranye = edit, merah = hapus)
    $aksiBtn = 'flex h-8 shrink-0 items-center justify-center rounded-md transition focus-visible:outline-2 focus-visible:outline-offset-2';

    // Teks panjang dipotong maksimal 2 baris supaya tinggi baris dan lebar kolom tidak bergeser
    $clamp = 'line-clamp-2 break-words';

    // Gaya kartu ringkasan: persis seperti kartu statistik halaman Pengajuan Kegiatan Mahasiswa
    $statCardCls = 'flex min-h-[150px] flex-col justify-between rounded-lg bg-white p-4 shadow-sm';
    $angkaCls    = 'text-4xl font-bold tracking-tight text-gray-900 tabular-nums leading-none';
    $satuanCls   = 'text-sm text-gray-500';
@endphp

{{-- x-data dipasang di pembungkus supaya kartu ringkasan ikut berubah saat prestasi dihapus --}}
<div class="flex flex-col gap-5" x-data="prestasiList()">

    {{-- Pesan sukses setelah menyimpan prestasi --}}
    @if (session('status'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('status') }}</div>
    @endif

    {{-- Judul (Style Pengajuan Kegiatan Mahasiswa) --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">Prestasi Mahasiswa</h1>
            <p class="text-2xl text-gray-400">Kelola catatan pencapaian akademik dan nonakademik Anda.</p>
            <x-mahasiswa.breadcrumb :items="[
                ['Dashboard', 'mahasiswa.dashboard'],
                ['Mahasiswa', 'mahasiswa.index'],
                ['Prestasi Mahasiswa'],
            ]" />
        </div>
    </div>

    <section class="flex flex-col gap-4 rounded-lg bg-white p-4 shadow-sm" aria-labelledby="notifikasi-prestasi">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="notifikasi-prestasi" class="text-xl font-medium text-gray-900">Notifikasi terbaru</h2>
                <p class="text-sm text-gray-500">Pembaruan pengajuan, tag tim, dan informasi lainnya.</p>
            </div>
            <a href="{{ route('mahasiswa.notifikasi') }}"
               class="rounded-lg bg-blue-100 px-4 py-2 text-sm font-medium text-brand transition hover:bg-blue-200">
                Lihat semua notifikasi
            </a>
        </div>

        <div class="divide-y divide-gray-200">
            @forelse ($notifikasiTerbaru as $item)
                <article class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                    <span @class([
                        'mt-1 size-2.5 shrink-0 rounded-full',
                        'bg-blue-600' => $item['unread'],
                        'bg-gray-300' => ! $item['unread'],
                    ]) aria-hidden="true"></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-medium text-gray-900">{{ $item['title'] }}</h3>
                            <span class="rounded-md bg-gray-100 px-2 py-0.5 text-xs text-gray-600">
                                {{ ['tim' => 'Tim', 'pengajuan' => 'Pengajuan', 'kegiatan' => 'Kegiatan', 'sistem' => 'Sistem'][$item['type']] ?? ucfirst($item['type']) }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-gray-600">{{ $item['body'] }}</p>
                        <time class="mt-1 block text-xs text-gray-400" datetime="{{ $item['waktu_iso'] }}">{{ $item['time'] }}</time>
                    </div>
                    @if ($item['unread'])
                        <span class="shrink-0 text-xs font-medium text-blue-700">Belum dibaca</span>
                    @endif
                </article>
            @empty
                <p class="py-2 text-sm text-gray-500">Belum ada notifikasi.</p>
            @endforelse
        </div>
    </section>

    {{-- Kartu ringkasan: style kartu putih bersih Pengajuan; angka mengikuti daftar yang tampil --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
        <div class="{{ $statCardCls }}">
            <div class="flex items-center justify-between gap-2">
                <span class="text-lg font-medium text-gray-900">Total prestasi</span>
                <button type="button" x-on:click="reset(); $nextTick(() => $refs.daftar.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                        aria-label="Lihat semua prestasi" class="flex size-7 items-center justify-center rounded-full text-gray-700 transition hover:bg-blue-50 hover:text-brand">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9.5"/><path d="M9 15l6-6M10 9h5v5"/>
                    </svg>
                </button>
            </div>
            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1 pt-4">
                <span class="{{ $angkaCls }}" x-text="semua.length">{{ $total }}</span>
                <span class="{{ $satuanCls }}">prestasi</span>
            </div>
        </div>

        <div class="{{ $statCardCls }}">
            <div class="flex items-center justify-between gap-2">
                <span class="text-lg font-medium text-gray-900">Akademik</span>
                <button type="button" x-on:click="reset(); jenis = 'Akademik'; $nextTick(() => $refs.daftar.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                        aria-label="Lihat prestasi akademik" class="flex size-7 items-center justify-center rounded-full text-gray-700 transition hover:bg-blue-50 hover:text-brand">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9.5"/><path d="M9 15l6-6M10 9h5v5"/>
                    </svg>
                </button>
            </div>
            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1 pt-4">
                <span class="{{ $angkaCls }}" x-text="hitung('Akademik')">{{ $akademik }}</span>
                <span class="{{ $satuanCls }}">prestasi</span>
            </div>
        </div>

        <div class="{{ $statCardCls }}">
            <div class="flex items-center justify-between gap-2">
                <span class="text-lg font-medium text-gray-900">Nonakademik</span>
                <button type="button" x-on:click="reset(); jenis = 'Nonakademik'; $nextTick(() => $refs.daftar.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                        aria-label="Lihat prestasi nonakademik" class="flex size-7 items-center justify-center rounded-full text-gray-700 transition hover:bg-blue-50 hover:text-brand">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9.5"/><path d="M9 15l6-6M10 9h5v5"/>
                    </svg>
                </button>
            </div>
            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1 pt-4">
                <span class="{{ $angkaCls }}" x-text="hitung('Nonakademik')">{{ $nonakademik }}</span>
                <span class="{{ $satuanCls }}">prestasi</span>
            </div>
        </div>
    </div>

    {{-- Daftar prestasi: kartu putih bergaya Pengajuan --}}
    <section x-ref="daftar" class="scroll-mt-6 flex flex-col gap-4 rounded-lg bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-0.5">
                <h2 class="text-xl font-medium text-gray-900">Daftar Prestasi</h2>
                <p class="text-sm text-gray-500">Semua prestasi beserta capaian, penyelenggara, dan bukti pendukung.</p>
            </div>
            <a href="{{ route('mahasiswa.prestasi.tambah') }}" class="inline-flex items-center gap-2 rounded-md bg-blue-100 px-4 py-2 text-sm font-medium text-brand transition hover:bg-blue-200">
                {!! $icon('plus', 'size-4') !!}
                Tambah prestasi
            </a>
        </div>

        <form x-on:submit.prevent class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[240px] flex-1">
                <label for="q" class="sr-only">Cari prestasi</label>
                <input id="q" x-model.debounce.200ms="q" placeholder="Cari judul prestasi..."
                       class="{{ $filter }} pl-3.5 pr-10">
                <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400">{!! $icon('search', 'size-4') !!}</span>
            </div>

            @foreach ([
                ['tingkat', 'Tingkat', 'Semua tingkat', ['Kabupaten/Kota', 'Provinsi', 'Nasional', 'Internasional']],
                ['jenis', 'Jenis', 'Semua jenis', ['Akademik', 'Nonakademik']],
                ['tahun', 'Tahun', 'Semua tahun', range(now()->year, now()->year - 9)],
            ] as [$id, $judul, $placeholder, $pilihan])
                <div class="relative w-full sm:w-[180px]">
                    <label for="{{ $id }}" class="sr-only">{{ $judul }}</label>
                    <select id="{{ $id }}" x-model="{{ $id }}" class="{{ $filter }} appearance-none pl-3.5 pr-9">
                        <option value="">{{ $placeholder }}</option>
                        @foreach ($pilihan as $opsi)
                            <option value="{{ $opsi }}">{{ $opsi }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">{!! $icon('down', 'size-4') !!}</span>
                </div>
            @endforeach

            <button type="button" x-on:click="reset()"
                    class="h-11 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-brand transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
                Reset
            </button>
        </form>

        {{-- Tabel: kolom Capaian rata kiri, kolom Aksi rata tengah --}}
        <div class="hidden overflow-x-auto rounded-md border border-gray-200 md:block">
            <table class="w-full min-w-[920px] table-fixed border-collapse">
                <colgroup>
                    <col class="w-[22%]"> {{-- Prestasi / lomba --}}
                    <col class="w-[19%]"> {{-- Capaian --}}
                    <col class="w-[11%]"> {{-- Tingkat --}}
                    <col class="w-[11%]"> {{-- Jenis --}}
                    <col class="w-[16%]"> {{-- Penyelenggara --}}
                    <col class="w-[7%]">  {{-- Tahun --}}
                    <col class="w-[14%]"> {{-- Aksi --}}
                </colgroup>
                <thead class="bg-gray-100">
                    <tr class="border-b border-gray-200">
                        @foreach (['Prestasi / lomba', 'Capaian', 'Tingkat', 'Jenis', 'Penyelenggara', 'Tahun'] as $h)
                            <th scope="col" class="{{ $th }} whitespace-nowrap text-left">{{ $h }}</th>
                        @endforeach
                        <th scope="col" class="{{ $th }} whitespace-nowrap text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <template x-for="p in tampil" :key="p.id">
                        <tr class="transition hover:bg-gray-50">
                            {{-- Prestasi / lomba --}}
                            <td class="{{ $td }}">
                                <div class="{{ $clamp }} text-sm font-medium leading-5 text-gray-900" x-text="p.nama" x-bind:title="p.nama"></div>
                                <div class="mt-1 flex items-center gap-1.5 text-xs text-gray-500">
                                    <span class="truncate" x-text="p.kategori + ' • ' + p.bentuk"></span>
                                    <span x-show="p.ditag" class="shrink-0 rounded-md bg-blue-100 px-1.5 py-0.5 text-[11px] font-medium text-brand">Ditag</span>
                                </div>
                            </td>

                            {{-- Capaian --}}
                            <td class="{{ $td }}">
                                <span class="inline-flex max-w-full items-center truncate whitespace-nowrap rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-800"
                                      x-text="p.capaian"
                                      x-bind:title="p.capaian"></span>
                            </td>

                            {{-- Tingkat --}}
                            <td class="{{ $td }}">
                                <span class="inline-flex max-w-full items-center truncate rounded-md border border-gray-200 bg-white px-2.5 py-0.5 text-xs font-medium text-gray-700" x-text="p.tingkat"></span>
                            </td>

                            {{-- Jenis --}}
                            <td class="{{ $td }}">
                                <span class="inline-flex max-w-full items-center truncate rounded-full px-2.5 py-0.5 text-xs font-medium"
                                      x-bind:class="p.jenis === 'Akademik'
                                          ? 'bg-blue-100 text-brand'
                                          : 'bg-amber-100 text-amber-800'"
                                      x-text="p.jenis"></span>
                            </td>

                            {{-- Penyelenggara --}}
                            <td class="{{ $td }}"><div class="{{ $clamp }}" x-text="p.penyelenggara" x-bind:title="p.penyelenggara"></div></td>

                            {{-- Tahun --}}
                            <td class="{{ $td }} whitespace-nowrap font-medium text-gray-900" x-text="p.tahun"></td>

                            {{-- Aksi: semua bisa melihat; edit dan hapus hanya untuk pembuat (bukan anggota yang ditag) --}}
                            <td class="px-4 py-3.5 align-middle">
                                <div class="mx-auto flex w-[112px] items-center justify-center gap-2">
                                    <button type="button" title="Lihat detail dan bukti" aria-label="Lihat detail dan bukti"
                                            x-on:click="lihatBukti(p)"
                                            class="{{ $aksiBtn }} bg-blue-100 text-brand hover:bg-blue-200 focus-visible:outline-brand"
                                            x-bind:class="p.bisaUbah ? 'w-8' : 'w-full gap-1.5 text-xs font-medium'">
                                        {!! $icon('eye', 'size-[18px]') !!}
                                        <span x-show="!p.bisaUbah">Lihat</span>
                                    </button>

                                    <template x-if="p.bisaUbah">
                                        <a x-bind:href="urlEdit(p)" title="Edit prestasi" aria-label="Edit prestasi"
                                           class="{{ $aksiBtn }} w-8 bg-amber-100 text-amber-700 hover:bg-amber-200 focus-visible:outline-amber-500">
                                            {!! $icon('pencil', 'size-[18px]') !!}
                                        </a>
                                    </template>

                                    <template x-if="p.bisaUbah">
                                        <button type="button" title="Hapus prestasi" aria-label="Hapus prestasi"
                                                x-on:click="mintaHapus(p)"
                                                class="{{ $aksiBtn }} w-8 bg-red-100 text-red-600 hover:bg-red-200 focus-visible:outline-red-500">
                                            {!! $icon('trash', 'size-[18px]') !!}
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <tr x-show="terfilter.length === 0" x-cloak>
                        <td colspan="7" class="px-4 py-12 text-center text-sm text-gray-500">
                            <span x-show="semua.length === 0">Belum ada prestasi yang tercatat.</span>
                            <span x-show="semua.length > 0">Tidak ada prestasi yang cocok dengan filter.</span>
                            <button type="button" x-show="semua.length > 0" x-on:click="reset()" class="font-medium text-brand hover:underline">Reset filter</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Tampilan mobile --}}
        <div class="flex flex-col gap-3 md:hidden">
            <div x-show="terfilter.length === 0" x-cloak class="rounded-lg border border-gray-200 px-4 py-8 text-center text-sm text-gray-500">
                <span x-show="semua.length === 0">Belum ada prestasi yang tercatat.</span>
                <span x-show="semua.length > 0">Tidak ada prestasi yang cocok dengan filter.</span>
                <button type="button" x-show="semua.length > 0" x-on:click="reset()" class="ml-1 font-medium text-brand hover:underline">Reset filter</button>
            </div>
            <template x-for="p in tampil" :key="p.id">
                <article class="flex min-w-0 flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4">
                    <div class="min-w-0">
                        <div class="break-words text-sm font-medium leading-5 text-gray-900" x-text="p.nama"></div>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-gray-500">
                            <span x-text="p.kategori + ' • ' + p.bentuk"></span>
                            <span x-show="p.ditag" class="rounded-md bg-blue-100 px-1.5 py-0.5 text-[11px] font-medium text-brand">Ditag</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-800" x-text="p.capaian"></span>
                        <span class="rounded-md border border-gray-200 px-2 py-1 text-xs font-medium text-gray-700" x-text="p.tingkat"></span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium"
                              x-bind:class="p.jenis === 'Akademik' ? 'bg-blue-100 text-brand' : 'bg-amber-100 text-amber-800'"
                              x-text="p.jenis"></span>
                    </div>
                    <div class="flex min-w-0 items-start justify-between gap-3 border-t border-gray-200 pt-3 text-xs">
                        <div class="min-w-0">
                            <div class="break-words font-medium text-gray-700" x-text="p.penyelenggara"></div>
                            <div class="mt-1 text-gray-500" x-text="p.tahun"></div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" title="Lihat detail dan bukti" aria-label="Lihat detail dan bukti"
                                    x-on:click="lihatBukti(p)"
                                    class="{{ $aksiBtn }} size-10 bg-blue-100 text-brand hover:bg-blue-200 focus-visible:outline-brand">
                                {!! $icon('eye', 'size-[18px]') !!}
                            </button>
                            <template x-if="p.bisaUbah">
                                <a x-bind:href="urlEdit(p)" title="Edit prestasi" aria-label="Edit prestasi"
                                   class="{{ $aksiBtn }} size-10 bg-amber-100 text-amber-700 hover:bg-amber-200 focus-visible:outline-amber-500">
                                    {!! $icon('pencil', 'size-[18px]') !!}
                                </a>
                            </template>
                            <template x-if="p.bisaUbah">
                                <button type="button" title="Hapus prestasi" aria-label="Hapus prestasi"
                                        x-on:click="mintaHapus(p)"
                                        class="{{ $aksiBtn }} size-10 bg-red-100 text-red-600 hover:bg-red-200 focus-visible:outline-red-500">
                                    {!! $icon('trash', 'size-[18px]') !!}
                                </button>
                            </template>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        {{-- Pagination: model tombol angka halaman seperti halaman Mata Kuliah --}}
        <div class="flex flex-col gap-3 text-xs text-gray-500 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
            <span x-text="terfilter.length
                ? `${dari}–${sampai} dari ${terfilter.length} prestasi ditampilkan`
                : '0 prestasi ditampilkan'"></span>

            <nav aria-label="Navigasi halaman prestasi" class="flex flex-wrap items-center gap-1.5">
                <button type="button" class="{{ $pageBtn }}" x-on:click="halaman--" x-bind:disabled="halaman <= 1">Sebelumnya</button>

                <template x-for="item in daftarHalaman" :key="item.kunci">
                    <div>
                        <span x-show="item.titik" class="inline-flex h-8 min-w-8 items-center justify-center px-1 text-xs text-gray-400">...</span>
                        <button type="button"
                                x-show="!item.titik"
                                x-on:click="halaman = item.nomor"
                                x-bind:aria-current="halaman === item.nomor ? 'page' : null"
                                x-bind:class="halaman === item.nomor
                                    ? 'inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-brand px-2.5 text-xs font-semibold text-white shadow-xs transition'
                                    : 'inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50'"
                                x-text="item.nomor"></button>
                    </div>
                </template>

                <button type="button" class="{{ $pageBtn }}" x-on:click="halaman++" x-bind:disabled="halaman >= totalHalaman">Berikutnya</button>
            </nav>
        </div>
    </section>

    {{-- Form tersembunyi untuk menghapus prestasi milik akun ini --}}
    <form x-ref="formHapus" method="POST" action="#" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    {{-- ================= MODAL: KONFIRMASI HAPUS ================= --}}
    <template x-if="hapusPrestasi">
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
             role="alertdialog" aria-modal="true" aria-labelledby="judul-hapus"
             x-on:keydown.escape.window="batalHapus()">
            <div class="absolute inset-0 bg-black/50" x-on:click="batalHapus()"></div>

            <div class="relative z-10 w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                <div class="flex size-11 items-center justify-center rounded-full bg-red-100 text-red-600">
                    {!! $icon('trash', 'size-6') !!}
                </div>
                <h2 id="judul-hapus" class="mt-4 text-lg font-bold text-gray-900">Hapus prestasi?</h2>
                <p class="mt-2 text-sm leading-5 text-gray-500">
                    Prestasi <span class="font-semibold text-gray-900" x-text="hapusPrestasi.nama"></span>
                    beserta bukti pendukungnya akan dihapus dari daftar.
                </p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" x-on:click="batalHapus()"
                            class="h-10 rounded-lg border border-gray-300 bg-white px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Batal</button>
                    <button type="button" x-on:click="konfirmasiHapus()"
                            class="h-10 rounded-lg bg-red-600 px-5 text-sm font-medium text-white transition hover:bg-red-700">Ya, hapus</button>
                </div>
            </div>
        </div>
    </template>

    {{-- ================= MODAL: DETAIL PRESTASI ================= --}}
    <template x-if="buktiPrestasi">
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
             role="dialog" aria-modal="true" aria-labelledby="judul-detail"
             x-on:keydown.escape.window="tutupBukti()">

            {{-- Latar gelap: klik untuk menutup --}}
            <div class="absolute inset-0 bg-black/50" x-on:click="tutupBukti()"></div>

            <div class="relative z-10 flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-lg bg-white shadow-xl">

                {{-- Kepala --}}
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500">Detail prestasi</p>
                        <h2 id="judul-detail" class="text-lg font-bold leading-6 text-gray-900" x-text="buktiPrestasi.nama"></h2>
                    </div>
                    <button type="button" aria-label="Tutup" x-on:click="tutupBukti()"
                            class="shrink-0 rounded-lg p-1.5 text-gray-500 transition hover:bg-gray-100 hover:text-gray-900">
                        {!! $icon('close', 'size-5') !!}
                    </button>
                </div>

                {{-- Isi --}}
                <div class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto p-5">
                    {{-- Catatan untuk anggota yang ditag --}}
                    <div x-show="buktiPrestasi.ditag" class="flex gap-2.5 rounded-lg bg-blue-100 p-3.5 text-brand">
                        <span class="mt-0.5 shrink-0">{!! $icon('info', 'size-5') !!}</span>
                        <p class="text-sm leading-5">Anda ditandai sebagai anggota tim oleh <span class="font-semibold" x-text="buktiPrestasi.pembuat"></span>. Prestasi ini hanya dapat dilihat, tidak dapat diubah atau dihapus.</p>
                    </div>

                    {{-- Semua informasi tampil penuh terlebih dahulu --}}
                    <div class="rounded-lg border border-gray-200 p-4">
                        <h3 class="text-sm font-semibold text-gray-900">Informasi prestasi</h3>
                        <dl class="mt-3 flex flex-col gap-2.5 text-sm">
                            <template x-for="d in detail" :key="d[0]">
                                <div class="flex justify-between gap-4">
                                    <dt class="shrink-0 text-gray-500" x-text="d[0]"></dt>
                                    <dd class="text-right font-medium text-gray-900" x-text="d[1]"></dd>
                                </div>
                            </template>
                        </dl>
                    </div>

                    {{-- Link bukti ditempatkan di bawah seluruh informasi prestasi --}}
                    <div class="rounded-lg border border-gray-200 p-4">
                        <h3 class="text-sm font-semibold text-gray-900">Tautan bukti prestasi</h3>
                        <p x-show="buktiPrestasi.bukti.length === 0" class="mt-3 text-sm text-gray-500">
                            Belum ada tautan bukti yang ditambahkan.
                        </p>
                        <div class="mt-3 flex flex-col gap-2">
                            <template x-for="(b, i) in buktiPrestasi.bukti" :key="i">
                                <div class="flex min-w-0 items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-brand">
                                        {!! $icon('link', 'size-5') !!}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-gray-900" x-text="b.jenis || 'Dokumen bukti'"></p>
                                        <template x-if="b.url">
                                            <a x-bind:href="b.url" target="_blank" rel="noopener noreferrer"
                                               class="block truncate text-xs text-gray-500 hover:text-brand"
                                               x-bind:title="b.url" x-text="b.url"></a>
                                        </template>
                                        <p x-show="!b.url" class="text-xs text-gray-500">Tautan bukti belum tersedia.</p>
                                    </div>
                                    <a x-show="b.url" x-bind:href="b.url" target="_blank" rel="noopener noreferrer"
                                       class="flex h-9 shrink-0 items-center gap-1.5 rounded-md bg-blue-100 px-3 text-xs font-medium text-brand transition hover:bg-blue-200">
                                        {!! $icon('external', 'size-4') !!} Buka
                                    </a>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Kaki --}}
                <div class="flex justify-end border-t border-gray-200 px-5 py-3">
                    <button type="button" x-on:click="tutupBukti()"
                            class="h-10 rounded-lg border border-gray-300 bg-white px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Tutup</button>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
    // Dideklarasikan global supaya bisa dipakai x-data (Alpine dimuat setelah script ini).
    const DATA_PRESTASI = @js($prestasi);
    const URL_EDIT = @js($urlEdit);
    const URL_HAPUS = @js($urlHapus);

    function prestasiList() {
        return {
            semua: [],
            q: '',
            tingkat: '',
            jenis: '',
            tahun: '',
            halaman: 1,
            perHalaman: 8,

            // Modal dan notifikasi
            buktiPrestasi: null,
            hapusPrestasi: null,

            init() {
                this.semua = DATA_PRESTASI;

                // Setiap filter berubah, kembali ke halaman 1.
                ['q', 'tingkat', 'jenis', 'tahun'].forEach(k => this.$watch(k, () => this.halaman = 1));
            },

            hitung(jenis) {
                return this.semua.filter(p => p.jenis === jenis).length;
            },

            get terfilter() {
                const kata = this.q.trim().toLowerCase();

                return this.semua.filter(p =>
                    (!kata || `${p.nama} ${p.penyelenggara} ${p.kategori}`.toLowerCase().includes(kata)) &&
                    (!this.tingkat || p.tingkat === this.tingkat) &&
                    (!this.jenis || p.jenis === this.jenis) &&
                    (!this.tahun || String(p.tahun) === this.tahun)
                );
            },

            get totalHalaman() {
                return Math.max(1, Math.ceil(this.terfilter.length / this.perHalaman));
            },

            get daftarHalaman() {
                const total = this.totalHalaman;
                const aktif = this.halaman;
                const hasil = [];

                for (let i = 1; i <= total; i++) {
                    const tampil = i === 1 || i === total || Math.abs(i - aktif) <= 1;
                    if (tampil) {
                        hasil.push({ kunci: `h-${i}`, nomor: i, titik: false });
                    } else if (hasil.length && !hasil[hasil.length - 1].titik) {
                        hasil.push({ kunci: `t-${i}`, titik: true });
                    }
                }

                return hasil;
            },

            get tampil() {
                const awal = (this.halaman - 1) * this.perHalaman;
                return this.terfilter.slice(awal, awal + this.perHalaman);
            },

            get dari() {
                return (this.halaman - 1) * this.perHalaman + 1;
            },

            get sampai() {
                return Math.min(this.halaman * this.perHalaman, this.terfilter.length);
            },

            reset() {
                this.q = '';
                this.tingkat = '';
                this.jenis = '';
                this.tahun = '';
                this.halaman = 1;
            },

            // Kunci scroll halaman saat modal terbuka
            kunci(aktif) {
                document.body.classList.toggle('overflow-hidden', aktif);
            },

            // ----- Aksi: edit -----
            urlEdit(p) {
                return URL_EDIT ? URL_EDIT.replace('__ID__', p.id) : '#';
            },

            // ----- Aksi: hapus (hanya pembuat; anggota yang ditag tidak punya tombol ini) -----
            mintaHapus(p) {
                if (!p.bisaUbah) return;
                this.hapusPrestasi = p;
                this.kunci(true);
            },

            batalHapus() {
                this.hapusPrestasi = null;
                this.kunci(false);
            },

            konfirmasiHapus() {
                const p = this.hapusPrestasi;
                if (!p || !p.bisaUbah) return;

                const form = this.$refs.formHapus;
                form.action = URL_HAPUS.replace('__ID__', p.id);
                form.submit();
            },

            // ----- Aksi: lihat detail dan bukti -----
            get detail() {
                const p = this.buktiPrestasi;
                if (!p) return [];
                return [
                    ['Capaian', p.capaian],
                    ['Tingkat', p.tingkat],
                    ['Jenis', p.jenis],
                    ['Bentuk', p.bentuk],
                    ['Kategori', p.kategori],
                    ['Penyelenggara', p.penyelenggara],
                    ['Tanggal', p.tanggal],
                    ['Kegiatan terkait', p.kegiatan],
                    ['Dibuat oleh', p.pembuat],
                ];
            },

            lihatBukti(p) {
                this.buktiPrestasi = p;
                this.kunci(true);
            },

            tutupBukti() {
                this.buktiPrestasi = null;
                this.kunci(false);
            },
        };
    }
</script>
@endsection