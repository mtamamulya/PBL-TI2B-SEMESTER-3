{{--
    resources/views/kaprodi/dashboard.blade.php
    Tabel "Kegiatan Menunggu Validasi" memakai DataTables 2.x: tanpa paginasi, hanya 5 kegiatan terbaru (urut Tanggal Diajukan).
--}}
@extends('layouts.kaprodi')

@section('title', 'Dashboard')

@php
    /* ==================== HITUNGAN GRAFIK ==================== */
    $axisMax    = max(20, (int) ceil(max($kegiatanPerTahun) / 20) * 20);
    $axisLabels = array_map(fn ($i) => (int) ($axisMax * $i / 4), [4, 3, 2, 1, 0]);

    $years = [];
    foreach ($kegiatanPerTahun as $tahun => $jumlah) {
        $years[] = ['y' => (string) $tahun, 'v' => $jumlah, 'ratio' => round($jumlah / $axisMax, 4)];
    }

    $cardShadow = 'shadow-[1px_0_3px_rgba(0,0,0,0.02),5px_2px_6px_rgba(0,0,0,0.02),12px_4px_8px_rgba(0,0,0,0.01)]';
@endphp

@section('content')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
<style>
    /* ---------- Kotak tabel Menunggu Validasi ---------- */
    #validasi-wrap .dt-layout-row { margin: 0; }
    #validasi-wrap .dt-layout-row.dt-layout-table {
        border: 1px solid rgb(0 0 47 / .15);
        border-radius: 6px;
        overflow: hidden;
        background: #fff;
    }
    #validasi-wrap .dt-layout-table .dt-layout-cell { width: 100%; padding: 0; overflow-x: auto; }

    #tabelValidasi { width: 100%; min-width: 500px; table-layout: fixed; border-collapse: collapse; margin: 0 !important; font-size: 13px; color: #1C2024; }
    @media (min-width: 640px) {
        #tabelValidasi { min-width: 640px; font-size: 14px; }
    }

    /* Lebar kolom (total 100%): Nama Kegiatan 38, Nama Dosen 26, Tanggal Diajukan 24, Aksi 12 */
    #tabelValidasi.dataTable > thead > tr > th:nth-child(1) { width: 38%; }
    #tabelValidasi.dataTable > thead > tr > th:nth-child(2) { width: 26%; }
    #tabelValidasi.dataTable > thead > tr > th:nth-child(3) { width: 24%; }
    #tabelValidasi.dataTable > thead > tr > th:nth-child(4) { width: 12%; }

    #tabelValidasi.dataTable > thead > tr > th {
        padding: 8px; font-weight: 510; text-align: left;
        background: #F9F9FC;
        border-bottom: 1px solid rgb(0 0 47 / .15);
    }
    #tabelValidasi.dataTable > tbody > tr > td {
        padding: 8px; text-align: left;
        border-top: 1px solid rgb(0 0 47 / .15);
        box-shadow: none;
    }
    #tabelValidasi.dataTable > tbody > tr:first-child > td { border-top: 0; }
    #tabelValidasi.dataTable > tbody > tr > td.truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    #tabelValidasi.dataTable > tbody > tr > td.dt-empty { padding: 20px; text-align: center; color: #80838D; }

    #tabelValidasi.dataTable > thead > tr > th:first-child,
    #tabelValidasi.dataTable > tbody > tr > td:first-child:not(.dt-empty) { padding-left: 14px; }
    @media (min-width: 640px) {
        #tabelValidasi.dataTable > thead > tr > th:first-child,
        #tabelValidasi.dataTable > tbody > tr > td:first-child:not(.dt-empty) { padding-left: 20px; }
    }
</style>

<main class="p-3 sm:p-6">
    <div class="flex flex-col gap-3.5 sm:gap-5">

        {{-- ===================== JUDUL + KARTU STATISTIK ===================== --}}
        <div class="flex flex-col gap-3.5 sm:gap-8">
            <div class="flex flex-col gap-0.5 sm:gap-2">
                <h1 class="text-xl font-bold leading-tight tracking-[-0.2px] sm:text-[32px] sm:leading-[38px]">Dashboard</h1>
                <p class="text-xs font-medium leading-normal tracking-[-0.15px] text-[#A8A8A8] sm:text-2xl sm:leading-[30px]">Ringkasan data dosen dan kegiatan</p>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:gap-6 xl:grid-cols-4">
                @foreach ($stats as $s)
                    <div class="group relative flex h-[96px] flex-col justify-between rounded-lg bg-[#E4EDFB] p-2.5 transition-shadow sm:h-[164px] sm:gap-[18px] sm:px-3 sm:pb-6 sm:pt-4 {{ ($s['url'] ?? false) ? 'hover:shadow-md' : '' }} {{ $cardShadow }}">
                        <div class="flex items-start justify-between gap-1.5 sm:items-center sm:gap-2.5">
                            <span class="line-clamp-2 flex-1 text-xs font-medium leading-snug sm:line-clamp-none sm:text-xl sm:leading-6">{{ $s['label'] }}</span>
                            @if ($s['url'] ?? false)
                                <a href="{{ $s['url'] }}" aria-label="Buka {{ $s['label'] }}" class="flex size-5 shrink-0 items-center justify-center rounded-full border border-[#0A0A0A] transition-colors group-hover:bg-[#0A0A0A] group-hover:text-white sm:size-6 after:absolute after:inset-0 after:rounded-lg after:content-['']">
                                    <svg class="size-2.5 sm:size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 7l-10 10" /><path d="M8 7l9 0l0 9" /></svg>
                                </a>
                            @else
                                <span class="flex size-5 shrink-0 items-center justify-center rounded-full border border-[#0A0A0A] opacity-40 sm:size-6">
                                    <svg class="size-2.5 sm:size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 7l-10 10" /><path d="M8 7l9 0l0 9" /></svg>
                                </span>
                            @endif
                        </div>
                        <div @class([
                            'flex items-end text-2xl font-bold leading-none tracking-[-0.4px] sm:flex-1 sm:text-5xl sm:leading-[58px]',
                            'text-[#FF3F3F]' => $s['red'] ?? false,
                        ])>{{ $s['value'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ===================== GRAFIK KEGIATAN PER TAHUN ===================== --}}
        <div class="flex flex-col gap-4 rounded-lg bg-white px-3 pb-4 pt-3 sm:gap-8 sm:px-4 sm:pb-6 sm:pt-4 {{ $cardShadow }}">
            <h2 class="text-base font-medium leading-5 sm:text-xl sm:leading-6">Kegiatan Per Tahun</h2>

            <div class="flex h-[200px] gap-1.5 text-[11px] font-medium text-[#2E2E2E] sm:h-[340px] sm:gap-2 sm:text-xs">
                {{-- Angka sumbu Y --}}
                <div class="flex w-4 flex-col justify-between pb-6 text-center sm:w-5 sm:pb-7">
                    @foreach ($axisLabels as $n)
                        <span class="leading-4">{{ $n }}</span>
                    @endforeach
                </div>

                <div class="relative flex-1 overflow-hidden">
                    {{-- Garis bantu --}}
                    <div class="absolute inset-x-0 bottom-6 top-2 flex flex-col justify-between sm:bottom-7">
                        @for ($i = 0; $i < 5; $i++)
                            <div class="h-px bg-[#0A0A0A]/[0.06]"></div>
                        @endfor
                    </div>

                    {{-- Batang --}}
                    <div class="absolute inset-x-0 bottom-0 top-2 flex items-end justify-around gap-2 overflow-x-auto pb-6 scrollbar-hide sm:pb-7" id="chart-wrapper">
                        @foreach ($years as $d)
                            <div class="bar-item group relative flex h-full w-8 shrink-0 cursor-pointer flex-col items-center justify-end gap-2 transition-opacity duration-300 sm:w-12">
                                <span class="absolute -top-1 z-10 hidden whitespace-nowrap rounded-[3px] bg-white px-1 py-0.5 text-[11px] font-normal shadow-md group-hover:block sm:text-xs"
                                      style="bottom: calc({{ $d['ratio'] * 100 }}% * 0.92 + 28px); top: auto">
                                    {{ $d['v'] }} Kegiatan
                                </span>
                                <div class="w-full rounded-t-sm bg-[#226CFF] transition-colors group-hover:bg-[#1A5AE0]" style="height: calc(100% * {{ $d['ratio'] }})"></div>
                                <span class="absolute -bottom-6 leading-4 group-hover:font-semibold sm:-bottom-7">{{ $d['y'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ===================== TABEL MENUNGGU VALIDASI ===================== --}}
        <div class="flex flex-col gap-3.5 rounded-lg bg-white px-3 pb-4 pt-3 sm:gap-8 sm:px-4 sm:pb-6 sm:pt-4 {{ $cardShadow }}">
            <div class="flex items-center justify-between gap-2">
                <h2 class="min-w-0 flex-1 text-base font-medium leading-snug sm:text-xl sm:leading-6">Kegiatan Menunggu Validasi</h2>
                <a href="{{ route('kaprodi.pengajuan') }}" class="shrink-0 whitespace-nowrap rounded-md px-2 py-1 text-xs font-medium text-[#226CFF] sm:px-4 sm:py-1.5 sm:text-base">Lihat semua</a>
            </div>

            <div id="validasi-wrap">
                <table id="tabelValidasi">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan</th>
                            <th>Nama Dosen</th>
                            <th>Tanggal Diajukan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>

    </div>
</main>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script>
(function () {
    const chartBars = document.querySelectorAll('.bar-item');
    chartBars.forEach(bar => {
        bar.addEventListener('mouseenter', () => {
            chartBars.forEach(b => {
                if (b !== bar) b.style.opacity = '0.3';
            });
        });
        bar.addEventListener('mouseleave', () => {
            chartBars.forEach(b => b.style.opacity = '1');
        });
    });

    var data = @json($rows);
    var JUMLAH_TAMPIL = 5;

    var TXT = DataTable.render.text();

    var BULAN = { jan: 1, feb: 2, mar: 3, apr: 4, mei: 5, may: 5, jun: 6, jul: 7, agu: 8, aug: 8, ags: 8, sep: 9, okt: 10, oct: 10, nov: 11, des: 12, dec: 12 };
    function tglKeAngka(r) {
        if (r.raw_date) { var t = new Date(r.raw_date).getTime(); if (!isNaN(t)) return t; }
        var m = String(r.tanggal || '').toLowerCase().match(/(\d{1,2})\s+([a-z]+)\.?\s+(\d{4})/);
        if (m && BULAN[m[2].slice(0, 3)]) return Date.UTC(+m[3], BULAN[m[2].slice(0, 3)] - 1, +m[1]);
        return 0;
    }

    var terbaru = data
        .map(function (r, i) { return { r: r, i: i, t: tglKeAngka(r) }; })
        .sort(function (a, b) { return (b.t - a.t) || (a.i - b.i); })
        .slice(0, JUMLAH_TAMPIL)
        .map(function (x) { return x.r; });

    var I_EDIT = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>';

    new DataTable('#tabelValidasi', {
        data: terbaru,
        autoWidth: false,
        paging: false,
        searching: false,
        info: false,
        ordering: false,
        columns: [
            { data: 'kegiatan', render: TXT, className: 'truncate' },
            { data: 'dosen',    render: TXT, className: 'truncate' },
            { data: 'tanggal',  render: TXT, className: 'truncate' },
            {
                data: null,
                render: function () {
                    return '<button type="button" title="Tinjau kegiatan" aria-label="Tinjau kegiatan" class="flex size-7 cursor-pointer items-center justify-center rounded-md bg-[#FBE5CB] text-[#FFAA49] hover:bg-[#F8D9B5] sm:size-8">' + I_EDIT + '</button>';
                }
            }
        ],
        createdRow: function (tr, r) {
            var td = tr.children;
            td[0].title = r.kegiatan || '';
            td[1].title = r.dosen || '';
            td[2].title = r.tanggal || '';
        },
        layout: { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null },
        language: {
            emptyTable: 'Tidak ada kegiatan yang menunggu validasi.',
            zeroRecords: 'Tidak ada kegiatan yang menunggu validasi.'
        }
    });
})();
</script>
@endpush