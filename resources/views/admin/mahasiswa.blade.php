{{--
    resources/views/admin/mahasiswa.blade.php
    Daftar mahasiswa: cari, filter tingkat & status, paginasi.
    Data dikirim oleh AdminMahasiswaController@index via ApiClient.
--}}
@extends('layouts.admin')

@section('title', 'Data Mahasiswa')

@php
    $statusOpsi = $statusAkad ?? ['Aktif', 'Cuti', 'Drop Out', 'Skripsi/TA', 'Lulus', 'Meninggal Dunia'];
@endphp

@section('content')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
<style>
    #tabel-wrap .dt-layout-row { margin: 0; }
    #tabel-wrap .dt-layout-row.dt-layout-table {
        border: 1px solid rgb(0 0 47 / .15);
        border-radius: 6px;
        overflow: hidden;
        background: #fff;
    }
    #tabel-wrap .dt-layout-table .dt-layout-cell { width: 100%; padding: 0; overflow-x: auto; }

    #tabel { width: 100%; min-width: 880px; table-layout: fixed; border-collapse: collapse; margin: 0 !important; font-size: 14px; color: #1C2024; }

    #tabel.dataTable > thead > tr > th:nth-child(1) { width: 18%; }
    #tabel.dataTable > thead > tr > th:nth-child(2) { width: 24%; }
    #tabel.dataTable > thead > tr > th:nth-child(3) { width: 14%; }
    #tabel.dataTable > thead > tr > th:nth-child(4) { width: 16%; }
    #tabel.dataTable > thead > tr > th:nth-child(5) { width: 16%; }
    #tabel.dataTable > thead > tr > th:nth-child(6) { width: 12%; }

    #tabel.dataTable > thead > tr > th {
        padding: 8px; font-weight: 510; text-align: left;
        background: #F9F9FC;
        border-bottom: 1px solid rgb(0 0 47 / .15);
    }
    #tabel.dataTable > thead > tr > th .dt-column-header {
        display: flex; flex-direction: row !important; justify-content: flex-start !important; align-items: center; gap: 6px;
    }
    #tabel.dataTable > thead > tr > th .dt-column-title { flex-grow: 0 !important; }

    #tabel.dataTable > tbody > tr > td {
        height: 56px; padding: 8px; text-align: left;
        border-top: 1px solid rgb(0 0 47 / .15);
        box-shadow: none;
    }
    #tabel.dataTable > tbody > tr:first-child > td { border-top: 0; }
    #tabel.dataTable > tbody > tr > td.truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    #tabel.dataTable > tbody > tr > td.dt-empty { padding: 24px; text-align: center; color: #A8A8A8; }

    #tabel.dataTable > thead > tr > th:first-child,
    #tabel.dataTable > tbody > tr > td:first-child:not(.dt-empty) { padding-left: 20px; }

    #tabel-wrap .dt-layout-row:not(.dt-layout-table) { padding: 24px 0 0; justify-content: center; }
    #tabel-wrap .dt-layout-row:not(.dt-layout-table) .dt-layout-cell { width: 100%; padding: 0; display: flex; justify-content: center; }
    #tabel-wrap .dt-paging nav { display: flex; align-items: center; justify-content: center; gap: 8px; }

    #tabel-wrap .dt-paging .dt-paging-button {
        display: flex !important; align-items: center; justify-content: center;
        width: 32px; height: 32px; min-width: 32px; padding: 0 !important; margin: 0 !important;
        border: 1px solid #DFE3E8; border-radius: 4px !important;
        font-size: 14px; font-weight: 700; letter-spacing: -.16px; line-height: 1;
        box-shadow: none !important; cursor: pointer;
    }
    #tabel-wrap .dt-paging .dt-paging-button.disabled { cursor: not-allowed; opacity: .6; }

    #tabel-wrap .dt-paging .dt-paging-button:not(.previous):not(.next):not(.ellipsis),
    #tabel-wrap .dt-paging .dt-paging-button:not(.previous):not(.next):not(.ellipsis):hover {
        background: #fff !important; color: #0A0A0A !important; border-color: #DFE3E8 !important;
    }
    #tabel-wrap .dt-paging .dt-paging-button:not(.previous):not(.next):not(.ellipsis):hover { border-color: #2277FF !important; }
    
    #tabel-wrap .dt-paging .dt-paging-button.current:not(.previous):not(.next):not(.ellipsis),
    #tabel-wrap .dt-paging .dt-paging-button.current:not(.previous):not(.next):not(.ellipsis):hover,
    #tabel-wrap .dt-paging .dt-paging-button[aria-current="page"]:not(.previous):not(.next):not(.ellipsis),
    #tabel-wrap .dt-paging .dt-paging-button[aria-current="page"]:not(.previous):not(.next):not(.ellipsis):hover {
        color: #2277FF !important; border-color: #2277FF !important; background: #fff !important;
    }
    #tabel-wrap .dt-paging .dt-paging-button.ellipsis { border-color: transparent !important; background: none !important; color: #55555C !important; opacity: 1; cursor: default; }

    #tabel-wrap .dt-paging .dt-paging-button.previous,
    #tabel-wrap .dt-paging .dt-paging-button.next {
        font-size: 0 !important; background-repeat: no-repeat !important; background-position: center !important; background-size: 20px 20px !important;
    }
    #tabel-wrap .dt-paging .dt-paging-button.previous,
    #tabel-wrap .dt-paging .dt-paging-button.previous.disabled:hover {
        background-color: #2277FF !important; border-color: #2277FF !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M15 6l-6 6l6 6'/%3E%3C/svg%3E") !important;
    }
    #tabel-wrap .dt-paging .dt-paging-button.next,
    #tabel-wrap .dt-paging .dt-paging-button.next.disabled:hover {
        background-color: #CDDEF9 !important; border-color: #2277FF !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232277FF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M9 6l6 6l-6 6'/%3E%3C/svg%3E") !important;
    }
    #tabel-wrap .dt-paging .dt-paging-button.previous:hover:not(.disabled) { background-color: #1A66E0 !important; border-color: #1A66E0 !important; }
    #tabel-wrap .dt-paging .dt-paging-button.next:hover:not(.disabled) { background-color: #BBD2F6 !important; }

    #modalStatus, #modalSinkron, #modalLulus { position: fixed; inset: 0; margin: auto; height: fit-content; width: 400px; max-width: calc(100vw - 32px); padding: 0; border: 0; background: transparent; overflow: visible; }
    #modalStatus::backdrop, #modalSinkron::backdrop, #modalLulus::backdrop { background: rgb(10 10 10 / .45); }
    #modalStatus[open], #modalSinkron[open], #modalLulus[open] { animation: modalMasuk .15s ease-out; }
    @keyframes modalMasuk { from { opacity: 0; transform: translateY(8px) scale(.98); } to { opacity: 1; transform: none; } }
    
    .modal-kartu { padding: 24px; border-radius: 12px; background: #fff; text-align: center; box-shadow: 0 20px 50px rgb(0 0 0 / .2); }
    .modal-ikon { display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; margin: 0 auto 16px; border-radius: 9999px; background: #D4E3FF; color: #1F73FF; }
    .modal-ikon-warning { background: #FDE2CA; color: #DC6803; }
    .modal-ikon-indigo { background: #E0E7FF; color: #4338CA; }
    
    .modal-judul { font-size: 18px; font-weight: 700; line-height: 24px; color: #0A0A0A; }
    .modal-teks { margin-top: 8px; font-size: 14px; line-height: 20px; color: #55555C; }
    .modal-teks strong { font-weight: 600; color: #0A0A0A; word-break: break-word; }
    
    .modal-aksi { display: flex; gap: 12px; margin-top: 24px; }
    .modal-btn { flex: 1; height: 40px; border: 1px solid transparent; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; }
    .modal-btn-batal { background: #fff; border-color: #E8E8EC; color: #2E2E2E; }
    .modal-btn-batal:hover { background: #F9F9FB; }
    
    .modal-btn-ya { background: #2277FF; color: #fff; }
    .modal-btn-ya:hover { background: #1A66E0; }
    .modal-btn-ya:disabled { opacity: .7; cursor: not-allowed; }
    
    .modal-btn-sinkron { background: #10B981; color: #fff; }
    .modal-btn-sinkron:hover { background: #059669; }
    .modal-btn-sinkron:disabled { opacity: .7; cursor: not-allowed; }

    .modal-ikon-lulus { background: #D1FAE5; color: #059669; }
    .modal-btn-lulus { background: #10B981; color: #fff; }
    .modal-btn-lulus:hover { background: #059669; }
    .modal-btn-lulus:disabled { opacity: .7; cursor: not-allowed; }

    .btn-status { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 6px; background: #FBE5CB; color: #FFAA49; cursor: pointer; transition: background .15s; }
    .btn-status:hover { background: #F8D9B5; }
    .btn-status:focus-visible { outline: 2px solid #FFAA49; outline-offset: 2px; }

    .btn-lulus { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 6px; background: #D1FAE5; color: #059669; cursor: pointer; transition: background .15s; }
    .btn-lulus:hover { background: #A7F3D0; }
    .btn-lulus:focus-visible { outline: 2px solid #059669; outline-offset: 2px; }
</style>

<main class="p-4 pb-10 sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="mt-[6px] text-[32px] font-bold leading-10 tracking-[-0.3px]">Data Mahasiswa</h1>
            <x-admin.breadcrumb :items="[['Dashboard', 'admin.dashboard'], ['Data Mahasiswa']]" />
        </div>
        
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="btnSinkron" class="mt-2 flex h-10 cursor-pointer items-center gap-2 rounded-md bg-emerald-600 px-4 text-[15px] font-medium text-white shadow hover:bg-emerald-700">
                Sinkronisasi Kelas
            </button>

            <a id="btnAdd" href="{{ \Illuminate\Support\Facades\Route::has('admin.mahasiswa.create') ? route('admin.mahasiswa.create', [], false) : '#' }}" class="mt-2 flex h-10 cursor-pointer items-center gap-2 rounded-md bg-[#1F73FF] px-4 text-[15px] font-medium text-white shadow hover:bg-[#1A66E0]">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5l0 14" /><path d="M5 12l14 0" /></svg>
                Tambah Mahasiswa
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-md border border-[#D6EDB5] bg-[#E6F3D3] px-4 py-3 text-sm text-[#4C7D08]" role="status" data-success-banner>{{ session('status') }}</div>
    @endif
    @if (session('error') || $errors->any())
        <div class="mt-4 rounded-md border border-[#FFD9D9] bg-[#FFEDED] px-4 py-3 text-sm text-[#E5484D]" role="alert">
            {{ session('error') ?: $errors->first() }}
        </div>
    @endif

    <section class="mt-6 rounded-lg bg-white p-4 shadow-[0_1px_4px_rgba(0,0,0,0.06)]">

        {{-- Pencarian + filter --}}
        <div class="flex flex-wrap gap-4">
            <div class="relative min-w-[220px] flex-1">
                <svg class="absolute left-3.5 top-2.5 text-[#8A8A90]" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0" /><path d="M21 21l-6 -6" /></svg>
                <input id="q" placeholder="Cari nama atau NIM..." class="h-10 w-full rounded-md border border-[#E4E4E7] bg-white pl-[45px] pr-3 text-base outline-none placeholder:text-[#B3B3B8] focus:border-[#1F73FF]">
            </div>
            <div class="relative w-full sm:w-[190px]">
                <select id="fLevel" class="h-10 w-full cursor-pointer appearance-none rounded-md border border-[#E4E4E7] bg-white px-4 pr-9 text-sm outline-none focus:border-[#1F73FF]">
                    <option value="all">Semua Tingkat</option>
                    @foreach ($levels as $l)
                        <option value="{{ $l }}">{{ $l }}</option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute right-3 top-[11px]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6 -6" /></svg>
            </div>
            <div class="relative w-full sm:w-[190px]">
                <select id="fStatus" class="h-10 w-full cursor-pointer appearance-none rounded-md border border-[#E4E4E7] bg-white px-4 pr-9 text-sm outline-none focus:border-[#1F73FF]">
                    <option value="all">Semua Status</option>
                    @foreach ($statusOpsi as $st)
                        <option value="{{ $st }}">{{ $st }}</option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute right-3 top-[11px]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6 -6" /></svg>
            </div>
        </div>

        {{-- Tabel --}}
        <div id="tabel-wrap" class="mt-5">
            <table id="tabel">
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Tingkat</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </section>
</main>

{{-- Form tersembunyi untuk ubah status & sinkronisasi --}}
<form id="formStatus" method="POST" style="display: none;">
    @csrf
    @method('PATCH')
    <input type="hidden" name="status" id="inputStatusBaru" value="">
</form>

<form id="formSinkron" action="{{ route('admin.mahasiswa.buat-kelas') }}" method="POST" style="display: none;">
    @csrf
</form>

{{-- Modal ubah status akademik mahasiswa --}}
<dialog id="modalStatus" aria-labelledby="modalStatusJudul" aria-describedby="modalStatusTeks">
    <div class="modal-kartu">
        <div class="modal-ikon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4" /><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4" /></svg>
        </div>
        <h2 id="modalStatusJudul" class="modal-judul">Ubah Status Mahasiswa</h2>
        <p id="modalStatusTeks" class="modal-teks">Pilih status akademik baru untuk <strong id="modalStatusNama"></strong>:</p>
        <div class="relative mt-4 text-left">
            <select id="modalStatusSelect" class="h-10 w-full cursor-pointer appearance-none rounded-lg border border-[#E4E4E7] bg-white px-3.5 pr-9 text-sm font-medium text-[#0A0A0A] outline-none focus:border-[#2277FF]"></select>
            <svg class="pointer-events-none absolute right-3 top-[11px] text-[#55555C]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6 -6" /></svg>
        </div>
        <p id="modalStatusHint" class="mt-2 text-left text-xs text-[#6B7280]"></p>
        <div class="modal-aksi">
            <button type="button" id="modalStatusBatal" class="modal-btn modal-btn-batal">Batal</button>
            <button type="button" id="modalStatusYa" class="modal-btn modal-btn-ya">Simpan Status</button>
        </div>
    </div>
</dialog>

{{-- Modal konfirmasi kelulusan mahasiswa Skripsi/TA --}}
<dialog id="modalLulus" aria-labelledby="modalLulusJudul" aria-describedby="modalLulusTeks">
    <div class="modal-kartu">
        <div class="modal-ikon modal-ikon-lulus">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 9l-10 -4l-10 4l10 4l10 -4v6" /><path d="M6 10.6v5.4a6 3 0 0 0 12 0v-5.4" /></svg>
        </div>
        <h2 id="modalLulusJudul" class="modal-judul">Konfirmasi Kelulusan</h2>
        <p id="modalLulusTeks" class="modal-teks">Ubah status <strong id="modalLulusNama"></strong> dari <strong>Skripsi/TA</strong> menjadi <strong>Lulus</strong>? Akses login akun mahasiswa akan otomatis dinonaktifkan.</p>
        <div class="modal-aksi">
            <button type="button" id="modalLulusBatal" class="modal-btn modal-btn-batal">Batal</button>
            <button type="button" id="modalLulusYa" class="modal-btn modal-btn-lulus">Konfirmasi Lulus</button>
        </div>
    </div>
</dialog>

{{-- Modal konfirmasi sinkronisasi kelas (Juli) --}}
<dialog id="modalSinkron" class="dialog-overlay" aria-labelledby="modalSinkronJudul" aria-describedby="modalSinkronTeks">
    <div class="modal-kartu">
        <div class="modal-ikon modal-ikon-warning">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v2m0 4v.01M5.07 19H18.93c1.9 0 2.8-2.27 1.8-3.75L13.8 3.55c-1-1.4-3.1-1.4-4.1 0L2.27 15.25c-1 1.48-.1 3.75 1.8 3.75z" /></svg>
        </div>
        <h2 id="modalSinkronJudul" class="modal-judul">Sinkronisasi Kelas?</h2>
        <p id="modalSinkronTeks" class="modal-teks">Mahasiswa aktif Tingkat 1–3 akan ditempatkan ke tingkat berikutnya, dan Tingkat 4 yang selesai masa studi reguler akan berubah menjadi <strong>Skripsi/TA</strong>. Lanjutkan?</p>
        <div class="modal-aksi">
            <button type="button" id="modalSinkronBatal" class="modal-btn modal-btn-batal">Batal</button>
            <button type="button" id="modalSinkronYa" class="modal-btn modal-btn-sinkron">Sinkronkan</button>
        </div>
    </div>
</dialog>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script>
(function () {
    var data = @json($students);
    var URL_DETAIL = @js(route('admin.mahasiswa.show', ['id' => '__ID__'], false));
    var URL_STATUS = @js(route('admin.mahasiswa.toggle-status', ['id' => '__ID__'], false));

    var $ = function (id) { return document.getElementById(id); };
    var filter = { level: 'all', status: 'all' };

    var STATUS_REGULER = ['Aktif', 'Cuti', 'Drop Out', 'Meninggal Dunia'];
    var STATUS_SEMUA = ['Aktif', 'Cuti', 'Drop Out', 'Skripsi/TA', 'Lulus', 'Meninggal Dunia'];
    var STATUS_FINAL = ['Lulus', 'Drop Out', 'Meninggal Dunia'];

    var BADGE_MAP = {
        'Aktif':           'border border-[#D6EDB5] bg-[#E6F3D3] text-[#4C7D08]',
        'Skripsi/TA':      'border border-[#BFDBFE] bg-[#DBEAFE] text-[#1D4ED8]',
        'Lulus':           'border border-[#E4E4E7] bg-[#EDEDF0] text-[#55555C]',
        'Cuti':            'border border-[#FAD4A8] bg-[#FBE5CB] text-[#854700]',
        'Drop Out':        'border border-[#FECACA] bg-[#FEE2E2] text-[#B91C1C]',
        'Meninggal Dunia': 'border border-[#E4E4E7] bg-[#EDEDF0] text-[#55555C]'
    };

    var HINT_MAP = {
        'Aktif':           'Mahasiswa dapat login dan ikut dalam penempatan kelas semester.',
        'Skripsi/TA':      'Mahasiswa tetap dapat login untuk keperluan pengajuan/TA, namun tidak masuk rombel reguler.',
        'Lulus':           'Akses login akun akan otomatis dinonaktifkan karena sudah lulus.',
        'Cuti':            'Akses login akun akan dinonaktifkan sementara selama masa cuti.',
        'Drop Out':        'Akses login akun akan dinonaktifkan permanen.',
        'Meninggal Dunia': 'Akses login akun akan dinonaktifkan permanen.'
    };

    function opsiUntukMahasiswa(r) {
        var st = r && r.status ? r.status : 'Aktif';
        if (STATUS_FINAL.includes(st)) {
            return [st];
        }
        if (r && Array.isArray(r.allowed_statuses) && r.allowed_statuses.length > 0) {
            return r.allowed_statuses;
        }
        var sem = r && r.semester_ke ? Number(r.semester_ke) : null;
        if ((sem !== null && sem > 8) || st === 'Skripsi/TA') {
            return STATUS_SEMUA;
        }
        return STATUS_REGULER;
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function svg(w, sw, paths) {
        return '<svg width="' + w + '" height="' + w + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' + sw + '" stroke-linecap="round" stroke-linejoin="round">' + paths + '</svg>';
    }
    var I_EYE  = svg(16, 1.5, '<path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6" />');
    var I_SYNC = svg(16, 1.5, '<path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4" /><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4" />');
    var I_GRAD = svg(16, 1.5, '<path d="M22 9l-10 -4l-10 4l10 4l10 -4v6" /><path d="M6 10.6v5.4a6 3 0 0 0 12 0v-5.4" />');

    var TXT = DataTable.render.text();

    DataTable.ext.search.push(function (settings, searchData, dataIndex, r) {
        if (settings.nTable.id !== 'tabel') return true;
        var st = String(r.status || '').toLowerCase();
        var fSt = String(filter.status || '').toLowerCase();
        return (filter.level === 'all' || r.level === filter.level) &&
               (filter.status === 'all' || st === fSt);
    });

    var table = new DataTable('#tabel', {
        data: data,
        autoWidth: false,
        pageLength: 10,
        order: [],
        columns: [
            { data: 'nim',       render: TXT, className: 'truncate', orderable: false },
            { data: 'name',      render: TXT, className: 'truncate' },
            { data: 'level',     render: TXT, className: 'truncate', searchable: false },
            { data: 'className', render: TXT, className: 'truncate', searchable: false },
            {
                data: 'status', searchable: false,
                render: function (d, type) {
                    if (type !== 'display') return d;
                    var val = d || 'Aktif';
                    var cls = BADGE_MAP[val] || 'bg-[#EDEDF0] text-[#55555C]';
                    return '<span class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-medium ' + cls + '">' + esc(val) + '</span>';
                }
            },
            {
                data: null, orderable: false, searchable: false,
                render: function (d, type, r) {
                    var id = esc(r.id);
                    var st = String(r.status || 'Aktif');
                    var tombolStatus = '';

                    if (st === 'Skripsi/TA') {
                        tombolStatus = '<button type="button" title="Konfirmasi kelulusan" aria-label="Konfirmasi kelulusan" data-act="graduate" data-id="' + id + '" class="btn-lulus">' + I_GRAD + '</button>';
                    } else if (!STATUS_FINAL.includes(st)) {
                        tombolStatus = '<button type="button" title="Ubah status akademik" aria-label="Ubah status akademik" data-act="status" data-id="' + id + '" class="btn-status">' + I_SYNC + '</button>';
                    }

                    return '<div class="flex gap-2">' +
                        '<button type="button" title="Lihat detail" aria-label="Lihat detail" data-act="view" data-id="' + id + '" class="flex size-8 cursor-pointer items-center justify-center rounded-md bg-[#D4E3FF] text-[#1F73FF] hover:bg-[#C2D8FF]">' + I_EYE + '</button>' +
                        tombolStatus +
                    '</div>';
                }
            }
        ],
        createdRow: function (tr, r) {
            var td = tr.children;
            td[0].title = r.nim || '';
            td[1].title = r.name || '';
            td[2].title = r.level || '';
            td[3].title = r.className || '';
        },
        layout: { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null, bottom: 'paging' },
        pagingType: 'simple_numbers',
        language: {
            emptyTable: 'Tidak ada data mahasiswa.',
            zeroRecords: 'Tidak ada data mahasiswa.',
            paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
        }
    });

    function togglePager() {
        var p = document.querySelector('#tabel-wrap .dt-paging');
        if (p) p.style.display = table.page.info().pages > 1 ? '' : 'none';
    }
    table.on('draw.dt', togglePager);
    togglePager();

    $('q').addEventListener('input', function (e) { table.search(e.target.value.trim()).draw(); });
    $('fLevel').addEventListener('change', function (e) { filter.level = e.target.value; table.draw(); });
    $('fStatus').addEventListener('change', function (e) { filter.status = e.target.value; table.draw(); });

    // ---------- Modal Ubah Status & Konfirmasi Kelulusan ----------
    var modal = $('modalStatus'),
        btnYa = $('modalStatusYa'),
        formStatus = $('formStatus'),
        selectStatus = $('modalStatusSelect'),
        hintStatus = $('modalStatusHint'),
        inputStatusBaru = $('inputStatusBaru'),
        modalLulus = $('modalLulus'),
        btnLulusYa = $('modalLulusYa');
    var idStatus = null;
    var idLulus = null;

    function updateHintStatus() {
        if (!selectStatus || !hintStatus) return;
        hintStatus.textContent = HINT_MAP[selectStatus.value] || '';
    }

    if (selectStatus) {
        selectStatus.addEventListener('change', updateHintStatus);
    }

    function submitStatus(id, statusBaru) {
        formStatus.action = URL_STATUS.replace('__ID__', encodeURIComponent(id));
        inputStatusBaru.value = statusBaru;
        formStatus.submit();
    }

    $('tabel').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-act]'); if (!b) return;
        var r = data.filter(function (x) { return String(x.id) === b.dataset.id; })[0];

        if (b.dataset.act === 'view') {
            window.location.href = URL_DETAIL.replace('__ID__', encodeURIComponent(b.dataset.id));
            return;
        }
        if (b.dataset.act === 'graduate') {
            idLulus = b.dataset.id;
            var namaMhs = r ? r.name : '';

            if (!modalLulus || typeof modalLulus.showModal !== 'function') {
                if (confirm('Konfirmasi kelulusan untuk "' + namaMhs + '"?')) {
                    submitStatus(idLulus, 'Lulus');
                }
                return;
            }

            $('modalLulusNama').textContent = '"' + namaMhs + '"';
            modalLulus.showModal();
            return;
        }
        if (b.dataset.act === 'status') {
            idStatus = b.dataset.id;
            var nama = r ? r.name : '';
            var statusSekarang = (r && r.status) ? r.status : 'Aktif';
            var opsi = opsiUntukMahasiswa(r);

            if (typeof modal.showModal !== 'function') {
                var pilihan = prompt('Masukkan status baru untuk "' + nama + '" (' + opsi.join(', ') + '):', statusSekarang);
                if (pilihan) submitStatus(idStatus, pilihan.trim());
                return;
            }

            selectStatus.innerHTML = opsi.map(function (st) {
                return '<option value="' + esc(st) + '">' + esc(st) + '</option>';
            }).join('');

            $('modalStatusNama').textContent = '"' + nama + '"';
            selectStatus.value = opsi.indexOf(statusSekarang) !== -1 ? statusSekarang : opsi[0];
            updateHintStatus();
            modal.showModal();
        }
    });

    $('modalStatusBatal').addEventListener('click', function () { modal.close(); });
    modal.addEventListener('click', function (e) { if (e.target === modal) modal.close(); });
    modal.addEventListener('close', function () { idStatus = null; btnYa.disabled = false; btnYa.textContent = 'Simpan Status'; });

    btnYa.addEventListener('click', function () {
        if (!idStatus) return;
        btnYa.disabled = true;
        btnYa.textContent = 'Menyimpan...';
        submitStatus(idStatus, selectStatus.value);
    });

    if (modalLulus) {
        $('modalLulusBatal').addEventListener('click', function () { modalLulus.close(); });
        modalLulus.addEventListener('click', function (e) { if (e.target === modalLulus) modalLulus.close(); });
        modalLulus.addEventListener('close', function () {
            idLulus = null;
            btnLulusYa.disabled = false;
            btnLulusYa.textContent = 'Konfirmasi Lulus';
        });
        btnLulusYa.addEventListener('click', function () {
            if (!idLulus) return;
            btnLulusYa.disabled = true;
            btnLulusYa.textContent = 'Memproses...';
            submitStatus(idLulus, 'Lulus');
        });
    }

    // ---------- Modal Sinkronisasi (Juli) ----------
    var modalSinkron = $('modalSinkron');
    var btnSinkron = $('btnSinkron');
    var btnYaSinkron = $('modalSinkronYa');

    if (btnSinkron) {
        btnSinkron.addEventListener('click', function () {
            if (modalSinkron && typeof modalSinkron.showModal === 'function') {
                modalSinkron.showModal();
            } else if (confirm('Sinkronkan penempatan kelas semua mahasiswa aktif untuk semester ini?')) {
                $('formSinkron').submit();
            }
        });
    }

    if ($('modalSinkronBatal')) {
        $('modalSinkronBatal').addEventListener('click', function () { modalSinkron.close(); });
    }
    if (modalSinkron) {
        modalSinkron.addEventListener('click', function (e) { if (e.target === modalSinkron) modalSinkron.close(); });
    }
    if (btnYaSinkron) {
        btnYaSinkron.addEventListener('click', function () {
            btnYaSinkron.disabled = true;
            btnYaSinkron.textContent = 'Menyinkronkan...';
            $('formSinkron').submit();
        });
    }
})();
</script>
@endpush