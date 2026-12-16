@extends($layout)

@section('title', 'Penetapan Pengajaran')

@php
    $selectCls = 'h-10 w-full appearance-none rounded-lg border border-[#E8E8EC] bg-white px-4 pr-10 text-sm text-[#2E2E2E] outline-none transition-colors focus:border-[#2277FF] disabled:cursor-not-allowed disabled:bg-[#F4F4F6] disabled:text-[#8E8E93] sm:text-base';
    $inputCls = 'h-10 w-full rounded-lg border border-[#E8E8EC] bg-white px-3.5 text-sm text-[#2E2E2E] outline-none transition-colors focus:border-[#2277FF] disabled:cursor-not-allowed disabled:bg-[#F4F4F6]';
    $th = 'border border-[#00002F]/15 px-4 py-3 font-semibold text-[#0A0A0A]';
    $td = 'border border-[#00002F]/15 px-4 py-3 text-[#1C2024]';
    $tombolAksiPaket = 'group relative inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-md transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2277FF] sm:size-8';
    $labelAksiPaket = 'pointer-events-none invisible absolute right-full top-1/2 z-10 mr-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-[#1C2024] px-2 py-1 text-xs font-medium text-white shadow-sm group-hover:visible group-focus-visible:visible';
    $konfigurasi = [
        'baseUrl' => route($routePrefix),
        'loginUrl' => $loginUrl,
        'initial' => $initialQuery,
    ];
@endphp

@section('content')
<main
    x-data="penetapanPengajaranApp(@js($konfigurasi))"
    x-on:keydown.escape.window="tutupSemuaModal()"
    class="flex flex-col gap-6 px-4 py-8 sm:px-6"
>
    {{-- Header & Breadcrumb --}}
    <div class="flex flex-col gap-2">
        <h1 class="text-[28px] font-bold leading-tight tracking-[-0.2px] text-[#111] sm:text-[32px] sm:leading-[38px]">
            Penetapan Pengajaran
        </h1>
        <x-admin.breadcrumb :items="[['Dashboard', $dashboardRoute], ['Kurikulum'], ['Penetapan Pengajaran']]" />
    </div>

    {{-- Notifikasi Sukses --}}
    <div
        x-show="notifikasi.sukses"
        x-cloak
        role="status"
        aria-live="polite"
        class="flex items-start justify-between gap-3 rounded-lg border border-[#D6EDB5] bg-[#E6F3D3] px-4 py-3 text-sm text-[#3F6B04]"
    >
        <span x-text="notifikasi.sukses"></span>
        <button type="button" x-on:click="notifikasi.sukses = ''" aria-label="Tutup pemberitahuan" class="shrink-0 cursor-pointer font-bold opacity-70 hover:opacity-100">&times;</button>
    </div>

    {{-- Notifikasi Galat Global / API Gagal / 403 / 404 --}}
    <div
        x-show="notifikasi.galat"
        x-cloak
        role="alert"
        class="flex flex-col justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:flex-row sm:items-center"
    >
        <div class="flex items-start gap-2.5">
            <svg class="mt-0.5 size-4 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>
            </svg>
            <span x-text="notifikasi.galat"></span>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <button type="button" x-on:click="muatUlangSemua()" class="cursor-pointer rounded-md border border-red-300 bg-white px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">
                Muat Ulang
            </button>
            <button type="button" x-on:click="notifikasi.galat = ''" aria-label="Tutup pesan galat" class="cursor-pointer px-1 font-bold text-red-700 hover:opacity-75">&times;</button>
        </div>
    </div>

    {{-- Kartu Filter Konteks --}}
    <section aria-labelledby="heading-filter-konteks" class="flex flex-col gap-4 rounded-lg bg-white p-4 shadow-sm sm:p-6">
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <h2 id="heading-filter-konteks" class="text-base font-bold text-[#0A0A0A] sm:text-lg">Konteks Penetapan Pengajaran</h2>
                <p class="mt-0.5 text-xs text-[#6B6B72] sm:text-sm">Pilih periode akademik dan angkatan mahasiswa. Periode lampau dapat dikoreksi tanpa mengubah status periode aktif.</p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(240px,1fr)_minmax(200px,240px)_1.3fr] lg:items-end">
            {{-- Periode Akademik --}}
            <div class="flex flex-col gap-1.5">
                <label for="filter-periode" class="text-sm font-medium text-[#0A0A0A]">Periode Akademik</label>
                <div class="relative">
                    <select
                        id="filter-periode"
                        x-model="filter.id_tahun_akademik"
                        x-on:change="ubahFilterKonteks()"
                        :disabled="loading.opsi || opsi.periode.length === 0"
                        class="{{ $selectCls }}"
                    >
                        <template x-if="opsi.periode.length === 0">
                            <option value="">Memuat periode...</option>
                        </template>
                        <template x-for="p in opsi.periode" :key="p.id_tahun_akademik">
                            <option :value="String(p.id_tahun_akademik)" x-text="p.label"></option>
                        </template>
                    </select>
                    <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6l6 -6"/></svg>
                </div>
            </div>

            {{-- Angkatan --}}
            <div class="flex flex-col gap-1.5">
                <label for="filter-angkatan" class="text-sm font-medium text-[#0A0A0A]">Angkatan</label>
                <div class="relative">
                    <select
                        id="filter-angkatan"
                        x-model="filter.angkatan"
                        x-on:change="ubahFilterKonteks()"
                        :disabled="loading.opsi || opsi.angkatan.length === 0"
                        class="{{ $selectCls }}"
                    >
                        <template x-if="opsi.angkatan.length === 0">
                            <option value="">Memuat angkatan...</option>
                        </template>
                        <template x-for="thn in opsi.angkatan" :key="thn">
                            <option :value="String(thn)" x-text="'Angkatan ' + thn"></option>
                        </template>
                    </select>
                    <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6l6 -6"/></svg>
                </div>
            </div>

            {{-- Penanda Konteks Sedang Diedit --}}
            <div class="flex items-center justify-between gap-3 rounded-lg border border-[#CFE0FF] bg-[#EEF4FF] px-4 py-2.5 text-xs text-[#0B3A8C] sm:col-span-2 lg:col-span-1">
                <div class="min-w-0">
                    <div class="font-medium text-[#2277FF]">Konteks Aktif Dikelola</div>
                    <div class="mt-0.5 truncate text-sm font-bold text-[#0B3A8C]" x-text="labelKonteksAktif()"></div>
                </div>
                <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-[#1F66E5] shadow-2xs" x-text="paketList.length + ' MK'"></span>
            </div>
        </div>
    </section>

    {{-- Kontainer Utama Bertab --}}
    <section class="flex flex-col rounded-lg bg-white shadow-sm">
        {{-- Navigasi Tab --}}
        <div role="tablist" aria-label="Bagian Penetapan Pengajaran" class="flex flex-wrap border-b border-[#E8E8EC] px-2 pt-2 sm:px-6">
            <button
                type="button"
                id="tab-btn-paket"
                role="tab"
                aria-controls="panel-paket"
                :aria-selected="(tabAktif === 'paket').toString()"
                x-on:click="pilihTab('paket')"
                :class="tabAktif === 'paket'
                    ? 'border-b-2 border-[#2277FF] text-[#2277FF] font-bold'
                    : 'border-b-2 border-transparent text-[#6B6B72] hover:text-[#111] font-medium'"
                class="-mb-px cursor-pointer px-4 py-3 text-sm transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2277FF]"
            >
                Paket Mata Kuliah
                <span class="ml-1.5 rounded-full bg-[#EEF4FF] px-2 py-0.5 text-xs font-semibold text-[#1F66E5]" x-text="paketList.length"></span>
            </button>

            <button
                type="button"
                id="tab-btn-pengampu"
                role="tab"
                aria-controls="panel-pengampu"
                :aria-selected="(tabAktif === 'pengampu').toString()"
                x-on:click="pilihTab('pengampu')"
                :class="tabAktif === 'pengampu'
                    ? 'border-b-2 border-[#2277FF] text-[#2277FF] font-bold'
                    : 'border-b-2 border-transparent text-[#6B6B72] hover:text-[#111] font-medium'"
                class="-mb-px cursor-pointer px-4 py-3 text-sm transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2277FF]"
            >
                Dosen Pengampu &amp; Pengganti
            </button>
            <button type="button" id="tab-btn-arsip" role="tab" aria-controls="panel-arsip"
                :aria-selected="(tabAktif === 'arsip').toString()" x-on:click="pilihTab('arsip')"
                :class="tabAktif === 'arsip' ? 'border-[#2277FF] text-[#2277FF] font-bold' : 'border-transparent text-[#6B6B72] hover:text-[#111] font-medium'"
                class="-mb-px cursor-pointer border-b-2 px-4 py-3 text-sm transition-colors focus-visible:ring-2 focus-visible:ring-[#2277FF]">
                Arsip
            </button>
        </div>

        {{-- TAB 1: PAKET MATA KULIAH --}}
        <div
            id="panel-paket"
            role="tabpanel"
            aria-labelledby="tab-btn-paket"
            x-show="tabAktif === 'paket'"
            class="flex flex-col gap-5 p-4 pb-6 sm:p-6"
        >
            <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-lg font-bold text-[#0A0A0A]">Paket Mata Kuliah</h2>
                    <p class="mt-0.5 text-sm text-[#6B6B72]">
                        Daftar mata kuliah yang ditetapkan untuk <span class="font-semibold text-[#111]" x-text="labelKonteksAktif()"></span>. Jumlah pertemuan berlaku untuk seluruh kelas terkait.
                    </p>
                </div>
                <button
                    type="button"
                    x-on:click="bukaModalTambahPaket()"
                    :disabled="!filter.id_tahun_akademik || !filter.angkatan || loading.opsi || loading.paket || !opsi.mata_kuliah.length"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-md bg-[#2277FF] px-4 py-2 text-sm font-medium text-white shadow-[0_1px_2px_rgba(0,0,0,0.12)] transition-colors hover:bg-[#1B65DB] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2277FF] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah Mata Kuliah
                </button>
            </div>
            <p x-cloak x-show="!loading.opsi && filter.angkatan && opsi.id_kurikulum === null" role="status"
               class="mx-6 mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                Kurikulum untuk angkatan <strong x-text="filter.angkatan"></strong> belum ditetapkan.
                Tetapkan melalui menu Kurikulum sebelum menambah mata kuliah. Paket lama tetap tersimpan.
            </p>

            {{-- State Memuat Paket --}}
            <div x-show="loading.paket" class="flex items-center justify-center gap-2.5 rounded-lg border border-[#E8E8EC] bg-[#FAFAFB] py-12 text-sm text-[#6B6B72]" role="status">
                <svg class="size-5 animate-spin text-[#2277FF]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span>Memuat daftar paket mata kuliah...</span>
            </div>

            {{-- Tabel Paket Mata Kuliah --}}
            <div x-show="!loading.paket" class="overflow-x-auto rounded-sm border border-[#00002F]/15">
                <table class="w-full min-w-[720px] border-collapse text-left text-sm">
                    <thead class="bg-[#000055]/[0.03]">
                        <tr>
                            <th class="{{ $th }} w-14 text-center">No</th>
                            <th class="{{ $th }} w-32 text-center">Kode MK</th>
                            <th class="{{ $th }}">Nama Mata Kuliah</th>
                            <th class="{{ $th }} w-24 text-center">Smt</th>
                            <th class="{{ $th }} w-28 text-center">SKS (T/P)</th>
                            <th class="{{ $th }} w-36 text-center">Pertemuan</th>
                            <th class="{{ $th }} w-36 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <template x-if="paketList.length === 0">
                            <tr>
                                <td colspan="7" class="border border-[#00002F]/15 px-4 py-10 text-center text-sm text-[#71717A]">
                                    Belum ada paket mata kuliah untuk <strong class="text-[#111]" x-text="labelKonteksAktif()"></strong>. <span x-show="opsi.mata_kuliah.length">Klik <strong>+ Tambah Mata Kuliah</strong> untuk memulai penetapan.</span>
                                </td>
                            </tr>
                        </template>
                        <template x-for="(p, idx) in paketList" :key="p.id">
                            <tr class="transition-colors hover:bg-[#F7F7F8]">
                                <td class="{{ $td }} text-center font-medium" x-text="idx + 1"></td>
                                <td class="{{ $td }} text-center" x-text="p.kode_mk"></td>
                                <td class="{{ $td }}">
                                    <div class="font-medium text-[#0A0A0A]" x-text="p.nama_mk"></div>
                                </td>
                                <td class="{{ $td }} text-center" x-text="p.semester ?? '-'"></td>
                                <td class="{{ $td }} text-center" x-text="(p.sks_teori !== undefined && p.sks_praktik !== undefined) ? (p.sks_teori + ' / ' + p.sks_praktik) : '-'"></td>
                                <td class="{{ $td }} text-center">
                                    <span class="inline-flex items-center rounded-full bg-[#EEF4FF] px-2.5 py-0.5 text-xs font-bold text-[#1F66E5]" x-text="p.jumlah_pertemuan + ' Pertemuan'"></span>
                                </td>
                                <td class="{{ $td }} text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button
                                            type="button"
                                            x-on:click="bukaPengampuUntukPaket(p.id)"
                                            aria-label="Kelola dosen pengampu"
                                            class="{{ $tombolAksiPaket }} bg-[#E3EDFF] text-[#1F66E5] hover:bg-[#CFE0FF]"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="9" cy="7" r="3"/>
                                                <path d="M3 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2M16 4.1a3 3 0 0 1 0 5.8M21 20v-2a4 4 0 0 0-3-3.9"/>
                                            </svg>
                                            <span class="{{ $labelAksiPaket }}" aria-hidden="true">Kelola dosen pengampu</span>
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="bukaModalEditPaket(p)"
                                            aria-label="Ubah jumlah pertemuan"
                                            class="{{ $tombolAksiPaket }} bg-[#E3EDFF] text-[#1F73FF] hover:bg-[#CFE0FF]"
                                        >
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1" />
                                                <path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z" />
                                                <path d="M16 5l3 3" />
                                            </svg>
                                            <span class="{{ $labelAksiPaket }}" aria-hidden="true">Ubah jumlah pertemuan</span>
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="bukaModalArsipPaket(p)"
                                            aria-label="Arsipkan paket mata kuliah"
                                            class="{{ $tombolAksiPaket }} bg-[#FFF1D6] text-[#C77700] hover:bg-orange-100"
                                        >
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="4" width="18" height="5" rx="1"/>
                                                <path d="M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9M10 13h4"/>
                                            </svg>
                                            <span class="{{ $labelAksiPaket }}" aria-hidden="true">Arsipkan paket mata kuliah</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin-kaprodi.arsip-pengajaran')

        {{-- TAB 2: DOSEN PENGAMPU & DOSEN PENGGANTI --}}
        <div
            id="panel-pengampu"
            role="tabpanel"
            aria-labelledby="tab-btn-pengampu"
            x-show="tabAktif === 'pengampu'"
            x-cloak
            class="flex flex-col gap-6 p-4 pb-6 sm:p-6"
        >
            {{-- Pemilih Mata Kuliah dari Paket Aktif --}}
            <div class="flex flex-col gap-3 rounded-lg border border-[#E8E8EC] bg-[#FAFAFB] p-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex w-full max-w-xl flex-col gap-1.5">
                    <label for="pilih-paket-pengampu" class="text-sm font-semibold text-[#0A0A0A]">
                        Mata Kuliah dari Paket Aktif (<span x-text="labelKonteksAktif()"></span>)
                    </label>
                    <div class="relative">
                        <select
                            id="pilih-paket-pengampu"
                            x-model="selectedPaketId"
                            x-on:change="ubahPaketTerpilih()"
                            :disabled="loading.paket || paketList.length === 0"
                            class="{{ $selectCls }}"
                        >
                            <option value="">-- Pilih Mata Kuliah dari Paket Aktif --</option>
                            <template x-for="p in paketList" :key="p.id">
                                <option :value="String(p.id)" x-text="p.kode_mk + ' — ' + p.nama_mk + ' (' + p.jumlah_pertemuan + ' Pertemuan)'"></option>
                            </template>
                        </select>
                        <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6l6 -6"/></svg>
                    </div>
                </div>

                <template x-if="paketTerpilih()">
                    <div class="flex items-center gap-2 text-xs text-[#4B5563]">
                        <span>Batas paket:</span>
                        <span class="rounded-full bg-[#EEF4FF] px-3 py-1 font-bold text-[#1F66E5]" x-text="paketTerpilih().jumlah_pertemuan + ' Pertemuan'"></span>
                    </div>
                </template>
            </div>

            {{-- Empty State jika Paket Kosong --}}
            <template x-if="!loading.paket && paketList.length === 0">
                <div class="flex flex-col items-center justify-center gap-3 rounded-lg border border-dashed border-[#D4D4D8] px-6 py-10 text-center">
                    <p class="text-sm font-medium text-[#52525B]">Belum ada paket mata kuliah aktif pada periode dan angkatan ini.</p>
                    <button type="button" x-on:click="pilihTab('paket')" class="cursor-pointer rounded-md bg-[#2277FF] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1B65DB]">
                        Ke Tab Paket Mata Kuliah
                    </button>
                </div>
            </template>

            {{-- Prompt jika Paket Ada tetapi Belum Dipilih --}}
            <template x-if="!loading.paket && paketList.length > 0 && !selectedPaketId">
                <div class="rounded-lg border border-dashed border-[#D4D4D8] px-6 py-10 text-center text-sm text-[#71717A]">
                    Silakan pilih mata kuliah di atas untuk mengatur dosen pengampu utama per kelas dan dosen pengganti.
                </div>
            </template>

            {{-- Bagian Penugasan Pengampu Utama per Kelas --}}
            <template x-if="selectedPaketId && paketTerpilih()">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="text-lg font-bold text-[#0A0A0A]">
                                Dosen Pengampu Utama — <span class="text-[#1F66E5]" x-text="paketTerpilih().kode_mk + ' ' + paketTerpilih().nama_mk"></span>
                            </h2>
                            <p class="mt-0.5 text-sm text-[#6B6B72]">Pengampu utama paket
                                <strong class="text-[#0A0A0A]" x-text="paketTerpilih()?.nama_dosen_utama || 'Belum ditetapkan'"></strong></p>
                        </div>
                        <button
                            type="button"
                            x-on:click="bukaModalPengampuPaket()"
                            :disabled="loading.pengampu || submitting"
                            :class="{ 'opacity-50 cursor-not-allowed': loading.pengampu || submitting }"
                            class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-md bg-[#2277FF] px-3.5 py-2 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#1B65DB] sm:text-sm"
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            <span x-text="paketTerpilih()?.id_dosen_utama ? 'Ubah Pengampu Paket' : 'Tetapkan Pengampu'"></span>
                        </button>
                    </div>

                    {{-- Loading Pengampu --}}
                    <div x-show="loading.pengampu" class="flex items-center justify-center gap-2 rounded-lg border border-[#E8E8EC] bg-[#FAFAFB] py-10 text-sm text-[#6B6B72]" role="status">
                        <svg class="size-5 animate-spin text-[#2277FF]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span>Memuat daftar pengampu kelas...</span>
                    </div>

                    {{-- Tabel Kelas & Pengampu Utama --}}
                    <div x-show="!loading.pengampu" class="overflow-x-auto rounded-sm border border-[#00002F]/15">
                        <table class="w-full min-w-[680px] border-collapse text-left text-sm">
                            <thead class="bg-[#000055]/[0.03]">
                                <tr>
                                    <th class="{{ $th }} w-28">Kelas</th>
                                    <th class="{{ $th }}">Dosen Pengampu Utama</th>
                                    <th class="{{ $th }} w-72 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white">
                                <template x-if="barisKelasGabungan().length === 0">
                                    <tr>
                                        <td colspan="3" class="border border-[#00002F]/15 px-4 py-8 text-center text-sm text-[#71717A]">
                                            Belum ada kelas. Pengampu paket akan diterapkan otomatis saat kelas tersedia.
                                        </td>
                                    </tr>
                                </template>
                                <template x-for="row in barisKelasGabungan()" :key="row.id_enrollment_tingkat_kelas">
                                    <tr
                                        :class="row.penugasan && String(row.penugasan.id) === String(selectedPenugasanId)
                                            ? 'bg-[#EEF4FF]/70'
                                            : 'hover:bg-[#F7F7F8]'"
                                        class="transition-colors"
                                    >
                                        <td class="{{ $td }} font-medium" x-text="row.nama_kelas"></td>
                                        <td class="{{ $td }}">
                                            <template x-if="row.penugasan">
                                                <span class="font-medium text-[#0A0A0A]" x-text="row.penugasan.nama_dosen"></span>
                                            </template>
                                            <template x-if="!row.penugasan">
                                                <span class="italic text-[#8E8E93]">Belum ada dosen pengampu utama</span>
                                            </template>
                                        </td>
                                        <td class="{{ $td }} text-center">
                                            <template x-if="row.penugasan">
                                                <div class="flex flex-wrap items-center justify-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        x-on:click="pilihPenugasanUntukPengganti(row.penugasan.id)"
                                                        :class="String(row.penugasan.id) === String(selectedPenugasanId)
                                                            ? 'border-[#2277FF] bg-[#2277FF] text-white'
                                                            : 'border-[#CFE0FF] bg-[#EEF4FF] text-[#1F66E5] hover:bg-[#DCE9FF]'"
                                                        class="cursor-pointer rounded-md border px-2.5 py-1.5 text-xs font-semibold transition-colors"
                                                    >
                                                        Kelola Pengganti
                                                    </button>
                                                    <button
                                                        type="button"
                                                        x-on:click="bukaModalEditPengampu(row.penugasan)"
                                                        :aria-label="'Ubah pengampu kelas ' + row.nama_kelas"
                                                        class="{{ $tombolAksiPaket }} bg-[#E3EDFF] text-[#1F73FF] hover:bg-[#CFE0FF]"
                                                    >
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1" />
                                                            <path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z" />
                                                            <path d="M16 5l3 3" />
                                                        </svg>
                                                        <span class="{{ $labelAksiPaket }}" aria-hidden="true">Ubah pengampu kelas</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        x-show="!paketTerpilih()?.id_dosen_utama"
                                                        x-on:click="bukaModalLepasPengampu(row.penugasan)"
                                                        :aria-label="'Lepas pengampu kelas ' + row.nama_kelas"
                                                        class="{{ $tombolAksiPaket }} bg-[#FFD9D9] text-[#E5484D] hover:bg-red-200"
                                                    >
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M4 7l16 0" />
                                                            <path d="M10 11l0 6" />
                                                            <path d="M14 11l0 6" />
                                                            <path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" />
                                                            <path d="M9 7v-3a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1v3" />
                                                        </svg>
                                                        <span class="{{ $labelAksiPaket }}" aria-hidden="true">Lepas pengampu kelas</span>
                                                    </button>
                                                </div>
                                            </template>
                                            <template x-if="!row.penugasan">
                                                <button
                                                    type="button"
                                                    x-on:click="bukaModalTambahPengampu(row.id_enrollment_tingkat_kelas)"
                                                    class="cursor-pointer rounded-md bg-[#2277FF] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#1B65DB]"
                                                >
                                                    + Tetapkan Pengampu
                                                </button>
                                            </template>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- SUB-BAGIAN: DOSEN PENGGANTI (DI BAWAH PENUGASAN KELAS) --}}
                    <template x-if="selectedPenugasanId && penugasanTerpilih()">
                        <div class="mt-2 flex flex-col gap-4 rounded-lg border border-[#CFE0FF] bg-[#F8FAFF] p-4 sm:p-5">
                            <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-bold text-[#0B3A8C] sm:text-lg">
                                            Dosen Pengganti — Kelas <span x-text="penugasanTerpilih().nama_kelas"></span>
                                        </h3>
                                        <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-[#1F66E5] ring-1 ring-[#CFE0FF]">
                                            Pengampu Utama: <span x-text="penugasanTerpilih().nama_dosen"></span>
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-[#4B5563] sm:text-sm">
                                        Rentang pertemuan bersifat inklusif (maksimal pertemuan ke-<span class="font-semibold" x-text="paketTerpilih().jumlah_pertemuan"></span>). Pengganti hingga seluruh pertemuan tetap berlabel <strong>Pengganti</strong>.
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    x-on:click="bukaModalTambahPengganti()" :disabled="loading.pengganti || !!penggantiError"
                                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-md bg-[#1F66E5] px-3.5 py-2 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#1550BD] sm:text-sm"
                                >
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                    Tambah Pengganti
                                </button>
                            </div>

                            {{-- Loading Pengganti --}}
                            <div x-show="loading.pengganti" class="flex items-center justify-center gap-2 rounded-lg border border-[#E8E8EC] bg-white py-8 text-sm text-[#6B6B72]" role="status">
                                <svg class="size-5 animate-spin text-[#2277FF]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span>Memuat daftar dosen pengganti...</span>
                            </div>

                            {{-- State Gagal Memuat Pengganti --}}
                            <div
                                x-show="!loading.pengganti && penggantiError"
                                x-cloak
                                role="alert"
                                class="flex flex-col justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 sm:flex-row sm:items-center sm:text-sm"
                            >
                                <span x-text="penggantiError"></span>
                                <button
                                    type="button"
                                    x-on:click="muatPengganti()"
                                    class="shrink-0 cursor-pointer rounded-md border border-amber-300 bg-white px-3 py-1 text-xs font-semibold text-amber-900 hover:bg-amber-100"
                                >
                                    Coba Lagi
                                </button>
                            </div>

                            {{-- Tabel Dosen Pengganti --}}
                            <div x-show="!loading.pengganti && !penggantiError" class="overflow-x-auto rounded-sm border border-[#00002F]/15 bg-white">
                                <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                                    <thead class="bg-[#000055]/[0.03]">
                                        <tr>
                                            <th class="{{ $th }} w-14 text-center">No</th>
                                            <th class="{{ $th }} w-32">Peran</th>
                                            <th class="{{ $th }}">Nama Dosen Pengganti</th>
                                            <th class="{{ $th }} w-56">Rentang Pertemuan</th>
                                            <th class="{{ $th }} w-44 text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-if="penggantiList.length === 0">
                                            <tr>
                                                <td colspan="5" class="border border-[#00002F]/15 px-4 py-8 text-center text-sm text-[#71717A]">
                                                    Belum ada dosen pengganti untuk kelas <strong x-text="penugasanTerpilih().nama_kelas"></strong>. Seluruh pertemuan ditangani oleh pengampu utama.
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-for="(pg, idxPg) in penggantiList" :key="pg.id">
                                            <tr class="transition-colors hover:bg-[#F7F7F8]">
                                                <td class="{{ $td }} text-center font-medium" x-text="idxPg + 1"></td>
                                                <td class="{{ $td }}">
                                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900">
                                                        Pengganti
                                                    </span>
                                                </td>
                                                <td class="{{ $td }} font-medium text-[#0A0A0A]" x-text="pg.nama_dosen"></td>
                                                <td class="{{ $td }}">
                                                    <span class="font-medium text-[#111]" x-text="formatRentangPertemuan(pg)"></span>
                                                </td>
                                                <td class="{{ $td }} text-center">
                                                    <div class="flex items-center justify-center gap-1.5">
                                                        <button
                                                            type="button"
                                                            x-on:click="bukaModalEditPengganti(pg)"
                                                            :aria-label="'Ubah dosen pengganti ' + pg.nama_dosen"
                                                            class="{{ $tombolAksiPaket }} bg-[#E3EDFF] text-[#1F73FF] hover:bg-[#CFE0FF]"
                                                        >
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1" />
                                                                <path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z" />
                                                                <path d="M16 5l3 3" />
                                                            </svg>
                                                            <span class="{{ $labelAksiPaket }}" aria-hidden="true">Ubah dosen pengganti</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            x-on:click="bukaModalHapusPengganti(pg)"
                                                            :aria-label="'Hapus dosen pengganti ' + pg.nama_dosen"
                                                            class="{{ $tombolAksiPaket }} bg-[#FFD9D9] text-[#E5484D] hover:bg-red-200"
                                                        >
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M4 7l16 0" />
                                                                <path d="M10 11l0 6" />
                                                                <path d="M14 11l0 6" />
                                                                <path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" />
                                                                <path d="M9 7v-3a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1v3" />
                                                            </svg>
                                                            <span class="{{ $labelAksiPaket }}" aria-hidden="true">Hapus dosen pengganti</span>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </section>

    {{-- =====================================================================
         MODAL 1: TAMBAH PAKET MATA KULIAH
         ===================================================================== --}}
    <div
        x-show="modal.tambahPaket"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-modal-tambah-paket"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div x-on:click.outside="tutupModal('tambahPaket')" class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[#E8E8EC] pb-3">
                <div>
                    <h3 id="judul-modal-tambah-paket" class="text-lg font-bold text-[#0A0A0A]">Tambah Mata Kuliah ke Paket</h3>
                    <p class="mt-0.5 text-xs text-[#6B6B72]" x-text="labelKonteksAktif()"></p>
                </div>
                <button type="button" x-on:click="tutupModal('tambahPaket')" aria-label="Tutup dialog" class="cursor-pointer text-xl leading-none text-[#71717A] hover:text-[#111]">&times;</button>
            </div>

            <form x-on:submit.prevent="simpanTambahPaket()" class="mt-4 flex flex-col gap-4">
                <template x-if="formError.umum">
                    <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800" x-text="formError.umum"></div>
                </template>

                <div class="flex flex-col gap-1.5">
                    <label for="input-paket-mk" class="text-sm font-medium text-[#0A0A0A]">Mata Kuliah (Kurikulum Angkatan <span x-text="filter.angkatan"></span>)</label>
                    <div class="relative">
                        <select id="input-paket-mk" x-ref="fokusTambahPaket" x-model="formPaket.id_mk" class="{{ $selectCls }}">
                            <option value="">-- Pilih Mata Kuliah --</option>
                            <template x-for="mk in opsi.mata_kuliah" :key="mk.id_mk">
                                <option
                                    :value="String(mk.id_mk)"
                                    x-text="mk.kode_mk + ' — ' + mk.nama_mk + (paketSudahAda(mk.id_mk) ? ' (Sudah di paket)' : '')"
                                ></option>
                            </template>
                        </select>
                        <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6l6 -6"/></svg>
                    </div>
                    <template x-if="formError.fields.id_mk">
                        <p class="text-xs font-medium text-red-600" x-text="formError.fields.id_mk[0]"></p>
                    </template>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="input-paket-pertemuan" class="text-sm font-medium text-[#0A0A0A]">Jumlah Pertemuan</label>
                    <input id="input-paket-pertemuan" type="number" min="1" max="65535" x-model="formPaket.jumlah_pertemuan" class="{{ $inputCls }}">
                    <p class="text-xs text-[#6B6B72]">Berlaku untuk seluruh kelas yang mengikuti mata kuliah ini pada paket periode aktif.</p>
                    <template x-if="formError.fields.jumlah_pertemuan">
                        <p class="text-xs font-medium text-red-600" x-text="formError.fields.jumlah_pertemuan[0]"></p>
                    </template>
                </div>

                <div class="mt-2 flex items-center justify-end gap-2.5 border-t border-[#E8E8EC] pt-4">
                    <button type="button" x-on:click="tutupModal('tambahPaket')" :disabled="submitting" class="cursor-pointer rounded-md border border-[#E4E4E7] bg-white px-4 py-2 text-sm font-medium text-[#2E2E2E] hover:bg-gray-50 disabled:opacity-50">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" :aria-busy="submitting.toString()" class="cursor-pointer rounded-md bg-[#2277FF] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1B65DB] disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Paket'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- =====================================================================
         MODAL 2: UBAH JUMLAH PERTEMUAN PAKET
         ===================================================================== --}}
    <div
        x-show="modal.editPaket"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-modal-edit-paket"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div x-on:click.outside="tutupModal('editPaket')" class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[#E8E8EC] pb-3">
                <div>
                    <h3 id="judul-modal-edit-paket" class="text-lg font-bold text-[#0A0A0A]">Ubah Jumlah Pertemuan</h3>
                    <p class="mt-0.5 text-xs text-[#6B6B72]" x-text="formEditPaket.label_mk"></p>
                </div>
                <button type="button" x-on:click="tutupModal('editPaket')" aria-label="Tutup dialog" class="cursor-pointer text-xl leading-none text-[#71717A] hover:text-[#111]">&times;</button>
            </div>

            <form x-on:submit.prevent="simpanEditPaket()" class="mt-4 flex flex-col gap-4">
                <template x-if="formError.umum">
                    <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800" x-text="formError.umum"></div>
                </template>

                <div class="rounded-lg bg-[#F8FAFC] p-3 text-xs text-[#475569]">
                    <div><strong>Periode:</strong> <span x-text="labelPeriodeAktif()"></span> · <strong>Angkatan:</strong> <span x-text="filter.angkatan"></span></div>
                    <div class="mt-1">Perubahan jumlah pertemuan langsung berlaku untuk seluruh kelas pada paket ini.</div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="input-edit-pertemuan" class="text-sm font-medium text-[#0A0A0A]">Jumlah Pertemuan Baru</label>
                    <input id="input-edit-pertemuan" x-ref="fokusEditPaket" type="number" min="1" max="65535" x-model="formEditPaket.jumlah_pertemuan" class="{{ $inputCls }}">
                    <template x-if="formError.fields.jumlah_pertemuan">
                        <p class="text-xs font-medium text-red-600" x-text="formError.fields.jumlah_pertemuan[0]"></p>
                    </template>
                </div>

                <div class="mt-2 flex items-center justify-end gap-2.5 border-t border-[#E8E8EC] pt-4">
                    <button type="button" x-on:click="tutupModal('editPaket')" :disabled="submitting" class="cursor-pointer rounded-md border border-[#E4E4E7] bg-white px-4 py-2 text-sm font-medium text-[#2E2E2E] hover:bg-gray-50 disabled:opacity-50">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" :aria-busy="submitting.toString()" class="cursor-pointer rounded-md bg-[#2277FF] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1B65DB] disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- =====================================================================
         MODAL 3: KONFIRMASI ARSIP PAKET MATA KULIAH
         ===================================================================== --}}
    <div
        x-show="modal.arsipPaket"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-modal-arsip-paket"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div x-on:click.outside="tutupModal('arsipPaket')" class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[#E8E8EC] pb-3">
                <h3 id="judul-modal-arsip-paket" class="text-lg font-bold text-red-700">Konfirmasi Pengarsipan Paket Mata Kuliah</h3>
                <button type="button" x-on:click="tutupModal('arsipPaket')" aria-label="Tutup dialog" class="cursor-pointer text-xl leading-none text-[#71717A] hover:text-[#111]">&times;</button>
            </div>

            <div class="mt-4 flex flex-col gap-3.5 text-sm text-[#2E2E2E]">
                <template x-if="formError.umum">
                    <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800" x-text="formError.umum"></div>
                </template>

                <p>Anda akan mengarsipkan paket mata kuliah berikut:</p>
                <div class="rounded-lg border border-red-200 bg-red-50/60 p-3.5 text-xs text-[#111] space-y-1">
                    <div><strong>Mata Kuliah:</strong> <span x-text="targetArsipPaket ? (targetArsipPaket.kode_mk + ' — ' + targetArsipPaket.nama_mk) : ''"></span></div>
                    <div><strong>Angkatan:</strong> <span x-text="targetArsipPaket ? targetArsipPaket.angkatan : ''"></span></div>
                    <div><strong>Periode Akademik:</strong> <span x-text="labelPeriodeAktif()"></span></div>
                </div>
                <p class="text-xs leading-relaxed text-[#52525B]">
                    <strong>Dampak terhadap penugasan:</strong> Item paket ini akan dikeluarkan dari daftar aktif beserta <strong>seluruh penugasan dosen pengampu utama dan dosen pengganti</strong> pada semua kelas terkait. Dokumen yang sudah tertaut tetap tersimpan di arsip sistem.
                </p>

                <div class="mt-2 flex items-center justify-end gap-2.5 border-t border-[#E8E8EC] pt-4">
                    <button type="button" x-ref="fokusArsipBatal" x-on:click="tutupModal('arsipPaket')" :disabled="submitting" class="cursor-pointer rounded-md border border-[#E4E4E7] bg-white px-4 py-2 text-sm font-medium text-[#2E2E2E] hover:bg-gray-50 disabled:opacity-50">
                        Batal
                    </button>
                    <button type="button" x-on:click="konfirmasiArsipPaket()" :disabled="submitting" :aria-busy="submitting.toString()" class="cursor-pointer rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Mengarsipkan...' : 'Ya, Arsipkan Paket'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         MODAL 4: TETAPKAN / UBAH DOSEN PENGAMPU UTAMA
         ===================================================================== --}}
    <div
        x-show="modal.formPengampu"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-modal-pengampu"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div x-on:click.outside="tutupModal('formPengampu')" class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[#E8E8EC] pb-3">
                <div>
                    <h3 id="judul-modal-pengampu" class="text-lg font-bold text-[#0A0A0A]" x-text="formPengampu.mode === 'paket' ? 'Pengampu Utama Paket' : formPengampu.mode === 'edit' ? 'Ubah Dosen Pengampu Utama' : 'Tetapkan Dosen Pengampu Utama'"></h3>
                    <p class="mt-0.5 text-xs text-[#6B6B72]" x-text="paketTerpilih() ? (paketTerpilih().kode_mk + ' — ' + paketTerpilih().nama_mk) : ''"></p>
                </div>
                <button type="button" x-on:click="tutupModal('formPengampu')" aria-label="Tutup dialog" class="cursor-pointer text-xl leading-none text-[#71717A] hover:text-[#111]">&times;</button>
            </div>

            <form x-on:submit.prevent="simpanPengampu()" class="mt-4 flex flex-col gap-4">
                <template x-if="formError.umum">
                    <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800" x-text="formError.umum"></div>
                </template>

                <p x-show="formPengampu.mode === 'paket'" class="text-sm text-[#6B6B72]">
                    Berlaku untuk semua kelas saat ini dan yang akan dibuat. Pengampu yang ditetapkan per kelas tetap dipertahankan.
                </p>
                <p x-show="formPengampu.mode === 'edit' && paketTerpilih()?.id_dosen_utama" class="text-sm text-[#6B6B72]">
                    Pilih <strong x-text="paketTerpilih()?.nama_dosen_utama"></strong> agar kelas ini kembali mengikuti perubahan pengampu paket.
                </p>
                <div x-show="formPengampu.mode !== 'paket'" class="flex flex-col gap-1.5">
                    <label for="input-pengampu-kelas" class="text-sm font-medium text-[#0A0A0A]">Kelas</label>
                    <div class="relative">
                        <select
                            id="input-pengampu-kelas"
                            x-ref="fokusPengampuKelas"
                            x-model="formPengampu.id_enrollment_tingkat_kelas"
                            :disabled="submitting || formPengampu.mode === 'edit'"
                            class="{{ $selectCls }}"
                        >
                            <option value="">-- Pilih Kelas --</option>
                            <template x-for="k in kelasFormPengampu()" :key="k.id_enrollment_tingkat_kelas">
                                <option :value="String(k.id_enrollment_tingkat_kelas)" :selected="String(k.id_enrollment_tingkat_kelas) === formPengampu.id_enrollment_tingkat_kelas" x-text="k.nama_kelas"></option>
                            </template>
                        </select>
                        <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6l6 -6"/></svg>
                    </div>
                    <template x-if="formError.fields.id_enrollment_tingkat_kelas">
                        <p class="text-xs font-medium text-red-600" x-text="formError.fields.id_enrollment_tingkat_kelas[0]"></p>
                    </template>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="input-pengampu-dosen" class="text-sm font-medium text-[#0A0A0A]">Dosen Pengampu Utama</label>
                    <div class="relative">
                        <select id="input-pengampu-dosen" x-ref="fokusPengampuDosen" x-model="formPengampu.id_dosen" :disabled="submitting" class="{{ $selectCls }}">
                            <option value="">-- Pilih Dosen --</option>
                            <template x-for="d in opsi.dosen" :key="d.id_dosen">
                                <option :value="String(d.id_dosen)" x-text="d.nama_dosen"></option>
                            </template>
                        </select>
                        <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6l6 -6"/></svg>
                    </div>
                    <template x-if="formError.fields.id_dosen">
                        <p class="text-xs font-medium text-red-600" x-text="formError.fields.id_dosen[0]"></p>
                    </template>
                </div>

                <div class="mt-2 flex items-center justify-end gap-2.5 border-t border-[#E8E8EC] pt-4">
                    <button type="button" x-on:click="tutupModal('formPengampu')" :disabled="submitting" class="cursor-pointer rounded-md border border-[#E4E4E7] bg-white px-4 py-2 text-sm font-medium text-[#2E2E2E] hover:bg-gray-50 disabled:opacity-50">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" :aria-busy="submitting.toString()" class="cursor-pointer rounded-md bg-[#2277FF] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1B65DB] disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengampu'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- =====================================================================
         MODAL 5: KONFIRMASI LEPAS DOSEN PENGAMPU
         ===================================================================== --}}
    <div
        x-show="modal.lepasPengampu"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-modal-lepas-pengampu"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div x-on:click.outside="tutupModal('lepasPengampu')" class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[#E8E8EC] pb-3">
                <h3 id="judul-modal-lepas-pengampu" class="text-lg font-bold text-red-700">Lepas Dosen Pengampu</h3>
                <button type="button" x-on:click="tutupModal('lepasPengampu')" aria-label="Tutup dialog" class="cursor-pointer text-xl leading-none text-[#71717A] hover:text-[#111]">&times;</button>
            </div>

            <div class="mt-4 flex flex-col gap-3 text-sm text-[#2E2E2E]">
                <template x-if="formError.umum">
                    <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800" x-text="formError.umum"></div>
                </template>
                <p>
                    Lepas penugasan <strong x-text="targetLepasPengampu?.nama_dosen"></strong> dari kelas <strong x-text="targetLepasPengampu?.nama_kelas"></strong>?
                </p>
                <p class="text-xs text-[#6B6B72]">
                    Penugasan aktif akan dilepas sesuai aturan sistem (termasuk dampak terhadap daftar pengganti pada kelas tersebut).
                </p>
                <div class="mt-2 flex items-center justify-end gap-2.5 border-t border-[#E8E8EC] pt-4">
                    <button type="button" x-ref="fokusLepasBatal" x-on:click="tutupModal('lepasPengampu')" :disabled="submitting" class="cursor-pointer rounded-md border border-[#E4E4E7] bg-white px-4 py-2 text-sm font-medium text-[#2E2E2E] hover:bg-gray-50 disabled:opacity-50">
                        Batal
                    </button>
                    <button type="button" x-on:click="konfirmasiLepasPengampu()" :disabled="submitting" :aria-busy="submitting.toString()" class="cursor-pointer rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Memproses...' : 'Ya, Lepas Pengampu'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         MODAL 6: TAMBAH / UBAH DOSEN PENGGANTI
         ===================================================================== --}}
    <div
        x-show="modal.formPengganti"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-modal-pengganti"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div x-on:click.outside="tutupModal('formPengganti')" class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[#E8E8EC] pb-3">
                <div>
                    <h3 id="judul-modal-pengganti" class="text-lg font-bold text-[#0A0A0A]" x-text="formPengganti.mode === 'edit' ? 'Ubah Dosen Pengganti' : 'Tambah Dosen Pengganti'"></h3>
                    <p class="mt-0.5 text-xs text-[#6B6B72]" x-text="penugasanTerpilih() ? ('Kelas ' + penugasanTerpilih().nama_kelas + ' · Maksimal ' + paketTerpilih().jumlah_pertemuan + ' Pertemuan') : ''"></p>
                </div>
                <button type="button" x-on:click="tutupModal('formPengganti')" aria-label="Tutup dialog" class="cursor-pointer text-xl leading-none text-[#71717A] hover:text-[#111]">&times;</button>
            </div>

            <form x-on:submit.prevent="simpanPengganti()" class="mt-4 flex flex-col gap-4">
                <template x-if="formError.umum">
                    <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800" x-text="formError.umum"></div>
                </template>

                <div class="flex flex-col gap-1.5">
                    <label for="input-pengganti-dosen" class="text-sm font-medium text-[#0A0A0A]">Dosen Pengganti</label>
                    <div class="relative">
                        <select id="input-pengganti-dosen" x-ref="fokusPenggantiDosen" x-model="formPengganti.id_dosen" class="{{ $selectCls }}">
                            <option value="">-- Pilih Dosen Pengganti --</option>
                            <template x-for="d in opsi.dosen" :key="d.id_dosen">
                                <option
                                    :value="String(d.id_dosen)"
                                    x-text="d.nama_dosen + (penugasanTerpilih() && Number(d.id_dosen) === Number(penugasanTerpilih().id_dosen) ? ' (Pengampu Utama)' : '')"
                                ></option>
                            </template>
                        </select>
                        <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6l6 -6"/></svg>
                    </div>
                    <template x-if="formError.fields.id_dosen">
                        <p class="text-xs font-medium text-red-600" x-text="formError.fields.id_dosen[0]"></p>
                    </template>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="input-pengganti-mulai" class="text-sm font-medium text-[#0A0A0A]">Pertemuan Mulai</label>
                        <input
                            id="input-pengganti-mulai"
                            type="number"
                            min="1"
                            :max="paketTerpilih() ? paketTerpilih().jumlah_pertemuan : 65535"
                            x-model="formPengganti.pertemuan_mulai"
                            class="{{ $inputCls }}"
                        >
                        <template x-if="formError.fields.pertemuan_mulai">
                            <p class="text-xs font-medium text-red-600" x-text="formError.fields.pertemuan_mulai[0]"></p>
                        </template>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="input-pengganti-sampai" class="text-sm font-medium text-[#0A0A0A]">Pertemuan Sampai</label>
                        <input
                            id="input-pengganti-sampai"
                            type="number"
                            min="1"
                            :max="paketTerpilih() ? paketTerpilih().jumlah_pertemuan : 65535"
                            x-model="formPengganti.pertemuan_sampai"
                            class="{{ $inputCls }}"
                        >
                        <template x-if="formError.fields.pertemuan_sampai">
                            <p class="text-xs font-medium text-red-600" x-text="formError.fields.pertemuan_sampai[0]"></p>
                        </template>
                    </div>
                </div>

                <p class="text-xs text-[#6B6B72]">
                    Rentang awal dan akhir bersifat inklusif (boleh 1 pertemuan, misal 5 s.d. 5, atau seluruh semester 1 s.d. <span x-text="paketTerpilih() ? paketTerpilih().jumlah_pertemuan : 16"></span>).
                </p>

                <div class="mt-2 flex items-center justify-end gap-2.5 border-t border-[#E8E8EC] pt-4">
                    <button type="button" x-on:click="tutupModal('formPengganti')" :disabled="submitting" class="cursor-pointer rounded-md border border-[#E4E4E7] bg-white px-4 py-2 text-sm font-medium text-[#2E2E2E] hover:bg-gray-50 disabled:opacity-50">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" :aria-busy="submitting.toString()" class="cursor-pointer rounded-md bg-[#1F66E5] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1550BD] disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengganti'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- =====================================================================
         MODAL 7: KONFIRMASI HAPUS DOSEN PENGGANTI
         ===================================================================== --}}
    <div
        x-show="modal.hapusPengganti"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-modal-hapus-pengganti"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div x-on:click.outside="tutupModal('hapusPengganti')" class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[#E8E8EC] pb-3">
                <h3 id="judul-modal-hapus-pengganti" class="text-lg font-bold text-red-700">Hapus Dosen Pengganti</h3>
                <button type="button" x-on:click="tutupModal('hapusPengganti')" aria-label="Tutup dialog" class="cursor-pointer text-xl leading-none text-[#71717A] hover:text-[#111]">&times;</button>
            </div>

            <div class="mt-4 flex flex-col gap-3 text-sm text-[#2E2E2E]">
                <template x-if="formError.umum">
                    <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800" x-text="formError.umum"></div>
                </template>
                <p>
                    Hapus penugasan pengganti <strong x-text="targetHapusPengganti?.nama_dosen"></strong> (<span x-text="targetHapusPengganti ? formatRentangPertemuan(targetHapusPengganti) : ''"></span>)?
                </p>
                <p class="text-xs text-[#6B6B72]">
                    Rentang pertemuan tersebut akan kembali menjadi tanggung jawab pengampu utama kelas ini.
                </p>
                <div class="mt-2 flex items-center justify-end gap-2.5 border-t border-[#E8E8EC] pt-4">
                    <button type="button" x-ref="fokusHapusPenggantiBatal" x-on:click="tutupModal('hapusPengganti')" :disabled="submitting" class="cursor-pointer rounded-md border border-[#E4E4E7] bg-white px-4 py-2 text-sm font-medium text-[#2E2E2E] hover:bg-gray-50 disabled:opacity-50">
                        Batal
                    </button>
                    <button type="button" x-on:click="konfirmasiHapusPengganti()" :disabled="submitting" :aria-busy="submitting.toString()" class="cursor-pointer rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Menghapus...' : 'Ya, Hapus Pengganti'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script>
function penetapanPengajaranApp(cfg) {
    return {
        baseUrl: cfg.baseUrl,
        loginUrl: cfg.loginUrl,
        tabAktif: cfg.initial.tab || 'paket',
        versi: { opsi: 0, arsip: 0, detailArsip: 0, paket: 0, pengampu: 0, pengganti: 0 },
        penggantiError: '',
        submitting: false,
        elemenFokusSebelumModal: null,

        filter: {
            id_tahun_akademik: cfg.initial.id_tahun_akademik ? String(cfg.initial.id_tahun_akademik) : '',
            angkatan: cfg.initial.angkatan ? String(cfg.initial.angkatan) : '',
        },

        opsi: {
            periode: [],
            angkatan: [],
            mata_kuliah: [],
            kelas: [],
            dosen: [],
        },

        paketList: [],
        arsipList: [],
        galatArsip: '',
        galatDetail: '',
        detailArsip: null,
        aksiArsip: 'detail',
        selectedPaketId: '',
        pengampuList: [],
        selectedPenugasanId: '',
        penggantiList: [],

        loading: {
            opsi: false,
            paket: false,
            arsip: false,
            detailArsip: false,
            pengampu: false,
            pengganti: false,
        },

        notifikasi: {
            sukses: '',
            galat: '',
        },

        formError: {
            umum: '',
            fields: {},
        },

        modal: {
            tambahPaket: false,
            editPaket: false,
            arsipPaket: false,
            formPengampu: false,
            lepasPengampu: false,
            formPengganti: false,
            hapusPengganti: false,
        },

        formPaket: { id_mk: '', jumlah_pertemuan: 16 },
        formEditPaket: { id: null, label_mk: '', jumlah_pertemuan: 16 },
        targetArsipPaket: null,

        formPengampu: { mode: 'create', id_penugasan: null, id_enrollment_tingkat_kelas: '', id_dosen: '' },
        targetLepasPengampu: null,

        formPengganti: { mode: 'create', id_pengganti: null, id_dosen: '', pertemuan_mulai: 1, pertemuan_sampai: 1 },
        targetHapusPengganti: null,

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },

        async init() {
            await this.muatUlangSemua();
        },

        async requestJson(url, options = {}) {
            const metode = (options.method || 'GET').toUpperCase();
            const headers = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.csrfToken(),
                ...(options.headers || {}),
            };
            if (options.body !== undefined) {
                headers['Content-Type'] = 'application/json';
            }

            let resp;
            try {
                resp = await fetch(url, {
                    method: metode,
                    headers,
                    body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
                });
            } catch (e) {
                throw { status: 0, message: 'Koneksi ke server terputus. Periksa jaringan Anda lalu coba lagi.', errors: {} };
            }

            let json = {};
            try {
                json = await resp.json();
            } catch (e) {
                json = {};
            }

            if (resp.status === 401) {
                this.notifikasi.galat = 'Sesi login Anda telah berakhir. Mengalihkan ke halaman masuk...';
                setTimeout(() => { window.location.href = this.loginUrl; }, 1000);
                throw { status: 401, message: 'Sesi tidak sah.', errors: {} };
            }

            if (!resp.ok || json?.success !== true) {
                throw {
                    status: resp.status,
                    message: json?.message || (resp.status === 403
                        ? 'Anda tidak memiliki izin untuk melakukan tindakan ini.'
                        : resp.status === 404
                            ? 'Data tidak ditemukan atau sudah diarsipkan.'
                            : 'Terjadi kesalahan saat memproses permintaan.'),
                    errors: json?.errors || {},
                };
            }

            return json;
        },

        labelPeriodeAktif() {
            const p = this.opsi.periode.find(item => String(item.id_tahun_akademik) === String(this.filter.id_tahun_akademik));
            return p ? p.label : '-';
        },

        labelKonteksAktif() {
            const periode = this.labelPeriodeAktif();
            const angkatan = this.filter.angkatan ? 'Angkatan ' + this.filter.angkatan : '-';
            return periode + ' · ' + angkatan;
        },

        paketTerpilih() {
            return this.paketList.find(p => String(p.id) === String(this.selectedPaketId)) || null;
        },

        penugasanTerpilih() {
            return this.pengampuList.find(row => String(row.id) === String(this.selectedPenugasanId)) || null;
        },

        paketSudahAda(idMk) {
            return this.paketList.some(p => Number(p.id_mk) === Number(idMk));
        },

        barisKelasGabungan() {
            const hasil = this.opsi.kelas.map(k => {
                const penugasan = this.pengampuList.find(p => Number(p.id_enrollment_tingkat_kelas) === Number(k.id_enrollment_tingkat_kelas)) || null;
                return {
                    id_enrollment_tingkat_kelas: k.id_enrollment_tingkat_kelas,
                    nama_kelas: k.nama_kelas,
                    penugasan,
                };
            });

            this.pengampuList.forEach(p => {
                if (!hasil.some(r => Number(r.id_enrollment_tingkat_kelas) === Number(p.id_enrollment_tingkat_kelas))) {
                    hasil.push({
                        id_enrollment_tingkat_kelas: p.id_enrollment_tingkat_kelas,
                        nama_kelas: p.nama_kelas,
                        penugasan: p,
                    });
                }
            });

            return hasil;
        },

        formatRentangPertemuan(pg) {
            const mulai = Number(pg.pertemuan_mulai);
            const sampai = Number(pg.pertemuan_sampai);
            const total = Math.max(1, sampai - mulai + 1);
            if (mulai === sampai) {
                return `Pertemuan ${mulai} (1 pertemuan)`;
            }
            return `Pertemuan ${mulai} s.d. ${sampai} (${total} pertemuan)`;
        },

        sinkronUrl() {
            const params = new URLSearchParams();
            if (this.filter.id_tahun_akademik) params.set('id_tahun_akademik', this.filter.id_tahun_akademik);
            if (this.filter.angkatan) params.set('angkatan', this.filter.angkatan);
            if (this.tabAktif) params.set('tab', this.tabAktif);
            const qs = params.toString();
            history.replaceState(null, '', qs ? ('?' + qs) : location.pathname);
        },

        pilihTab(tab) {
            this.tabAktif = tab;
            this.sinkronUrl();
            if (tab === 'arsip' && !this.loading.opsi) return this.muatArsip();
        },

        waktuArsip(tanggal) {
            return new Date(tanggal.replace(' ', 'T') + 'Z').toLocaleString('id-ID', {
                dateStyle: 'long', timeStyle: 'short', timeZone: 'Asia/Jakarta',
            }) + ' WIB';
        },

        async muatArsip() {
            if (!this.filter.id_tahun_akademik || !this.filter.angkatan) return;
            const versi = ++this.versi.arsip;
            this.arsipList = [];
            this.galatArsip = '';
            this.loading.arsip = true;
            try {
                const res = await this.requestJson(this.baseUrl + '/arsip?' + new URLSearchParams(this.filter));
                if (versi === this.versi.arsip) this.arsipList = res.data;
            } catch (err) {
                if (versi === this.versi.arsip) this.galatArsip = err.message || 'Gagal memuat arsip.';
            } finally {
                if (versi === this.versi.arsip) this.loading.arsip = false;
            }
        },

        async bukaArsip(paket, aksi = 'detail') {
            const versi = ++this.versi.detailArsip;
            this.aksiArsip = aksi;
            this.detailArsip = null;
            this.galatDetail = '';
            this.loading.detailArsip = true;
            this.$refs.dialogArsip.showModal();
            try {
                const res = await this.requestJson(this.baseUrl + '/arsip/' + paket.id);
                if (versi === this.versi.detailArsip) this.detailArsip = res.data;
            } catch (err) {
                if (versi === this.versi.detailArsip) this.galatDetail = err.message || 'Detail tidak tersedia.';
            } finally {
                if (versi === this.versi.detailArsip) this.loading.detailArsip = false;
            }
        },

        async konfirmasiArsip() {
            if (!['pulih', 'hapus'].includes(this.aksiArsip) || !this.detailArsip || this.submitting) return;
            const hapus = this.aksiArsip === 'hapus';
            const url = this.baseUrl + '/arsip/' + this.detailArsip.id;
            this.submitting = true;
            this.galatDetail = '';
            this.notifikasi.sukses = '';
            this.notifikasi.galat = '';
            try {
                const res = hapus
                    ? await this.requestJson(url, { method: 'DELETE' })
                    : await this.requestJson(url + '/pulihkan', { method: 'PATCH' });
                this.$refs.dialogArsip.close();
                this.notifikasi.sukses = res.message || (hapus ? 'Paket dihapus permanen.' : 'Paket berhasil dipulihkan.');
                if (hapus) await this.muatArsip();
                else await Promise.all([this.muatPaket(), this.muatArsip()]);
            } catch (err) {
                this.galatDetail = err.message || (hapus ? 'Paket gagal dihapus.' : 'Paket gagal dipulihkan.');
            } finally {
                this.submitting = false;
            }
        },

        async muatOpsi() {
            const versi = ++this.versi.opsi;
            this.loading.opsi = true;
            try {
                const params = new URLSearchParams();
                if (this.filter.id_tahun_akademik) params.set('id_tahun_akademik', this.filter.id_tahun_akademik);
                if (this.filter.angkatan) params.set('angkatan', this.filter.angkatan);
                const qs = params.toString();

                const res = await this.requestJson(this.baseUrl + '/opsi' + (qs ? '?' + qs : ''));
                if (versi !== this.versi.opsi) return false;
                const data = res.data || {};
                this.opsi.periode = Array.isArray(data.periode) ? data.periode : [];
                this.opsi.angkatan = Array.isArray(data.angkatan) ? data.angkatan : [];
                this.opsi.id_kurikulum = data.id_kurikulum;
                this.opsi.mata_kuliah = Array.isArray(data.mata_kuliah) ? data.mata_kuliah : [];
                this.opsi.kelas = Array.isArray(data.kelas) ? data.kelas : [];
                this.opsi.dosen = Array.isArray(data.dosen) ? data.dosen : [];

                let perluMuatOpsiUlang = false;
                if (!this.opsi.periode.some(p => String(p.id_tahun_akademik) === String(this.filter.id_tahun_akademik))) {
                    this.filter.id_tahun_akademik = this.opsi.periode.length ? String(this.opsi.periode[0].id_tahun_akademik) : '';
                    perluMuatOpsiUlang = true;
                }
                if (!this.opsi.angkatan.some(a => String(a) === String(this.filter.angkatan))) {
                    this.filter.angkatan = this.opsi.angkatan.length ? String(this.opsi.angkatan[0]) : '';
                    perluMuatOpsiUlang = true;
                }

                if (perluMuatOpsiUlang && this.filter.id_tahun_akademik && this.filter.angkatan) {
                    const p2 = new URLSearchParams({
                        id_tahun_akademik: this.filter.id_tahun_akademik,
                        angkatan: this.filter.angkatan,
                    });
                    const res2 = await this.requestJson(this.baseUrl + '/opsi?' + p2.toString());
                    if (versi !== this.versi.opsi) return false;
                    const d2 = res2.data || {};
                    this.opsi.id_kurikulum = d2.id_kurikulum;
                    this.opsi.mata_kuliah = Array.isArray(d2.mata_kuliah) ? d2.mata_kuliah : [];
                    this.opsi.kelas = Array.isArray(d2.kelas) ? d2.kelas : [];
                    this.opsi.dosen = Array.isArray(d2.dosen) ? d2.dosen : [];
                }
                return true;
            } catch (err) {
                if (versi !== this.versi.opsi) return false;
                this.opsi.id_kurikulum = undefined;
                this.opsi.mata_kuliah = [];
                this.opsi.kelas = [];
                this.opsi.dosen = [];
                if (err.status !== 401) this.notifikasi.galat = err.message || 'Gagal memuat opsi filter.';
                return false;
            } finally {
                if (versi === this.versi.opsi) this.loading.opsi = false;
            }
        },

        // Batalkan hasil permintaan lama, termasuk ketika pilihan kembali ke ID semula.
        resetPengganti() {
            this.versi.pengganti++;
            this.loading.pengganti = false;
            this.selectedPenugasanId = '';
            this.penggantiList = [];
            this.penggantiError = '';
        },

        resetPengampu() {
            this.versi.pengampu++;
            this.loading.pengampu = false;
            this.pengampuList = [];
            this.resetPengganti();
        },

        async ubahFilterKonteks() {
            this.selectedPaketId = '';
            await this.muatUlangSemua();
        },

        async muatUlangSemua() {
            const pilihan = this.selectedPaketId;
            this.versi.arsip++;
            this.arsipList = [];
            this.loading.arsip = false;
            this.galatArsip = '';
            this.versi.paket++;
            this.loading.paket = false;
            this.paketList = [];
            this.selectedPaketId = '';
            this.resetPengampu();
            this.notifikasi.galat = '';
            this.notifikasi.sukses = '';
            if (!await this.muatOpsi()) return;
            this.sinkronUrl();
            if (!this.filter.id_tahun_akademik || !this.filter.angkatan) return;
            if (this.tabAktif === 'arsip') await this.muatArsip();
            if (await this.muatPaket() && pilihan && this.paketList.some(p => String(p.id) === pilihan)) {
                this.selectedPaketId = pilihan;
                await this.muatPengampu();
            }
        },

        async muatPaket() {
            const versi = ++this.versi.paket;
            this.loading.paket = true;
            try {
                const params = new URLSearchParams(this.filter);
                const res = await this.requestJson(this.baseUrl + '/paket?' + params.toString());
                if (versi !== this.versi.paket) return false;
                this.paketList = Array.isArray(res.data) ? res.data : [];
                if (!this.paketTerpilih()) {
                    this.selectedPaketId = '';
                    this.resetPengampu();
                }
                return true;
            } catch (err) {
                if (versi !== this.versi.paket) return false;
                this.paketList = [];
                this.selectedPaketId = '';
                this.resetPengampu();
                if (err.status !== 401) this.notifikasi.galat = err.message || 'Gagal memuat daftar paket mata kuliah.';
                return false;
            } finally {
                if (versi === this.versi.paket) this.loading.paket = false;
            }
        },

        async bukaPengampuUntukPaket(idPaket) {
            this.selectedPaketId = String(idPaket);
            this.pilihTab('pengampu');
            await this.ubahPaketTerpilih();
        },

        async ubahPaketTerpilih() {
            this.resetPengampu();
            if (this.selectedPaketId) await this.muatPengampu();
        },

        async muatPengampu() {
            if (!this.selectedPaketId) return;
            const pilihan = this.selectedPenugasanId;
            this.resetPengampu();
            const versi = this.versi.pengampu;
            this.loading.pengampu = true;
            try {
                const res = await this.requestJson(this.baseUrl + '/pengampu?id_paket=' + encodeURIComponent(this.selectedPaketId));
                if (versi !== this.versi.pengampu) return;
                this.pengampuList = Array.isArray(res.data) ? res.data : [];
                const kelas = this.pengampuList.find(p => String(p.id) === pilihan);
                if (kelas) await this.pilihPenugasanUntukPengganti(kelas.id);
            } catch (err) {
                if (versi !== this.versi.pengampu) return;
                this.selectedPaketId = '';
                if (err.status !== 401) this.notifikasi.galat = err.message || 'Gagal memuat daftar pengampu kelas.';
                if (err.status === 404) await this.muatPaket();
            } finally {
                if (versi === this.versi.pengampu) this.loading.pengampu = false;
            }
        },

        async pilihPenugasanUntukPengganti(idPenugasan) {
            this.selectedPenugasanId = String(idPenugasan);
            await this.muatPengganti();
        },

        async muatPengganti() {
            if (!this.selectedPenugasanId) return;
            const versi = ++this.versi.pengganti;
            this.penggantiList = [];
            this.loading.pengganti = true;
            this.penggantiError = '';
            try {
                const res = await this.requestJson(this.baseUrl + '/pengampu/' + encodeURIComponent(this.selectedPenugasanId) + '/pengganti');
                if (versi !== this.versi.pengganti) return;
                this.penggantiList = Array.isArray(res.data) ? res.data : [];
            } catch (err) {
                if (versi !== this.versi.pengganti) return;
                if (err.status === 404) {
                    this.notifikasi.galat = err.message;
                    this.resetPengganti();
                } else if (err.status !== 401) {
                    this.penggantiError = err.message || 'Gagal memuat daftar dosen pengganti.';
                }
            } finally {
                if (versi === this.versi.pengganti) this.loading.pengganti = false;
            }
        },

        resetFormError() {
            this.formError = { umum: '', fields: {} };
        },

        bukaModal(namaModal, fokusRef = null) {
            this.elemenFokusSebelumModal = document.activeElement;
            this.resetFormError();
            this.modal[namaModal] = true;
            if (fokusRef) {
                this.$nextTick(() => this.$refs[fokusRef]?.focus());
            }
        },

        tutupModal(namaModal) {
            if (this.submitting) return;
            this.modal[namaModal] = false;
            this.resetFormError();
            if (this.elemenFokusSebelumModal && typeof this.elemenFokusSebelumModal.focus === 'function') {
                this.$nextTick(() => this.elemenFokusSebelumModal.focus());
            }
        },

        tutupSemuaModal() {
            if (this.submitting) return;
            Object.keys(this.modal).forEach(k => { this.modal[k] = false; });
            this.resetFormError();
        },

        tanganiErrorForm(err) {
            this.formError.umum = err.message || 'Terjadi kesalahan.';
            this.formError.fields = err.errors || {};
        },

        // --- CRUD PAKET ---
        bukaModalTambahPaket() {
            this.formPaket = { id_mk: '', jumlah_pertemuan: 16 };
            this.bukaModal('tambahPaket', 'fokusTambahPaket');
        },

        async simpanTambahPaket() {
            if (this.submitting) return;
            this.submitting = true;
            this.resetFormError();
            try {
                const res = await this.requestJson(this.baseUrl + '/paket', {
                    method: 'POST',
                    body: {
                        id_tahun_akademik: Number(this.filter.id_tahun_akademik),
                        angkatan: Number(this.filter.angkatan),
                        id_mk: this.formPaket.id_mk ? Number(this.formPaket.id_mk) : null,
                        jumlah_pertemuan: this.formPaket.jumlah_pertemuan ? Number(this.formPaket.jumlah_pertemuan) : null,
                    },
                });
                this.submitting = false;
                this.tutupModal('tambahPaket');
                this.notifikasi.sukses = res.message || 'Paket mata kuliah berhasil ditambahkan.';
                await this.muatPaket();
            } catch (err) {
                this.submitting = false;
                if (err.status !== 401) {
                    this.tanganiErrorForm(err);
                }
            }
        },

        bukaModalEditPaket(paket) {
            this.formEditPaket = {
                id: paket.id,
                label_mk: `${paket.kode_mk} — ${paket.nama_mk}`,
                jumlah_pertemuan: paket.jumlah_pertemuan,
            };
            this.bukaModal('editPaket', 'fokusEditPaket');
        },

        async simpanEditPaket() {
            if (this.submitting || !this.formEditPaket.id) return;
            this.submitting = true;
            this.resetFormError();
            try {
                const res = await this.requestJson(this.baseUrl + '/paket/' + encodeURIComponent(this.formEditPaket.id), {
                    method: 'PATCH',
                    body: {
                        jumlah_pertemuan: this.formEditPaket.jumlah_pertemuan ? Number(this.formEditPaket.jumlah_pertemuan) : null,
                    },
                });
                this.submitting = false;
                this.tutupModal('editPaket');
                this.notifikasi.sukses = res.message || 'Jumlah pertemuan paket berhasil diperbarui.';
                await this.muatPaket();
            } catch (err) {
                this.submitting = false;
                if (err.status === 404) {
                    this.tutupModal('editPaket');
                    this.notifikasi.galat = err.message;
                    await this.muatPaket();
                } else if (err.status !== 401) {
                    this.tanganiErrorForm(err);
                }
            }
        },

        bukaModalArsipPaket(paket) {
            this.targetArsipPaket = paket;
            this.bukaModal('arsipPaket', 'fokusArsipBatal');
        },

        async konfirmasiArsipPaket() {
            if (this.submitting || !this.targetArsipPaket) return;
            const idArsip = this.targetArsipPaket.id;
            this.submitting = true;
            this.resetFormError();
            try {
                const res = await this.requestJson(this.baseUrl + '/paket/' + encodeURIComponent(idArsip), {
                    method: 'DELETE',
                });
                this.submitting = false;
                this.tutupModal('arsipPaket');
                this.notifikasi.sukses = res.message || 'Paket mata kuliah berhasil diarsipkan.';

                if (String(this.selectedPaketId) === String(idArsip)) {
                    this.selectedPaketId = '';
                    this.resetPengampu();
                }
                await this.muatPaket();
            } catch (err) {
                this.submitting = false;
                if (err.status === 404) {
                    this.tutupModal('arsipPaket');
                    this.notifikasi.galat = err.message;
                    await this.muatPaket();
                } else if (err.status !== 401) {
                    this.tanganiErrorForm(err);
                }
            }
        },

        // --- CRUD PENGAMPU ---
        kelasTersedia() {
            const terisi = new Set(this.pengampuList.map(p => String(p.id_enrollment_tingkat_kelas)));
            return this.opsi.kelas.filter(k => !terisi.has(String(k.id_enrollment_tingkat_kelas)));
        },

        kelasFormPengampu() {
            if (this.formPengampu.mode !== 'edit') return this.kelasTersedia();
            return this.pengampuList.filter(p => String(p.id) === String(this.formPengampu.id_penugasan));
        },

        bukaModalPengampuPaket() {
            const paket = this.paketTerpilih();
            if (!paket || this.loading.pengampu || this.submitting) return;
            this.formPengampu = {
                mode: 'paket', id_dosen: String(paket.id_dosen_utama || ''), id_enrollment_tingkat_kelas: '',
            };
            this.bukaModal('formPengampu', 'fokusPengampuDosen');
        },

        async simpanPengampuPaket(id, dosen) {
            this.submitting = true;
            try {
                const res = await this.requestJson(this.baseUrl + '/paket/' + id + '/pengampu', {
                    method: 'PATCH', body: { id_dosen: dosen || null },
                });
                if (!dosen || Number(res.data?.id) !== id || Number(res.data?.id_dosen_utama) !== dosen) {
                    throw new Error('Penyimpanan belum terkonfirmasi. Muat ulang halaman untuk memeriksa pengampu.');
                }
                this.paketList = this.paketList.map(p => Number(p.id) === id ? res.data : p);
                this.submitting = false;
                this.tutupModal('formPengampu');
                this.notifikasi.sukses = 'Pengampu paket berhasil disimpan.';
                await this.muatPengampu();
            } catch (err) {
                this.tanganiErrorForm(err);
            } finally {
                this.submitting = false;
            }
        },

        bukaModalTambahPengampu(idKelas = '') {
            const tersedia = this.kelasTersedia();
            if (this.loading.pengampu || !tersedia.length) return;
            if (idKelas && !tersedia.some(k => String(k.id_enrollment_tingkat_kelas) === String(idKelas))) return;
            this.formPengampu = {
                mode: 'create',
                id_penugasan: null,
                id_enrollment_tingkat_kelas: idKelas ? String(idKelas) : '',
                id_dosen: '',
            };
            this.bukaModal('formPengampu', idKelas ? 'fokusPengampuDosen' : 'fokusPengampuKelas');
        },

        bukaModalEditPengampu(penugasan) {
            this.formPengampu = {
                mode: 'edit',
                id_penugasan: penugasan.id,
                id_enrollment_tingkat_kelas: String(penugasan.id_enrollment_tingkat_kelas),
                id_dosen: String(penugasan.id_dosen),
            };
            this.bukaModal('formPengampu', 'fokusPengampuDosen');
        },

        async simpanPengampu() {
            if (this.submitting || this.loading.pengampu) return;
            const form = this.formPengampu;
            const edit = form.mode === 'edit';
            const paket = Number(this.selectedPaketId);
            const kelas = Number(form.id_enrollment_tingkat_kelas);
            const dosen = Number(form.id_dosen);
            this.resetFormError();
            this.notifikasi.sukses = '';
            this.notifikasi.galat = '';
            if (form.mode === 'paket') return this.simpanPengampuPaket(paket, dosen);
            if (!this.kelasFormPengampu().some(k => Number(k.id_enrollment_tingkat_kelas) === kelas)) {
                this.formError.fields.id_enrollment_tingkat_kelas = ['Pilih kelas yang masih tersedia.'];
                return;
            }

            const url = this.baseUrl + '/pengampu';
            const sesuai = p => p?.id && Number(p.id_paket) === paket
                && Number(p.id_enrollment_tingkat_kelas) === kelas && Number(p.id_dosen) === dosen
                && (!edit || Number(p.id) === Number(form.id_penugasan));
            let hasil;
            this.submitting = true;
            try {
                const res = await this.requestJson(edit ? url + '/' + form.id_penugasan : url, {
                    method: edit ? 'PATCH' : 'POST',
                    body: edit ? { id_dosen: dosen || null } : {
                        id_paket: paket, id_enrollment_tingkat_kelas: kelas, id_dosen: dosen || null,
                    },
                });
                if (!sesuai(res.data)) throw { status: 502 };
                hasil = res.data;
            } catch (err) {
                if (err.status === 404) {
                    this.submitting = false;
                    this.tutupModal('formPengampu');
                    this.notifikasi.galat = err.message;
                    await this.muatPengampu();
                    return;
                }
                if (err.status !== 0 && err.status < 500 && (edit || err.status !== 409)) {
                    if (err.status !== 401) this.tanganiErrorForm(err);
                    return;
                }

                // Respons bisa terputus setelah transaksi selesai. Konfirmasi tanpa mengulang mutasi.
                let daftar;
                try {
                    daftar = (await this.requestJson(url + '?id_paket=' + paket)).data;
                } catch (cek) {
                    if (cek.status === 401) return;
                }
                if (Array.isArray(daftar)) {
                    hasil = daftar.find(sesuai);
                    this.pengampuList = daftar;
                    if (!this.penugasanTerpilih()) this.resetPengganti();
                    if (!hasil && !edit && daftar.some(p => Number(p.id_enrollment_tingkat_kelas) === kelas)) {
                        this.submitting = false;
                        this.tutupModal('formPengampu');
                        this.notifikasi.galat = 'Kelas sudah memiliki pengampu lain. Gunakan Ubah untuk mengganti dosen.';
                        return;
                    }
                }
                if (!hasil) {
                    this.formError.umum = err.status === 409 ? err.message
                        : 'Status penyimpanan belum terkonfirmasi. Muat ulang daftar pengampu sebelum mencoba lagi.';
                    return;
                }
            } finally {
                this.submitting = false;
            }

            this.pengampuList = [...this.pengampuList.filter(p => Number(p.id_enrollment_tingkat_kelas) !== kelas), hasil];
            this.tutupModal('formPengampu');
            this.notifikasi.sukses = 'Pengampu kelas ' + hasil.nama_kelas + ' sudah tersimpan: ' + hasil.nama_dosen + '.';
            // Muat data pengganti secara terpisah saat pengguna memilih Kelola Pengganti.
            this.resetPengganti();
        },

        bukaModalLepasPengampu(penugasan) {
            this.targetLepasPengampu = penugasan;
            this.bukaModal('lepasPengampu', 'fokusLepasBatal');
        },

        async konfirmasiLepasPengampu() {
            if (this.submitting || !this.targetLepasPengampu) return;
            const idTarget = this.targetLepasPengampu.id;
            this.submitting = true;
            this.resetFormError();
            try {
                const res = await this.requestJson(this.baseUrl + '/pengampu/' + encodeURIComponent(idTarget), {
                    method: 'DELETE',
                });
                this.submitting = false;
                this.tutupModal('lepasPengampu');
                this.notifikasi.sukses = res.message || 'Dosen pengampu berhasil dilepas.';
                if (String(this.selectedPenugasanId) === String(idTarget)) {
                    this.resetPengganti();
                }
                await this.muatPengampu();
            } catch (err) {
                this.submitting = false;
                if (err.status === 404) {
                    this.tutupModal('lepasPengampu');
                    this.notifikasi.galat = err.message;
                    await this.muatPengampu();
                } else if (err.status !== 401) {
                    this.tanganiErrorForm(err);
                }
            }
        },

        // --- CRUD PENGGANTI ---
        bukaModalTambahPengganti() {
            this.formPengganti = {
                mode: 'create',
                id_pengganti: null,
                id_dosen: '',
                pertemuan_mulai: 1,
                pertemuan_sampai: 1,
            };
            this.bukaModal('formPengganti', 'fokusPenggantiDosen');
        },

        bukaModalEditPengganti(pg) {
            this.formPengganti = {
                mode: 'edit',
                id_pengganti: pg.id,
                id_dosen: String(pg.id_dosen),
                pertemuan_mulai: pg.pertemuan_mulai,
                pertemuan_sampai: pg.pertemuan_sampai,
            };
            this.bukaModal('formPengganti', 'fokusPenggantiDosen');
        },

        async simpanPengganti() {
            if (this.submitting || !this.selectedPenugasanId) return;
            this.submitting = true;
            this.resetFormError();
            const basePengganti = this.baseUrl + '/pengampu/' + encodeURIComponent(this.selectedPenugasanId) + '/pengganti';
            const payload = {
                id_dosen: this.formPengganti.id_dosen ? Number(this.formPengganti.id_dosen) : null,
                pertemuan_mulai: this.formPengganti.pertemuan_mulai !== '' ? Number(this.formPengganti.pertemuan_mulai) : null,
                pertemuan_sampai: this.formPengganti.pertemuan_sampai !== '' ? Number(this.formPengganti.pertemuan_sampai) : null,
            };

            try {
                let res;
                if (this.formPengganti.mode === 'edit') {
                    res = await this.requestJson(basePengganti + '/' + encodeURIComponent(this.formPengganti.id_pengganti), {
                        method: 'PATCH',
                        body: payload,
                    });
                } else {
                    res = await this.requestJson(basePengganti, {
                        method: 'POST',
                        body: payload,
                    });
                }
                this.submitting = false;
                this.tutupModal('formPengganti');
                this.notifikasi.sukses = res.message || 'Data dosen pengganti berhasil disimpan.';
                await this.muatPengganti();
            } catch (err) {
                this.submitting = false;
                if (err.status === 404) {
                    this.tutupModal('formPengganti');
                    this.notifikasi.galat = err.message;
                    await this.muatPengampu();
                } else if (err.status !== 401) {
                    this.tanganiErrorForm(err);
                }
            }
        },

        bukaModalHapusPengganti(pg) {
            this.targetHapusPengganti = pg;
            this.bukaModal('hapusPengganti', 'fokusHapusPenggantiBatal');
        },

        async konfirmasiHapusPengganti() {
            if (this.submitting || !this.selectedPenugasanId || !this.targetHapusPengganti) return;
            this.submitting = true;
            this.resetFormError();
            try {
                const url = this.baseUrl + '/pengampu/' + encodeURIComponent(this.selectedPenugasanId) + '/pengganti/' + encodeURIComponent(this.targetHapusPengganti.id);
                const res = await this.requestJson(url, { method: 'DELETE' });
                this.submitting = false;
                this.tutupModal('hapusPengganti');
                this.notifikasi.sukses = res.message || 'Dosen pengganti berhasil dihapus.';
                await this.muatPengganti();
            } catch (err) {
                this.submitting = false;
                if (err.status === 404) {
                    this.tutupModal('hapusPengganti');
                    this.notifikasi.galat = err.message;
                    await this.muatPengampu();
                } else if (err.status !== 401) {
                    this.tanganiErrorForm(err);
                }
            }
        },
    };
}
</script>
@endpush
