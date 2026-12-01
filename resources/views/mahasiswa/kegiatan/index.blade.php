@extends('layouts.mahasiswa-tim')

@section('title', 'Kegiatan - Teknologi Rekayasa Komputer')

@section('content')
@php
    $summaryCards = [
        [
            'label' => 'Lomba',
            'value' => $categoryCounts['LOMBA'] ?? 0,
            'unit' => 'Kegiatan',
            'category' => 'LOMBA',
        ],
        [
            'label' => 'Volunteer',
            'value' => $categoryCounts['VOLUNTEER'] ?? 0,
            'unit' => 'Kegiatan',
            'category' => 'VOLUNTEER',
        ],
        [
            'label' => 'KKL',
            'value' => $categoryCounts['KKL'] ?? 0,
            'unit' => 'Kegiatan',
            'category' => 'KKL',
        ],
        [
            'label' => 'Magang',
            'value' => $categoryCounts['MAGANG'] ?? 0,
            'unit' => 'Kegiatan',
            'category' => 'MAGANG',
        ],
        [
            'label' => 'Pengabdian',
            'value' => $categoryCounts['PENGABDIAN'] ?? 0,
            'unit' => 'Kegiatan',
            'category' => 'PENGABDIAN',
        ],
        [
            'label' => 'Penelitian',
            'value' => $categoryCounts['PENELITIAN'] ?? 0,
            'unit' => 'Kegiatan',
            'category' => 'PENELITIAN',
        ],
    ];

    $categories = collect($allActivities)->pluck('type')->filter()->unique()->sort()->values();
    $chartMax = max(20, (int) $chartMax);
    $chartTicks = collect([4, 3, 2, 1, 0])->map(fn ($step) => (int) round($chartMax * $step / 4));
@endphp

<div x-data="kegiatanApp(@js($allActivities), @js(array_merge([''], $categories->all())))" class="flex flex-col gap-6">

    {{-- Judul halaman (Style Dashboard Dosen) --}}
    <div class="flex flex-col gap-1.5">
        <h1 class="text-3xl font-bold tracking-tight text-gray-900">Kegiatan</h1>
        <p class="text-2xl text-gray-400">Ringkasan kegiatan yang diikuti selama masa perkuliahan</p>
        <x-mahasiswa.breadcrumb :items="[
            ['Dashboard', 'mahasiswa.dashboard'],
            ['Pengajuan', 'pengajuan.index'],
            ['Kegiatan Mahasiswa'],
        ]" />
    </div>

    {{-- Grid Ringkasan Kegiatan (Style Kartu Dashboard Dosen) --}}
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($summaryCards as $c)
            <div class="flex min-h-41 min-w-0 flex-col justify-between rounded-lg bg-white p-3 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xl font-medium text-gray-900">{{ $c['label'] }}</span>
                    <button type="button"
                            @click="selectedCategory = '{{ $c['category'] }}'; page = 1"
                            aria-label="Filter kategori {{ $c['label'] }}"
                            class="flex rounded-full text-gray-900 transition hover:text-brand">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9.5"/><path d="M9 15l6-6M10 9h5v5"/>
                        </svg>
                    </button>
                </div>
                <div class="flex flex-col gap-1.5">
                    <div class="text-5xl leading-none font-bold text-gray-900">{{ $c['value'] }}</div>
                    <p class="text-xs text-gray-500">{{ $c['unit'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Grafik Kegiatan per Semester (Style Grafik Dashboard Dosen) --}}
    <section class="semester-chart flex flex-col gap-5 rounded-lg bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div class="flex flex-col gap-1">
                <h2 class="text-xl font-medium text-gray-900">Kegiatan per semester</h2>
                <p class="text-sm text-gray-500">Ringkasan kegiatan yang diikuti selama masa perkuliahan.</p>
            </div>
            <div class="flex items-center gap-3 text-xs text-gray-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="size-2.5 rounded-xs bg-blue-500"></span>
                    Jumlah kegiatan
                </span>
                <span>0 — {{ $chartMax }} kegiatan</span>
            </div>
        </div>

        <div class="flex gap-2">
            {{-- Angka sumbu Y --}}
            <div class="relative h-70 w-7 shrink-0" aria-hidden="true">
                @foreach ($chartTicks as $tick)
                    <span class="absolute right-0 translate-y-1/2 text-xs text-gray-600"
                          style="bottom: {{ $chartMax > 0 ? ($tick / $chartMax * 100) : 0 }}%">{{ $tick }}</span>
                @endforeach
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-2.5">
                <div class="relative h-70">
                    {{-- Garis bantu --}}
                    @foreach ($chartTicks as $tick)
                        <div class="absolute inset-x-0 h-px bg-gray-200" style="bottom: {{ $chartMax > 0 ? ($tick / $chartMax * 100) : 0 }}%"></div>
                    @endforeach

                    {{-- Batang --}}
                    <div class="absolute inset-y-0 left-1/2 grid w-full -translate-x-1/2 items-end sm:w-[72%]"
                         style="grid-template-columns: repeat({{ max(1, count($semesters)) }}, minmax(0, 1fr));">
                        @foreach($semesters as $s)
                            <div class="group flex h-full min-w-0 flex-col items-center justify-end">
                                <div class="relative w-3/5 max-w-12" style="height: {{ $chartMax > 0 ? min(100, ($s['value'] / $chartMax * 100)) : 0 }}%">
                                    <span class="pointer-events-none absolute bottom-full left-1/2 mb-1.5 -translate-x-1/2 rounded bg-white px-2 py-0.5 text-xs whitespace-nowrap text-gray-900 opacity-0 shadow-md transition group-hover:opacity-100">
                                        {{ $s['value'] }} Kegiatan di {{ $s['label'] }}
                                    </span>
                                    <div class="size-full rounded-t bg-blue-500 transition group-hover:bg-brand"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Label semester --}}
                <div class="mx-auto grid w-full sm:w-[72%]"
                     style="grid-template-columns: repeat({{ max(1, count($semesters)) }}, minmax(0, 1fr));">
                    @foreach($semesters as $s)
                        <div class="min-w-0 text-center text-xs text-gray-600">
                            {{ $s['label'] }}
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Section Tabel Kegiatan (Style Tabel Dashboard Dosen) --}}
    <section class="flex flex-col gap-5 rounded-lg bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-medium text-gray-900">Daftar kegiatan</h2>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('kegiatan.create') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-blue-100 px-4 py-2 text-[15px] font-medium text-brand transition hover:bg-blue-200">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah kegiatan
                </a>

                <button type="button" @click="showAll = !showAll; page = 1"
                        class="px-3 py-2 text-[15px] text-brand hover:underline">
                    <span x-text="showAll ? 'Batasi tampilan' : 'Lihat semua'"></span>
                </button>
            </div>
        </div>

        {{-- Form Filter & Pencarian --}}
        <div class="flex flex-wrap items-end gap-4 xl:flex-nowrap">
            {{-- Search --}}
            <label class="flex w-full min-w-0 flex-col gap-2 text-sm font-medium text-gray-700 md:min-w-[260px] md:flex-1">
                Cari Kegiatan
                <div class="flex min-h-[42px] items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 focus-within:border-brand">
                    <input x-model="searchQuery" placeholder="Cari jenis atau nama kegiatan" class="min-w-0 flex-1 bg-transparent text-sm font-normal text-gray-900 outline-none placeholder:text-gray-400" />
                    <svg class="size-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
            </label>

            {{-- Kategori --}}
            <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false"
                 class="relative flex w-full flex-col gap-2 text-sm font-medium text-gray-700 sm:w-[210px] sm:shrink-0">
                Kategori
                <button type="button" @click="open = !open"
                        :class="open ? 'border-brand' : 'border-gray-300'"
                        class="flex min-h-[42px] w-full items-center gap-2 rounded-lg border bg-white px-3 text-left transition">
                    <span class="min-w-0 flex-1 truncate text-sm font-normal" :class="selectedCategory === '' ? 'text-gray-400' : 'text-gray-900'" x-text="selectedCategory === '' ? 'Semua Kategori' : selectedCategory"></span>
                    <svg class="size-4 shrink-0 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 9l-7 7-7-7"></path></svg>
                </button>

                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     class="absolute left-0 top-full z-30 mt-2 flex max-h-[240px] w-full min-w-[200px] flex-col gap-0.5 overflow-y-auto rounded-lg border border-gray-300 bg-white p-1.5 shadow-sm scrollbar-hide">
                    <template x-for="cat in categoryOptions" :key="cat">
                        <button type="button" @click="selectedCategory = cat; open = false"
                                :class="selectedCategory === cat ? 'bg-blue-100 font-medium text-brand' : 'text-gray-900 hover:bg-gray-100'"
                                class="h-9 shrink-0 rounded-lg px-3 text-left text-sm font-normal transition"
                                x-text="cat === '' ? 'Semua Kategori' : cat"></button>
                    </template>
                </div>
            </div>

            {{-- Rentang Tanggal --}}
            <div x-data="{ dateOpen: false }" @click.outside="dateOpen = false" @keydown.escape="dateOpen = false"
                 class="relative flex w-full flex-col gap-2 text-sm font-medium text-gray-700 sm:w-[260px] sm:shrink-0">
                Rentang tanggal
                <button type="button"
                        @click="dateOpen = !dateOpen; if(dateOpen) { tempStartDate = appliedStartDate; tempEndDate = appliedEndDate; }"
                        :class="dateOpen ? 'border-brand' : 'border-gray-300'"
                        class="flex min-h-[42px] w-full items-center gap-2 rounded-lg border bg-white px-3 text-left transition">
                    <span class="min-w-0 flex-1 truncate text-sm font-normal" :class="getDateDisplay() === 'Semua Tanggal' ? 'text-gray-400' : 'text-gray-900'" x-text="getDateDisplay()"></span>
                    <svg class="size-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </button>

                <div x-show="dateOpen" x-cloak
                     class="absolute right-0 lg:left-0 top-full z-30 mt-2 flex w-full min-w-[260px] flex-col gap-3 rounded-lg border border-gray-300 bg-white p-4 shadow-sm sm:w-[320px]">
                    <label class="flex flex-col gap-1.5 text-sm font-medium text-gray-700">Dari Tanggal
                        <input type="date" x-model="tempStartDate" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm font-normal text-gray-900 outline-none focus:border-brand" />
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm font-medium text-gray-700">Sampai Tanggal
                        <input type="date" x-model="tempEndDate" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm font-normal text-gray-900 outline-none focus:border-brand" />
                    </label>

                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="tempStartDate = ''; tempEndDate = ''; appliedStartDate = ''; appliedEndDate = ''; dateOpen = false;" class="h-9 rounded-lg border border-gray-300 px-3 text-sm font-medium text-gray-700 hover:bg-gray-50">Kosongkan</button>
                        <button type="button" @click="appliedStartDate = tempStartDate; appliedEndDate = tempEndDate; dateOpen = false;" class="h-9 rounded-lg bg-brand px-4 text-sm font-medium text-white hover:bg-blue-700">Terapkan</button>
                    </div>
                </div>
            </div>

            <button type="button" @click="resetFilters()" class="flex h-[42px] w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-brand hover:bg-gray-50 sm:w-auto sm:shrink-0">
                Reset
            </button>
        </div>

        {{-- Tabel Desktop (Style Dashboard Dosen) --}}
        <div class="hidden overflow-x-auto rounded-md border border-gray-300 md:block">
            <table class="w-full min-w-[760px] border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-100 text-left">
                        <th scope="col" class="border-b border-gray-300 px-3 py-2.5 font-medium text-gray-900">Nama Kegiatan / Jenis Kegiatan</th>
                        <th scope="col" class="w-32 border-b border-gray-300 px-3 py-2.5 font-medium text-gray-900">Tanggal</th>
                        <th scope="col" class="w-60 border-b border-gray-300 px-3 py-2.5 font-medium text-gray-900">Status Kegiatan</th>
                        <th scope="col" class="w-44 border-b border-gray-300 px-3 py-2.5 text-right font-medium text-gray-900">Dokumentasi / Sertifikat</th>
                    </tr>
                </thead>
                <tbody>
                    <tr x-show="paginatedData.length === 0" x-cloak>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                            Tidak ada kegiatan yang sesuai dengan filter Anda.
                        </td>
                    </tr>

                    <template x-for="(a, index) in paginatedData" :key="index">
                        <tr class="border-b border-gray-300 last:border-b-0">
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-brand" x-text="showAll ? index + 1 : ((page - 1) * itemsPerPage) + index + 1"></div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-medium text-gray-900" x-text="a.name"></span>
                                        <span class="text-xs text-gray-500" x-text="a.type"></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-gray-700" x-text="a.date"></td>
                            <td class="px-3 py-2.5">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700" x-text="a.status === 'done' ? 'Selesai' : a.status"></span>
                                    <span x-show="a.note" class="text-xs text-gray-500" x-text="a.note"></span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="flex justify-end">
                                    <button type="button" @click="openModal(a)" aria-label="Lihat detail kegiatan"
                                            class="flex size-10 items-center justify-center rounded-lg bg-blue-100 text-brand transition hover:bg-blue-200">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Tampilan Mobile --}}
        <div class="flex flex-col gap-3 md:hidden">
            <div x-show="paginatedData.length === 0" x-cloak class="rounded-md border border-gray-300 bg-white px-4 py-8 text-center text-sm text-gray-500">
                Tidak ada kegiatan yang sesuai dengan filter Anda.
            </div>
            <template x-for="(a, index) in paginatedData" :key="index">
                <article class="flex min-w-0 flex-col gap-3 rounded-md border border-gray-300 bg-white p-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-brand" x-text="showAll ? index + 1 : ((page - 1) * itemsPerPage) + index + 1"></span>
                        <div class="min-w-0 flex-1">
                            <h3 class="break-words text-sm font-medium text-gray-900" x-text="a.name"></h3>
                            <p class="mt-0.5 text-xs text-gray-500" x-text="a.type"></p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-300 pt-2">
                        <div class="flex min-w-0 flex-col gap-1">
                            <span class="text-xs text-gray-500" x-text="a.date"></span>
                            <span class="w-fit rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700" x-text="a.status === 'done' ? 'Selesai' : a.status"></span>
                            <span x-show="a.note" class="break-words text-xs text-gray-500" x-text="a.note"></span>
                        </div>
                        <button type="button" @click="openModal(a)" class="flex h-9 shrink-0 items-center gap-1.5 rounded-lg bg-blue-100 px-3 text-xs font-medium text-brand hover:bg-blue-200">
                            Lihat detail
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </button>
                    </div>
                </article>
            </template>
        </div>

        {{-- Footer Info & Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <span class="text-sm text-gray-500">
                Menampilkan <span x-text="showAll ? `1–${filteredData.length}` : `${showingStart}–${showingEnd}`"></span> dari <span x-text="filteredData.length"></span> Kegiatan
            </span>

            <div class="flex items-center gap-2 text-sm" x-show="!showAll && totalPages > 0">
                <button type="button" @click="prevPage()"
                        :disabled="page === 1"
                        :class="page === 1 ? 'border-gray-300 bg-gray-50 text-gray-400 cursor-not-allowed' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                        class="flex h-9 items-center gap-1.5 rounded-lg border px-3 transition">
                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    <span>Sebelumnya</span>
                </button>

                <template x-for="p in totalPages" :key="p">
                    <button type="button" @click="page = p"
                            :class="page === p ? 'bg-brand text-white font-medium' : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                            class="flex size-9 items-center justify-center rounded-lg text-sm transition" x-text="p">
                    </button>
                </template>

                <button type="button" @click="nextPage()"
                        :disabled="page === totalPages"
                        :class="page === totalPages ? 'border-gray-300 bg-gray-50 text-gray-400 cursor-not-allowed' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                        class="flex h-9 items-center gap-1.5 rounded-lg border px-3 transition">
                    <span>Berikutnya</span>
                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </button>
            </div>
        </div>
    </section>

    {{-- Modal Detail Bukti Prestasi --}}
    <div x-show="isModalOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">

        <div @click.outside="closeModal()"
             x-show="isModalOpen"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95 translate-y-4"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-4"
             class="relative my-8 w-full max-w-4xl rounded-lg bg-white p-6 shadow-xl">

            <div class="flex items-start justify-between border-b border-gray-200 pb-4">
                <div>
                    <span class="text-xs font-medium text-gray-500">Detail kegiatan</span>
                    <h3 class="text-xl font-bold text-gray-900" x-text="activeItem?.name"></h3>
                </div>
                <button type="button" @click="closeModal()" class="rounded-lg p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-900">
                    <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <section class="rounded-md border border-gray-300 bg-white p-4">
                        <h4 class="mb-3 text-sm font-semibold text-gray-900">Dokumen pendukung</h4>
                        <div x-show="activeItem?.documents?.length" class="flex flex-col divide-y divide-gray-200">
                            <template x-for="(document, index) in activeItem?.documents || []" :key="document.id || index">
                                <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="text-xs text-gray-500" x-text="document.type || 'Dokumen pendukung'"></p>
                                        <p class="break-all text-sm font-medium text-gray-900" x-text="document.name || 'Dokumen ' + (index + 1)"></p>
                                    </div>
                                    <a x-show="document.url" :href="document.url" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex h-9 shrink-0 items-center gap-2 rounded-lg bg-brand px-3 text-xs font-medium text-white transition hover:bg-blue-700">
                                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 3h7v7m-1-6l-9 9"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/></svg>
                                        Buka tautan
                                    </a>
                                    <span x-show="!document.url" class="text-xs text-gray-400">Tautan belum tersedia</span>
                                </div>
                            </template>
                        </div>
                        <p x-show="!activeItem?.documents?.length" class="text-sm text-gray-500">
                            Belum ada tautan dokumen pada data kegiatan ini.
                        </p>
                    </section>
                </div>

                <div class="flex flex-col justify-between gap-4 lg:col-span-5">
                    <div class="rounded-md border border-gray-300 bg-white p-4">
                        <h4 class="mb-3 text-sm font-semibold text-gray-900">Informasi kegiatan</h4>
                        <div class="flex flex-col gap-2 text-xs">
                            <div class="flex justify-between"><span class="text-gray-500">Capaian</span><span class="font-medium text-gray-900" x-text="activeItem?.capaian || 'Juara 2'"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Tingkat</span><span class="font-medium text-gray-900" x-text="activeItem?.tingkat || 'Nasional'"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Jenis</span><span class="font-medium text-gray-900">Akademik</span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Bentuk</span><span class="font-medium text-gray-900">Tim</span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Kategori</span><span class="font-medium text-gray-900" x-text="activeItem?.type"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Penyelenggara</span><span class="text-right font-medium text-gray-900" x-text="activeItem?.penyelenggara || 'Forum Inovasi Teknologi'"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Tanggal</span><span class="font-medium text-gray-900" x-text="activeItem?.date"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Kegiatan terkait</span><span class="text-right font-medium text-gray-900" x-text="activeItem?.name"></span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3 border-t border-gray-200 pt-4">
                <a x-show="activeItem?.edit_url" :href="activeItem?.edit_url"
                   class="flex h-10 items-center rounded-lg bg-brand px-5 text-sm font-medium text-white transition hover:bg-blue-700">
                    Edit kegiatan
                </a>
                <button type="button" @click="closeModal()" class="h-10 rounded-lg border border-gray-300 bg-white px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .scrollbar-hide::-webkit-scrollbar { display: none; }
    .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('kegiatanApp', (initialData, categoryOptions) => ({
        items: initialData,
        categoryOptions,
        searchQuery: '',
        selectedCategory: '',

        appliedStartDate: '',
        appliedEndDate: '',

        tempStartDate: '',
        tempEndDate: '',

        page: 1,
        itemsPerPage: 6,
        showAll: false,

        isModalOpen: false,
        activeItem: null,

        init() {
            this.$watch('searchQuery', () => { this.page = 1; });
            this.$watch('selectedCategory', () => { this.page = 1; });
            this.$watch('appliedStartDate', () => { this.page = 1; });
            this.$watch('appliedEndDate', () => { this.page = 1; });
        },

        openModal(item) {
            this.activeItem = item;
            this.isModalOpen = true;
        },

        closeModal() {
            this.isModalOpen = false;
        },

        formatDateStr(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr);
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            return `${String(d.getDate()).padStart(2, '0')} ${months[d.getMonth()]} ${d.getFullYear()}`;
        },

        getDateDisplay() {
            if (this.appliedStartDate && this.appliedEndDate) return `${this.formatDateStr(this.appliedStartDate)}\n${this.formatDateStr(this.appliedEndDate)}`;
            if (this.appliedStartDate) return `Mulai ${this.formatDateStr(this.appliedStartDate)}`;
            if (this.appliedEndDate) return `Hingga ${this.formatDateStr(this.appliedEndDate)}`;
            return 'Semua Tanggal';
        },

        get filteredData() {
            return this.items.filter(item => {
                const matchSearch = item.name.toLowerCase().includes(this.searchQuery.toLowerCase()) ||
                                    item.type.toLowerCase().includes(this.searchQuery.toLowerCase());

                const matchCategory = this.selectedCategory === '' || item.type === this.selectedCategory;

                let matchDate = true;
                if (this.appliedStartDate && this.appliedEndDate) {
                    matchDate = item.raw_date >= this.appliedStartDate && item.raw_date <= this.appliedEndDate;
                } else if (this.appliedStartDate) {
                    matchDate = item.raw_date >= this.appliedStartDate;
                } else if (this.appliedEndDate) {
                    matchDate = item.raw_date <= this.appliedEndDate;
                }

                return matchSearch && matchCategory && matchDate;
            });
        },

        get paginatedData() {
            if (this.showAll) {
                return this.filteredData;
            }
            const start = (this.page - 1) * this.itemsPerPage;
            return this.filteredData.slice(start, start + this.itemsPerPage);
        },
        get totalPages() { return Math.ceil(this.filteredData.length / this.itemsPerPage); },
        get showingStart() { return this.filteredData.length > 0 ? ((this.page - 1) * this.itemsPerPage) + 1 : 0; },
        get showingEnd() { return Math.min(this.page * this.itemsPerPage, this.filteredData.length); },

        nextPage() { if (this.page < this.totalPages) this.page++; },
        prevPage() { if (this.page > 1) this.page--; },

        resetFilters() {
            this.searchQuery = '';
            this.selectedCategory = '';
            this.tempStartDate = '';
            this.tempEndDate = '';
            this.appliedStartDate = '';
            this.appliedEndDate = '';
            this.showAll = false;
        }
    }));
});
</script>
@endsection