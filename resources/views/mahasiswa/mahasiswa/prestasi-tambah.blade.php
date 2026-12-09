@extends('layouts.mahasiswa-tim')

@section('title', isset($prestasi) ? 'Edit prestasi' : 'Tambah prestasi')

@section('content')
@php
    // Helper tampilan: pesan galat dan kelas input (border merah saat ada galat)
    $galat = fn (string $f) => $errors->has($f) ? '<p class="text-xs text-red-600">' . e($errors->first($f)) . '</p>' : '';
    $in    = fn (string $f) => 'h-11 w-full rounded-lg border bg-white px-3.5 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-brand focus:ring-2 focus:ring-brand/15 '
                             . ($errors->has($f) ? 'border-red-500' : 'border-gray-300');
    $label = 'text-sm font-medium text-gray-800';
    $hint  = 'text-xs text-gray-500';
    $wajib = '<span class="text-red-600">*</span>';
    $chev  = '<svg class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6-6"/></svg>';
    $cert  = '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 15m-3 0a3 3 0 1 0 6 0a3 3 0 1 0-6 0"/><path d="M13 17.5v4.5l2-1.5l2 1.5v-4.5"/><path d="M10 19h-5a2 2 0 0 1-2-2v-10a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-1 1.73"/><path d="M6 9l12 0"/><path d="M6 12l3 0"/><path d="M6 15l2 0"/></svg>';

    // Kontainer bagian bertingkat seperti form Pengajuan Kegiatan Baru
    $stepCard = 'flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 sm:p-6';
    $stepNum  = 'flex size-7 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold text-white';

    // Pilihan jenis dokumen harus sama dengan validasi di MahasiswaController.
    $jenisDokList = $jenisDokList ?? ['Sertifikat', 'Dokumentasi kegiatan'];
    $selDok = 'h-11 w-full appearance-none rounded-lg border border-gray-300 bg-white pl-3.5 pr-9 text-sm text-gray-900 outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/15';

    // Anggota tim. Kirim $daftarMahasiswa dan $peranList dari controller (cadangan di bawah ini hanya contoh).
    $daftarMahasiswa = $daftarMahasiswa ?? [];
    $peranList       = $peranList ?? ['Ketua', 'Anggota'];

    // Mode edit: controller mengirim $prestasi (data yang sudah ada). Tanpa itu, form dalam mode tambah.
    // Kunci yang dibaca: id, sumber, kegiatan, nama_lomba, penyelenggara, lokasi, dosen, tingkat, capaian, jenis,
    // kategori, tanggal_mulai, tanggal_selesai, bentuk, anggota[[nama, peran]], deskripsi, dokumen[[id, jenis, nama, ukuran, url]]
    $edit        = isset($prestasi);
    $v           = fn (string $f, $default = '') => old($f, $prestasi[$f] ?? $default);
    $dokumenLama = $prestasi['dokumen'] ?? [];
    $dokumenInput = old('dokumen', []);
    $dokumenInput = is_array($dokumenInput) ? array_values($dokumenInput) : [];
    $urlSimpan   = $edit
        ? (Route::has('mahasiswa.prestasi.update') ? route('mahasiswa.prestasi.update', $prestasi['id']) : '#')
        : route('mahasiswa.prestasi.simpan');
@endphp

<div class="flex flex-col gap-6">

    {{-- Header Halaman (Style Pengajuan Kegiatan Baru) --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">{{ $edit ? 'Edit prestasi' : 'Tambah prestasi' }}</h1>
            <x-mahasiswa.breadcrumb :items="[
                ['Dashboard', 'mahasiswa.dashboard'],
                ['Mahasiswa', 'mahasiswa.index'],
                ['Prestasi Mahasiswa', 'mahasiswa.prestasi'],
                [$edit ? 'Edit prestasi' : 'Tambah prestasi'],
            ]" />
            <p class="text-sm text-gray-500">{{ $edit ? 'Perbarui informasi pencapaian dan bukti pendukung.' : 'Lengkapi informasi pencapaian dan tautan bukti pendukung.' }}</p>
        </div>

        <a href="{{ route('mahasiswa.prestasi') }}"
           class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-100 px-4 text-sm font-medium text-brand transition hover:bg-blue-200">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6l6 6"/></svg>
            Kembali
        </a>
    </div>

    {{-- ================= FORMULIR ================= --}}
    <form method="POST" action="{{ $urlSimpan }}" novalidate
          x-data="formPrestasi(@js([
              'sumber'          => $v('sumber', 'mandiri'),
              'kegiatan'        => $v('kegiatan'),
              'idKegiatan'      => $v('id_kegiatan'),
              'namaLomba'       => $v('nama_lomba'),
              'penyelenggara'   => $v('penyelenggara'),
              'dosen'           => $v('dosen'),
              'deskripsi'       => $v('deskripsi'),
              'kegiatanList'    => $kegiatanList,
              'bentuk'          => $v('bentuk', 'Individu'),
              'anggota'         => $v('anggota', []),
              'daftarMahasiswa' => $daftarMahasiswa,
              'daftarDosen'     => $daftarDosen ?? [],
              'dokumenLama'     => $dokumenLama,
              'dokumenInput'    => $dokumenInput,
              'errors'          => $errors->getMessages(),
          ]))"
          x-on:submit="cekKirim($event)"
          class="flex flex-col gap-5 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
        @csrf
        <input type="hidden" name="id_kegiatan" x-bind:value="idKegiatan">
        @if ($edit)
            @method('PUT')
        @endif

        <p class="{{ $hint }}">* Wajib diisi • Kolom bertanda opsional dapat dikosongkan</p>

        {{-- ===== 1. Sumber kegiatan ===== --}}
        <section class="{{ $stepCard }}">
            <div class="flex items-start gap-3">
                <span class="{{ $stepNum }}">1</span>
                <div class="flex flex-col gap-0.5">
                    <h2 class="text-lg font-semibold text-gray-900">Sumber kegiatan</h2>
                    <p class="text-sm text-gray-500">Kegiatan terkait bersifat opsional. Anda tetap dapat mencatat prestasi secara mandiri.</p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 text-sm font-medium transition"
                       x-bind:class="sumber === 'sebelumnya' ? 'border-brand bg-blue-50/40 text-gray-900' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'">
                    <input type="radio" name="sumber" value="sebelumnya" x-model="sumber" class="size-4 accent-brand">
                    <span>Dari kegiatan sebelumnya</span>
                </label>
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 text-sm font-medium transition"
                       x-bind:class="sumber === 'mandiri' ? 'border-brand bg-blue-50/40 text-gray-900' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'">
                    <input type="radio" name="sumber" value="mandiri" x-model="sumber" class="size-4 accent-brand">
                    <span>Tanpa kegiatan sebelumnya</span>
                </label>
            </div>

            <div class="flex flex-col gap-2 rounded-lg border border-gray-200 bg-gray-50 p-4 transition-opacity"
                 x-bind:class="sumber === 'mandiri' ? 'opacity-70' : ''">
                <label for="kegiatan" class="{{ $label }}">Kegiatan sebelumnya (opsional)</label>
                <div class="relative">
                    <input id="kegiatan" name="kegiatan" list="daftar-kegiatan" autocomplete="off"
                           x-model="kegiatan" x-on:input="pilihKegiatan()" x-bind:disabled="sumber === 'mandiri'"
                           placeholder="Cari dan pilih kegiatan"
                           class="{{ $in('kegiatan') }} pr-10 disabled:cursor-not-allowed disabled:bg-gray-100">
                    <svg class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0-14 0"/><path d="M21 21l-6-6"/></svg>
                    <datalist id="daftar-kegiatan">
                        @foreach ($kegiatanList as $k)
                            <option value="{{ $k['label'] }}"></option>
                        @endforeach
                    </datalist>
                </div>
                {!! $galat('kegiatan') !!}
                <div class="flex flex-col gap-1 {{ $hint }}">
                    <p>Aktif jika memilih 'Dari kegiatan sebelumnya'. Tidak wajib untuk prestasi mandiri.</p>
                    <p>Contoh pilihan: KMIPN VIII 2026 • Lomba</p>
                    <p>Nama lomba dan penyelenggara dapat diambil dari kegiatan terpilih, lalu dilengkapi sesuai sertifikat.</p>
                </div>
            </div>
        </section>

        {{-- ===== 2. Informasi prestasi ===== --}}
        <section class="{{ $stepCard }}">
            <div class="flex items-start gap-3">
                <span class="{{ $stepNum }}">2</span>
                <div class="flex flex-col gap-0.5">
                    <h2 class="text-lg font-semibold text-gray-900">Informasi prestasi</h2>
                    <p class="text-sm text-gray-500">Isikan nama lomba dan capaian sesuai dokumen bukti.</p>
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="nama_lomba" class="{{ $label }}">Nama lomba {!! $wajib !!}</label>
                <input id="nama_lomba" name="nama_lomba" x-model="namaLomba" placeholder="Contoh: Techcomfest 2026" class="{{ $in('nama_lomba') }}">
                {!! $galat('nama_lomba') !!}
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="penyelenggara" class="{{ $label }}">Penyelenggara {!! $wajib !!}</label>
                    <input id="penyelenggara" name="penyelenggara" x-model="penyelenggara" placeholder="Nama institusi penyelenggara" class="{{ $in('penyelenggara') }}">
                    {!! $galat('penyelenggara') !!}
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="lokasi" class="{{ $label }}">Lokasi {!! $wajib !!}</label>
                    <input id="lokasi" name="lokasi" value="{{ $v('lokasi') }}" placeholder="Lokasi penyelenggaraan" class="{{ $in('lokasi') }}">
                    {!! $galat('lokasi') !!}
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                {{-- Autocomplete Dosen Pembimbing via /api/v1/dosen --}}
                <div class="flex flex-col gap-1.5">
                    <label for="dosen" class="{{ $label }}">Dosen pembimbing (opsional)</label>
                    <div class="relative" x-on:click.outside="bukaDosen = false">
                        <input id="dosen" name="dosen" type="text" autocomplete="off"
                               x-model="dosen"
<<<<<<< HEAD
                               x-on:focus="if (hasilDosen.length) bukaDosen = true"
                               x-on:input="cariDosen()"
                               x-on:keydown.escape="bukaDosen = false"
                               placeholder="Ketik nama atau NIP dosen pembimbing..."
                               class="{{ $in('dosen') }} pr-10">

                        {{-- Ikon loading / cari --}}
                        <svg x-show="!loadingDosen" class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0-14 0"/><path d="M21 21l-6-6"/></svg>
                        <svg x-show="loadingDosen" x-cloak class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 animate-spin text-brand" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>

                        {{-- Dropdown hasil pencarian API --}}
                        <ul x-show="bukaDosen && hasilDosen.length > 0" x-cloak
                            class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg">
                            <template x-for="d in hasilDosen" x-bind:key="d.id">
                                <li>
                                    <button type="button" x-on:click="pilihDosen(d)"
                                            class="flex w-full flex-col px-3.5 py-2 text-left transition hover:bg-blue-50">
                                        <span class="text-sm font-medium text-gray-900" x-text="d.nama"></span>
                                        <span class="text-xs text-gray-500" x-text="'NIP: ' + d.nip + (d.jabatan ? ' • ' + d.jabatan : '')"></span>
                                    </button>
=======
                               role="combobox"
                               aria-autocomplete="list"
                               x-on:focus="bukaDosen = Boolean(dosen.trim())"
                               x-on:input="bukaDosen = true"
                               x-on:keydown.escape="bukaDosen = false"
                               x-on:keydown.enter.prevent="if (hasilDosen.length) pilihDosen(hasilDosen[0])"
                               placeholder="Cari nama dosen pembimbing"
                               class="{{ $in('dosen') }}">
                        <ul x-show="bukaDosen && hasilDosen.length" x-cloak
                            class="absolute z-20 mt-1 max-h-52 w-full overflow-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg">
                            <template x-for="nama in hasilDosen" x-bind:key="nama">
                                <li>
                                    <button type="button" x-on:click="pilihDosen(nama)"
                                            class="block w-full px-3.5 py-2 text-left text-sm text-gray-900 hover:bg-blue-50"
                                            x-text="nama"></button>
>>>>>>> ae3293fe62e444ad84dc08ee46fda6c1bac82101
                                </li>
                            </template>
                        </ul>
                    </div>
                    {!! $galat('dosen') !!}
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="kategori" class="{{ $label }}">Kategori / bidang (opsional)</label>
                    <input id="kategori" name="kategori" value="{{ $v('kategori') }}" placeholder="Contoh: CTF" class="{{ $in('kategori') }}">
                    {!! $galat('kategori') !!}
                </div>
            </div>

            {{-- Tingkat, capaian, jenis --}}
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['tingkat', 'Tingkat kejuaraan', 'Pilih tingkat',  $tingkatList, 'Dari kabupaten/kota hingga internasional'],
                    ['capaian', 'Capaian peringkat', 'Contoh: Juara 1 atau Best Paper',  [], 'Contoh: Juara 1, Best Paper, atau Finalis'],
                    ['jenis',   'Jenis prestasi',    'Pilih jenis',    $jenisList,   'Akademik atau nonakademik'],
                ] as [$f, $judul, $placeholder, $opsi, $ket])
                    <div class="flex flex-col gap-1.5">
                        <label for="{{ $f }}" class="{{ $label }}">{{ $judul }} {!! $wajib !!}</label>
                        @if ($f === 'capaian')
                            <input id="{{ $f }}" name="{{ $f }}" value="{{ $v($f) }}" placeholder="{{ $placeholder }}" maxlength="100" class="{{ $in($f) }}">
                        @else
                            <div class="relative">
                                <select id="{{ $f }}" name="{{ $f }}" class="{{ $in($f) }} appearance-none pr-9">
                                    <option value="">{{ $placeholder }}</option>
                                    @foreach ($opsi as $o)
                                        <option value="{{ $o }}" @selected($v($f) === $o)>{{ $o }}</option>
                                    @endforeach
                                </select>
                                {!! $chev !!}
                            </div>
                        @endif
                        {!! $galat($f) ?: '<span class="' . $hint . '">' . e($ket) . '</span>' !!}
                    </div>
                @endforeach
            </div>

            {{-- Tanggal --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="tanggal_mulai" class="{{ $label }}">Tanggal mulai {!! $wajib !!}</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ $v('tanggal_mulai') }}" class="{{ $in('tanggal_mulai') }}">
                    {!! $galat('tanggal_mulai') ?: '<span class="' . $hint . '">Sesuai bukti prestasi.</span>' !!}
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="tanggal_selesai" class="{{ $label }}">Tanggal selesai {!! $wajib !!}</label>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ $v('tanggal_selesai') }}" class="{{ $in('tanggal_selesai') }}">
                    {!! $galat('tanggal_selesai') ?: '<span class="' . $hint . '">Sesuaikan dengan tanggal perolehan.</span>' !!}
                </div>
            </div>

            {{-- Bentuk partisipasi --}}
            <div class="flex flex-col gap-2.5">
                <span class="{{ $label }}">Bentuk partisipasi {!! $wajib !!}</span>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['Individu', 'Tim'] as $b)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 text-sm font-medium transition"
                               x-bind:class="bentuk === '{{ $b }}' ? 'border-brand bg-blue-50/40 text-gray-900' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'">
                            <input type="radio" name="bentuk" value="{{ $b }}" x-model="bentuk" class="size-4 accent-brand">
                            <span>{{ $b }}</span>
                        </label>
                    @endforeach
                </div>
                {!! $galat('bentuk') !!}

                {{-- ===== Anggota tim (muncul saat memilih "Tim") ===== --}}
                <div x-show="bentuk === 'Tim'" x-cloak x-transition class="mt-1 flex flex-col gap-2.5">
                    <span class="{{ $label }}">Anggota {!! $wajib !!}</span>

                    <div class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4">

                        {{-- Cari nama, pilih peran, tambah --}}
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <div class="relative min-w-0 flex-1" x-on:click.outside="buka = false">
                                <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0-14 0"/><path d="M21 21l-6-6"/></svg>
                                <input type="text" autocomplete="off" placeholder="Cari nama anggota ..."
                                       x-model="cari"
                                       role="combobox"
                                       aria-autocomplete="list"
                                       x-on:focus="buka = true"
                                       x-on:input="buka = true; galatAnggota = ''"
                                       x-on:keydown.escape="buka = false"
                                       x-on:keydown.enter.prevent="if (buka && hasil.length) pilihNama(hasil[0]); else tambahAnggota()"
                                       class="{{ $in('anggota') }} pl-10">

                                <ul x-show="buka && hasil.length" x-cloak
                                    class="absolute z-20 mt-1 max-h-52 w-full overflow-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg">
                                    <template x-for="n in hasil" x-bind:key="n">
                                        <li>
                                            <button type="button" x-on:click="pilihNama(n)"
                                                    class="block w-full px-3.5 py-2 text-left text-sm text-gray-900 hover:bg-blue-50" x-text="n"></button>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            <div class="relative sm:w-40">
                                <select x-model="peran" x-on:change="galatAnggota = ''" aria-label="Peran anggota" class="{{ $selDok }}">
                                    <option value="">Pilih peran</option>
                                    @foreach ($peranList as $p)
                                        <option value="{{ $p }}">{{ $p }}</option>
                                    @endforeach
                                </select>
                                {!! $chev !!}
                            </div>

                            <button type="button" x-on:click="tambahAnggota()"
                                    class="flex h-11 items-center justify-center gap-1.5 rounded-lg bg-brand px-4 text-sm font-medium text-white transition hover:bg-blue-700">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5l0 14"/><path d="M5 12l14 0"/></svg>
                                Tambah
                            </button>
                        </div>

                        <p x-show="galatAnggota" x-cloak x-text="galatAnggota" class="-mt-1 text-xs text-red-600"></p>
                        {!! $galat('anggota') !!}

                        {{-- Tabel anggota: baru tampil setelah ada anggota yang ditambahkan --}}
                        <div x-show="anggota.length > 0" x-cloak class="overflow-hidden rounded-lg border border-gray-200 bg-white text-sm text-gray-900">
                            <div class="hidden grid-cols-[minmax(0,1fr)_120px_64px] bg-gray-100 text-xs font-medium text-gray-700 sm:grid">
                                <div class="px-3.5 py-2.5">Nama</div>
                                <div class="px-3.5 py-2.5">Peran</div>
                                <div class="px-3.5 py-2.5">Aksi</div>
                            </div>

                            <template x-for="(a, i) in anggota" x-bind:key="a.id">
                                <div class="grid grid-cols-[minmax(0,1fr)_120px_64px] items-center border-t border-gray-200 max-sm:grid-cols-[minmax(0,1fr)_64px]">
                                    <div class="min-w-0 px-3.5 py-2.5 max-sm:col-span-2 max-sm:truncate" x-text="a.nama"></div>
                                    <div class="px-3.5 py-2.5 text-gray-700" x-text="a.peran"></div>
                                    <div class="px-3.5 py-2">
                                        <input type="hidden" x-bind:name="'anggota[' + i + '][nama]'" x-bind:value="a.nama" x-bind:disabled="bentuk !== 'Tim'">
                                        <input type="hidden" x-bind:name="'anggota[' + i + '][peran]'" x-bind:value="a.peran" x-bind:disabled="bentuk !== 'Tim'">
                                        <button type="button" aria-label="Hapus anggota" x-on:click="hapusAnggota(a.id)"
                                                class="rounded-md bg-red-100 p-1.5 text-red-600 transition hover:bg-red-200">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12"/><path d="M9 7v-3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Deskripsi --}}
            <div class="flex flex-col gap-1.5">
                <label for="deskripsi" class="{{ $label }}">Deskripsi (opsional)</label>
                <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="1000" x-model="deskripsi"
                          placeholder="Jelaskan pencapaian, kontribusi Anda, dan informasi tambahan yang relevan."
                          class="w-full resize-y rounded-lg border bg-white px-3.5 py-2.5 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-brand focus:ring-2 focus:ring-brand/15 {{ $errors->has('deskripsi') ? 'border-red-500' : 'border-gray-300' }}"></textarea>
                <span class="{{ $hint }}">Maksimal 1.000 karakter • <span x-text="deskripsi.length"></span>/1.000</span>
                {!! $galat('deskripsi') !!}
            </div>
        </section>

        {{-- ===== 3. Sertifikat / bukti (tautan) ===== --}}
        <section class="{{ $stepCard }}">
            <div class="flex items-start gap-3">
                <span class="{{ $stepNum }}">3</span>
                <div class="flex flex-col gap-0.5">
                    <h2 class="text-lg font-semibold text-gray-900">Bukti prestasi {!! $wajib !!}</h2>
                    <p class="text-sm text-gray-500">Tempel tautan Google Drive atau OneDrive, pilih jenisnya, lalu klik Tambah. Maksimal 5 dokumen.</p>
                </div>
            </div>

            <div class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <div class="relative min-w-0 flex-1">
                        <label for="link-dokumen" class="sr-only">Tautan bukti prestasi</label>
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 15l6 -6"/><path d="M11 6l.463 -.536a5 5 0 0 1 7.071 7.072l-.534 .464"/><path d="M13 18l-.397 .534a5.068 5.068 0 0 1 -7.127 0a4.972 4.972 0 0 1 0 -7.071l.524 -.463"/></svg>
                        <input id="link-dokumen" type="url" inputmode="url" autocomplete="off" spellcheck="false"
                               x-model.trim="linkBaru"
                               x-on:input="galatDok = ''"
                               x-on:keydown.enter.prevent="tambahDok()"
                               placeholder="https://drive.google.com/... atau https://1drv.ms/..."
                               class="h-11 w-full rounded-lg border bg-white pl-10 pr-3.5 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-brand focus:ring-2 focus:ring-brand/15"
                               x-bind:class="galatDok ? 'border-red-500' : 'border-gray-300'">
                    </div>

                    <div class="relative sm:w-56">
                        <select x-model="jenisBaru" x-on:change="galatDok = ''" aria-label="Jenis dokumen" class="{{ $selDok }}">
                            <option value="">Pilih jenis dokumen</option>
                            @foreach ($jenisDokList as $jd)
                                <option value="{{ $jd }}">{{ $jd }}</option>
                            @endforeach
                        </select>
                        {!! $chev !!}
                    </div>

                    <button type="button" x-on:click="tambahDok()"
                            class="flex h-11 items-center justify-center gap-1.5 rounded-lg bg-brand px-4 text-sm font-medium text-white transition hover:bg-blue-700">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5l0 14"/><path d="M5 12l14 0"/></svg>
                        Tambah
                    </button>
                </div>

                <p x-show="galatDok" x-cloak x-text="galatDok" class="text-xs text-red-600"></p>
                <p x-show="!galatDok" class="{{ $hint }}">Gunakan tautan HTTPS dan pastikan akses berbagi memungkinkan tautan dibuka.</p>
                @foreach ($errors->getMessages() as $field => $pesanList)
                    @if (str_starts_with($field, 'dokumen.'))
                        @foreach ($pesanList as $pesan)
                            <p class="text-xs text-red-600">{{ $pesan }}</p>
                        @endforeach
                    @endif
                @endforeach
                {!! $galat('dokumen') !!}
            </div>

            {{-- Dokumen tersimpan dan tautan baru ditampilkan dalam satu daftar. --}}
            <div x-show="dokLama.length + docs.length > 0" x-cloak class="overflow-hidden rounded-lg border border-gray-200 bg-white text-sm text-gray-900">
                <div class="hidden grid-cols-[minmax(0,1fr)_170px_64px] bg-gray-100 text-xs font-medium text-gray-700 sm:grid">
                    <div class="px-3.5 py-2.5">Tautan dokumen</div>
                    <div class="px-3.5 py-2.5">Jenis</div>
                    <div class="px-3.5 py-2.5">Aksi</div>
                </div>

                <template x-for="d in dokLama" x-bind:key="'lama-' + d.id">
                    <div class="grid grid-cols-[minmax(0,1fr)_64px] items-center border-t border-gray-200 sm:grid-cols-[minmax(0,1fr)_170px_64px]">
                        <div class="min-w-0 px-3.5 py-2.5">
                            <a x-show="d.url" x-bind:href="d.url" target="_blank" rel="noopener"
                               class="block truncate text-brand hover:underline" x-bind:title="d.url" x-text="d.url"></a>
                            <span x-show="!d.url" class="block truncate" x-text="d.nama"></span>
                            <span class="mt-1 block text-xs text-gray-500 sm:hidden" x-text="d.jenis || 'Dokumen'"></span>
                        </div>
                        <div class="hidden truncate px-3.5 py-2.5 text-gray-700 sm:block" x-text="d.jenis || 'Dokumen'"></div>
                        <div class="px-3.5 py-2">
                            <input type="hidden" name="dokumen_pertahankan[]" x-bind:value="d.id">
                            <button type="button" aria-label="Hapus dokumen tersimpan" x-on:click="hapusLama(d.id)"
                                    class="rounded-md bg-red-100 p-1.5 text-red-600 transition hover:bg-red-200">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12"/><path d="M9 7v-3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
                            </button>
                        </div>
                    </div>
                </template>

                <template x-for="(d, i) in docs" x-bind:key="d.id">
                    <div class="grid grid-cols-[minmax(0,1fr)_64px] items-center border-t border-gray-200 sm:grid-cols-[minmax(0,1fr)_170px_64px]">
                        <div class="min-w-0 px-3.5 py-2.5">
                            <a x-bind:href="d.url" target="_blank" rel="noopener"
                               class="block truncate text-brand hover:underline" x-bind:title="d.url" x-text="d.url"></a>
                            <span class="mt-1 block text-xs text-gray-500 sm:hidden" x-text="d.jenis"></span>
                        </div>
                        <div class="hidden truncate px-3.5 py-2.5 text-gray-700 sm:block" x-text="d.jenis"></div>
                        <div class="px-3.5 py-2">
                            <input type="hidden" x-bind:name="'dokumen[' + i + '][url]'" x-bind:value="d.url">
                            <input type="hidden" x-bind:name="'dokumen[' + i + '][jenis]'" x-bind:value="d.jenis">
                            <button type="button" aria-label="Hapus tautan" x-on:click="hapusDok(d.id)"
                                    class="rounded-md bg-red-100 p-1.5 text-red-600 transition hover:bg-red-200">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12"/><path d="M9 7v-3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <template x-for="id in dihapus" x-bind:key="id">
                <input type="hidden" name="dokumen_hapus[]" x-bind:value="id">
            </template>
        </section>

        {{-- Panduan pengisian --}}
        <div class="grid gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="flex flex-col gap-3">
                <h2 class="text-base font-semibold text-gray-900">Panduan pengisian</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ([
                        ['Kegiatan tidak wajib',      'Pilih Tanpa kegiatan sebelumnya untuk mengisi lomba dan penyelenggara secara mandiri.'],
                        ['Gunakan data sesuai bukti', 'Nama prestasi, peringkat, dan tanggal harus sesuai sertifikat atau dokumen pendukung.'],
                        ['Tentukan tingkat dan jenis', 'Pilih cakupan lomba dan kategori akademik atau nonakademik.'],
                    ] as [$judul, $isi])
                        <div class="flex flex-col gap-1">
                            <h3 class="text-xs font-semibold text-gray-900">{{ $judul }}</h3>
                            <p class="text-xs leading-5 text-gray-500">{{ $isi }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-1.5 rounded-lg bg-blue-100 p-4 text-brand">
                <div class="flex items-center gap-2">
                    <span>{!! $cert !!}</span>
                    <h3 class="text-sm font-semibold">Bukti yang dapat digunakan</h3>
                </div>
                <p class="text-xs leading-5 text-blue-900">Sertifikat, piagam penghargaan, atau surat resmi penyelenggara yang memuat identitas dan capaian.</p>
            </div>
        </div>

        {{-- Tombol aksi --}}
        <div class="flex justify-end gap-3 border-t border-gray-200 pt-4">
            <a href="{{ route('mahasiswa.prestasi') }}"
               class="flex h-11 items-center rounded-lg border border-gray-300 bg-white px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Batal</a>
            <button type="submit"
                    class="flex h-11 items-center rounded-lg bg-brand px-5 text-sm font-medium text-white transition hover:bg-blue-700">{{ $edit ? 'Simpan perubahan' : 'Simpan' }}</button>
        </div>
    </form>
</div>

<script>
    // Dideklarasikan global supaya bisa dipakai x-data (Alpine dimuat setelah script ini).
    function formPrestasi(cfg) {
        return {
            sumber: cfg.sumber,
            kegiatan: cfg.kegiatan,
            idKegiatan: cfg.idKegiatan,
            namaLomba: cfg.namaLomba,
            penyelenggara: cfg.penyelenggara,
            dosen: cfg.dosen || '',
            deskripsi: cfg.deskripsi,
            kegiatanList: cfg.kegiatanList,

            // ----- Autocomplete Dosen Pembimbing (/api/v1/dosen) -----
            dosen: cfg.dosen || '',
            hasilDosen: [],
            bukaDosen: false,
            loadingDosen: false,
            timerDosen: null,

            cariDosen() {
                clearTimeout(this.timerDosen);
                const q = this.dosen.trim();

                if (q.length < 1) {
                    this.hasilDosen = [];
                    this.bukaDosen = false;
                    return;
                }

                this.timerDosen = setTimeout(async () => {
                    this.loadingDosen = true;
                    try {
                        const res = await fetch(`/api/v1/dosen?q=${encodeURIComponent(q)}&status=aktif`, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        if (res.ok) {
                            const json = await res.json();
                            this.hasilDosen = json.success && Array.isArray(json.data)
                                ? json.data.slice(0, 8)
                                : [];
                            this.bukaDosen = this.hasilDosen.length > 0;
                        }
                    } catch (e) {
                        console.error('Gagal memuat daftar dosen:', e);
                    } finally {
                        this.loadingDosen = false;
                    }
                }, 300);
            },

            pilihDosen(d) {
                this.dosen = d.nama;
                this.bukaDosen = false;
            },

            // ----- Bentuk partisipasi & anggota tim -----
            bentuk: cfg.bentuk,
            daftarMahasiswa: cfg.daftarMahasiswa || [],
            daftarDosen: cfg.daftarDosen || [],
            anggota: (cfg.anggota || []).map((a, i) => ({ id: i + 1, nama: a.nama ?? '', peran: a.peran ?? '' })),
            nextAnggota: (cfg.anggota || []).length + 1,
            cari: '',
            peran: '',
            buka: false,
            galatAnggota: '',
            bukaDosen: false,

            get hasilDosen() {
                const q = this.dosen.trim().toLowerCase();
                if (!q) return [];
                return this.daftarDosen
                    .filter(nama => nama.toLowerCase().includes(q))
                    .slice(0, 6);
            },

            pilihDosen(nama) {
                this.dosen = nama;
                this.bukaDosen = false;
            },

            // Saran nama: yang cocok dengan ketikan dan belum ditambahkan.
            get hasil() {
                const q = this.cari.trim().toLowerCase();
                return this.daftarMahasiswa
                    .filter(n => !this.anggota.some(a => a.nama.toLowerCase() === n.toLowerCase()))
                    .filter(n => !q || n.toLowerCase().includes(q))
                    .slice(0, 6);
            },

            pilihNama(nama) {
                this.cari = nama;
                this.buka = false;
                this.galatAnggota = '';
            },

            tambahAnggota() {
                const nama = this.daftarMahasiswa.find(nama => nama.toLowerCase() === this.cari.trim().toLowerCase());
                if (!nama) {
                    this.galatAnggota = 'Pilih nama anggota dari saran terlebih dahulu.';
                    return;
                }
                if (!this.peran) {
                    this.galatAnggota = 'Pilih peran anggota.';
                    return;
                }
                if (this.anggota.some(a => a.nama.toLowerCase() === nama.toLowerCase())) {
                    this.galatAnggota = 'Anggota tersebut sudah ditambahkan.';
                    return;
                }
                this.anggota.push({ id: this.nextAnggota++, nama, peran: this.peran });
                this.cari = '';
                this.peran = '';
                this.buka = false;
                this.galatAnggota = '';
            },

            hapusAnggota(id) {
                this.anggota = this.anggota.filter(a => a.id !== id);
            },

            // ----- Dokumen (tautan) -----
            maxDok: 5,
            dokLama: (cfg.dokumenLama || []).map(d => ({ ...d })),
            dihapus: [],
            docs: (cfg.dokumenInput || []).map((d, i) => ({
                    id: i + 1,
                    url: d.url || '',
                    jenis: d.jenis || '',
                    galat: (cfg.errors[`dokumen.${i}.url`] || [])[0] || '',
                    galatJenis: (cfg.errors[`dokumen.${i}.jenis`] || [])[0] || '',
                })),
            nextId: (cfg.dokumenInput || []).length + 1,
            linkBaru: '',
            jenisBaru: '',
            galatDok: '',

            // Jika kegiatan yang dipilih ada di daftar, isi nama lomba dan penyelenggara otomatis.
            pilihKegiatan() {
                const k = this.kegiatanList.find(x => x.label === this.kegiatan);
                this.idKegiatan = k?.id ?? '';
                if (k) {
                    this.namaLomba = k.nama;
                    this.penyelenggara = k.penyelenggara;
                }
            },

            linkValid(link) {
                try {
                    const url = new URL(link);
                    const host = url.hostname.toLowerCase();
                    const domainDiizinkan = [
                        'drive.google.com',
                        'docs.google.com',
                        '1drv.ms',
                        'onedrive.live.com',
                    ].includes(host) || host.endsWith('.sharepoint.com');

                    return url.protocol === 'https:' && domainDiizinkan;
                } catch {
                    return false;
                }
            },

            tambahDok() {
                const url = this.linkBaru.trim();
                this.galatDok = '';

                if (!url) {
                    this.galatDok = 'Isi tautan dokumen terlebih dahulu.';
                    return;
                }
                if (!this.linkValid(url)) {
                    this.galatDok = 'Gunakan tautan HTTPS Google Drive atau OneDrive yang valid.';
                    return;
                }
                if (!this.jenisBaru) {
                    this.galatDok = 'Pilih jenis dokumen.';
                    return;
                }
                if ([...this.docs, ...this.dokLama].some(d => d.url && d.url.toLowerCase() === url.toLowerCase())) {
                    this.galatDok = 'Tautan tersebut sudah ditambahkan.';
                    return;
                }
                if (this.docs.length + this.dokLama.length >= this.maxDok) {
                    this.galatDok = 'Maksimal ' + this.maxDok + ' dokumen.';
                    return;
                }

                this.docs.push({ id: this.nextId++, url, jenis: this.jenisBaru });
                this.linkBaru = '';
                this.jenisBaru = '';
            },

            hapusDok(id) {
                this.docs = this.docs.filter(d => d.id !== id);
                this.galatDok = '';
            },

            // Dokumen yang sudah tersimpan: ditandai untuk dihapus saat form disimpan.
            hapusLama(id) {
                this.dokLama = this.dokLama.filter(d => d.id !== id);
                this.dihapus.push(id);
                this.galatDok = '';
            },

            // Validasi sebelum kirim: minimal satu bukti, dan tautan baru harus ditambahkan ke daftar.
            cekKirim(e) {
                let valid = true;

                if (this.bentuk === 'Tim' && this.anggota.length === 0) {
                    this.galatAnggota = 'Tambahkan minimal satu anggota tim.';
                    valid = false;
                }

                if (this.dokLama.length + this.docs.length === 0) {
                    this.galatDok = 'Tambahkan minimal satu tautan bukti prestasi.';
                    valid = false;
                }

                if (this.linkBaru.trim() !== '' || this.jenisBaru !== '') {
                    this.galatDok = 'Klik Tambah untuk memasukkan tautan ke daftar, atau kosongkan kolom tautan dan jenis.';
                    valid = false;
                }

                if (!valid) e.preventDefault();
            },
        };
    }
</script>
@endsection