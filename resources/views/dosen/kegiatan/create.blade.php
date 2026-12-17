@extends('layouts.app')

@section('title', 'Ajukan Kegiatan')

@php
    // Isian khusus kategori lain tetap memakai konfigurasi lokal; penelitian mengikuti pengaturan admin.
    $medanKategori = require resource_path('views/dosen/kegiatan/_medan-kategori.php');
    $awal = ['kategori' => '', 'nilai' => []];

    $kandidat = [];
    foreach ((auth()->user()?->dosen ? ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen'] : []) as $tabel => $peran) {
        foreach (DB::table($tabel)->whereNotNull('id_user')->get(['id_user', 'nama']) as $akun) {
            $kandidat[] = ['id_user' => $akun->id_user, 'nama' => $akun->nama, 'status' => $peran,
                'label' => $akun->nama.' ('.$peran.' #'.$akun->id_user.')'];
        }
    }
    $pengaju = auth()->user()?->dosen?->nama ?? auth()->user()?->email ?? 'Pengaju';

    $inputClass   = 'h-11 w-full rounded-lg border border-gray-200 bg-white px-3.5 text-[15px] text-gray-900 placeholder:text-gray-400';
    $selectClass  = 'h-11 w-full appearance-none rounded-lg border border-gray-200 bg-white pr-10 pl-3.5 text-[15px] text-gray-900';
    $labelClass   = 'text-[15px] font-medium';
    $sectionClass = 'flex flex-col gap-4.5 rounded-lg border border-gray-200 bg-white p-4.5';
    $numClass     = 'flex size-[26px] shrink-0 items-center justify-center rounded-full bg-brand text-[13px] font-semibold text-white';
    $chevron      = '<svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
@endphp

@section('content')

    <div class="flex flex-col gap-1.5">
        <h1 class="text-4xl font-bold tracking-tight">Ajukan Kegiatan</h1>
        <p class="text-2xl text-gray-400">Dashboard / Kegiatan / Ajukan</p>
    </div>

    {{--
        Form ini memakai Alpine.js (lihat layouts/app.blade.php) untuk hal-hal kecil:
        anggota dan dokumen bisa ditambah / dihapus, tanggal selesai tidak boleh sebelum tanggal mulai.
        enctype="multipart/form-data" wajib supaya file bisa dikirim ke backend.
        Atribut name="..." sudah disiapkan supaya backend nanti tinggal membaca datanya.
    --}}
    <form x-data="formKegiatan(@js($kandidat), @js($pengaju), @js($medanKategori), @js($awal))" x-on:submit.prevent="simpan()"
          method="POST" action="#" enctype="multipart/form-data"
          class="flex flex-col gap-5 rounded-lg bg-white p-4.5 shadow-sm">
        @csrf
        <ul x-show="pesanValidasi.length" x-cloak role="alert" class="list-disc rounded-md bg-red-50 py-2 pl-8 text-sm text-red-800">
            <template x-for="(pesan, i) in pesanValidasi" :key="i"><li x-text="pesan"></li></template>
        </ul>

        {{-- 1. INFORMASI KEGIATAN --}}
        <section class="{{ $sectionClass }}" aria-labelledby="h-info">
            <div class="flex items-center gap-2.5">
                <span class="{{ $numClass }}">1</span>
                <h2 id="h-info" class="text-[15px] font-semibold">Informasi Kegiatan</h2>
            </div>

            <div class="grid grid-cols-1 gap-4.5 md:grid-cols-2">
                <div class="flex flex-col gap-2">
                    <label for="kategori" class="{{ $labelClass }}">Kategori <span class="text-red-500" aria-label="wajib">*</span></label>
                    <div class="relative">
                        <select id="kategori" name="id_kategori" required x-model="kategoriId" class="{{ $selectClass }}">
                            <option value="">Pilih kategori</option>
                            <template x-for="opsi in daftarKategori" :key="opsi.id_kategori">
                                <option :value="opsi.id_kategori" x-text="opsi.nama_kategori"></option>
                            </template>
                        </select>
                        {!! $chevron !!}
                        <p x-show="pesanKategori" x-text="pesanKategori" role="status"></p>
                        <p class="mt-1 text-xs text-gray-500">Pilih kategori Penelitian untuk memuat isian tambahan yang sudah diatur admin.</p>
                    </div>
                </div>
                <div class="flex flex-col gap-2">
                    <label for="jenis" class="{{ $labelClass }}">Jenis kegiatan</label>
                    <div class="relative">
                        <input id="jenis" name="jenis_kegiatan" readonly :value="pilihan?.jenis || ''" class="{{ $inputClass }}">
                    </div>
                </div>

                <div class="flex flex-col gap-2 md:col-span-2">
                    <label for="nama" class="{{ $labelClass }}">
                        <span x-text="judulAdmin?.input || 'Nama kegiatan'">Nama kegiatan</span>
                        <span class="text-red-500" aria-label="wajib">*</span>
                    </label>
                    <input id="nama" name="nama_kegiatan" type="text" required
                           x-model="judulKegiatan" placeholder="Seminar nasional AI 2026" class="{{ $inputClass }}">
                    <template x-if="judulAdmin">
                        <input type="hidden" :name="`detail[${judulAdmin.input}]`" :value="judulKegiatan">
                    </template>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="penyelenggara" class="{{ $labelClass }}"><span x-text="labelPenyelenggara">Penyelenggara</span> <span class="text-red-500" aria-label="wajib">*</span></label>
                    <input id="penyelenggara" name="penyelenggara" type="text" required
                           :placeholder="placeholderPenyelenggara" placeholder="Nama institusi" class="{{ $inputClass }}">
                </div>
                <div class="flex flex-col gap-2">
                    <label for="tahun" class="{{ $labelClass }}">Tahun penyelenggaraan</label>
                    <div class="relative">
                        <select id="tahun" name="tahun_penyelenggaraan" class="{{ $selectClass }}">
                            @foreach ([2024, 2025, 2026, 2027] as $t)
                                <option value="{{ $t }}" @selected($t === 2026)>{{ $t }}</option>
                            @endforeach
                        </select>
                        {!! $chevron !!}
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="mulai" class="{{ $labelClass }}">Tanggal mulai <span class="text-red-500" aria-label="wajib">*</span></label>
                    <input id="mulai" name="tanggal_mulai" type="date" required x-model="mulai" class="{{ $inputClass }}">
                </div>
                <div class="flex flex-col gap-2">
                    <label for="selesai" class="{{ $labelClass }}">Tanggal selesai <span class="text-red-500" aria-label="wajib">*</span></label>
                    {{-- tidak boleh sebelum tanggal mulai --}}
                    <input id="selesai" name="tanggal_selesai" type="date" required x-model="selesai" :min="mulai" class="{{ $inputClass }}">
                </div>

                {{-- Isian admin dirender dalam grid yang sama dengan form kegiatan --}}
                @include('dosen.kegiatan._detail-kategori')

                <template x-for="f in isianAdminTampil" :key="f.id_isian_kategori">
                    <div class="flex flex-col gap-2"
        :class="(() => {
         const lebar = x => x.jenis_input === 'berkas';
         if (lebar(f)) return 'md:col-span-2';
         let c = 0;
         for (const x of isianAdminTampil) { if (x === f) break; c = lebar(x) ? 0 : (c + 1) % 2; }
         return (isianAdminTampil[isianAdminTampil.length - 1] === f && c === 0) ? 'md:col-span-2' : '';
        })()">
                        <label class="{{ $labelClass }}" :for="`isian-admin-${f.id_isian_kategori}`">
                            <span x-text="f.input"></span>
                            <span x-show="f.wajib" class="text-red-600">*</span>
                        </label>

                        <template x-if="f.jenis_input === 'berkas'">
                            <p class="rounded-md border border-gray-200 bg-white px-3.5 py-3 text-sm text-gray-600">
                                Tambahkan dokumen ini pada bagian Dokumen Pendukung di bawah menggunakan tautan berkas.
                            </p>
                        </template>

                        <template x-if="f.jenis_input !== 'berkas'">
                            <div class="flex flex-col gap-2">
                                <template x-for="(jawaban, index) in jawabanAdmin[f.id_isian_kategori]" :key="`${f.id_isian_kategori}-${index}`">
                                    <div>
                                        <template x-if="f.jenis_input === 'ranah'">
                                            <input :id="`isian-admin-${f.id_isian_kategori}-${index}`"
                                                   :name="Number(f.jumlah_isian) === 0 ? `detail[${f.input}][]` : `detail[${f.input}]`"
                                                   type="text" readonly :required="f.wajib"
                                                   :value="nilaiRanah" placeholder="Terisi otomatis dari skim"
                                                   class="{{ $inputClass }} bg-gray-50 text-gray-500">
                                        </template>
                                        <template x-if="!f.pilihan?.length && ['skim', 'penelitian_sebelumnya'].includes(f.jenis_input)">
                                            <div class="relative">
                                                <select :id="`isian-admin-${f.id_isian_kategori}-${index}`"
                                                        :name="Number(f.jumlah_isian) === 0 ? `detail[${f.input}][]` : `detail[${f.input}]`"
                                                        disabled class="{{ $selectClass }} text-gray-500">
                                                    <option value="" x-text="`Belum ada opsi ${f.input.toLowerCase()}`"></option>
                                                </select>
                                                {!! $chevron !!}
                                            </div>
                                        </template>
                                        <template x-if="f.pilihan?.length">
                                            <div class="relative">
                                                <select :id="`isian-admin-${f.id_isian_kategori}-${index}`"
                                                        :name="Number(f.jumlah_isian) === 0 ? `detail[${f.input}][]` : `detail[${f.input}]`"
                                                        :required="f.wajib && (Number(f.jumlah_isian) !== 0 || index === 0)"
                                                        :value="jawaban"
                                                        x-on:change="jawabanAdmin[f.id_isian_kategori][index] = $event.target.value"
                                                        class="{{ $selectClass }}">
                                                    <option value="" x-text="`Pilih ${f.input.toLowerCase()}`"></option>
                                                    <template x-for="(opsi, opsiIndex) in f.pilihan" :key="opsi.nilai ?? opsiIndex">
                                                        <option :value="opsi.nilai ?? opsi" x-text="opsi.label ?? opsi"></option>
                                                    </template>
                                                </select>
                                                {!! $chevron !!}
                                            </div>
                                        </template>
                                        <template x-if="!f.pilihan?.length && f.jenis_input === 'paragraf'">
                                            <textarea :id="`isian-admin-${f.id_isian_kategori}-${index}`"
                                                      :name="Number(f.jumlah_isian) === 0 ? `detail[${f.input}][]` : `detail[${f.input}]`"
                                                      rows="3" :required="f.wajib && (Number(f.jumlah_isian) !== 0 || index === 0)"
                                                      :value="jawaban"
                                                      x-on:input="jawabanAdmin[f.id_isian_kategori][index] = $event.target.value"
                                                      class="w-full rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-[15px] text-gray-900"></textarea>
                                        </template>
                                        <template x-if="!f.pilihan?.length && f.jenis_input === 'rupiah'">
                                            <input :id="`isian-admin-${f.id_isian_kategori}-${index}`"
                                                   :name="Number(f.jumlah_isian) === 0 ? `detail[${f.input}][]` : `detail[${f.input}]`"
                                                   type="text" inputmode="numeric" placeholder="Rp"
                                                   :required="f.wajib && (Number(f.jumlah_isian) !== 0 || index === 0)"
                                                   :value="jawaban"
                                                   x-on:input="jawabanAdmin[f.id_isian_kategori][index] = $event.target.value = $event.target.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                                                   class="{{ $inputClass }}">
                                        </template>
                                        <template x-if="!f.pilihan?.length && !['paragraf', 'ranah', 'rupiah', 'skim', 'penelitian_sebelumnya'].includes(f.jenis_input)">
                                            <input :id="`isian-admin-${f.id_isian_kategori}-${index}`"
                                                   :name="Number(f.jumlah_isian) === 0 ? `detail[${f.input}][]` : `detail[${f.input}]`"
                                                   :type="f.jenis_input === 'angka' ? 'number' : (f.jenis_input === 'tanggal' ? 'date' : 'text')"
                                                   :inputmode="f.jenis_input === 'angka' ? 'numeric' : null"
                                                   :min="f.jenis_input === 'angka' ? 0 : null"
                                                   :required="f.wajib && (Number(f.jumlah_isian) !== 0 || index === 0)"
                                                   :value="jawaban"
                                                   x-on:input="jawabanAdmin[f.id_isian_kategori][index] = $event.target.value"
                                                   class="{{ $inputClass }}">
                                        </template>
                                        <button x-show="Number(f.jumlah_isian) === 0 && index > 0" type="button"
                                                x-on:click="jawabanAdmin[f.id_isian_kategori].splice(index, 1)"
                                                class="mt-1 text-xs text-red-600 hover:underline">
                                            Hapus jawaban
                                        </button>
                                    </div>
                                </template>
                                <button x-show="Number(f.jumlah_isian) === 0" type="button"
                                        x-on:click="jawabanAdmin[f.id_isian_kategori].push('')"
                                        class="w-fit text-sm font-medium text-brand hover:underline">
                                    + Tambah jawaban
                                </button>
                            </div>
                        </template>
                    </div>
                </template>
                <p x-show="isianLoading" x-cloak class="md:col-span-2 text-sm text-gray-500" role="status">Memuat isian kategori…</p>
                <p x-show="isianError" x-cloak class="md:col-span-2 text-sm text-red-600" role="alert" x-text="isianError"></p>
            </div>
        </section>

        {{-- 2. ANGGOTA KEGIATAN --}}
        {{-- Untuk kategori Lomba, kartu ini hanya ada kalau bentuk keikutsertaan = Tim (lihat perluAnggota). --}}
        <template x-if="perluAnggota">
        <section class="{{ $sectionClass }}" aria-labelledby="h-anggota">
            <div class="flex items-center gap-2.5">
                <span class="{{ $numClass }}">2</span>
                <h2 id="h-anggota" class="text-[15px] font-semibold">Anggota Kegiatan</h2>
            </div>

            <div class="flex flex-wrap gap-3">
                <div class="relative min-w-56 flex-[1_1_260px]">
                    <label for="cari" class="sr-only">Cari dosen atau mahasiswa</label>
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21"/></svg>
                    <input id="cari" type="text" list="daftar-kandidat" x-model="cari"
                           x-on:keydown.enter.prevent="tambah()"
                           placeholder="Cari dosen atau mahasiswa..." class="{{ $inputClass }} pl-10">
                    <datalist id="daftar-kandidat">
                        @foreach ($kandidat as $akun)
                            <option value="{{ $akun['label'] }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div class="relative w-full sm:w-44">
                    <label for="status-anggota" class="sr-only">Status anggota</label>
                    <input id="status-anggota" :value="calon?.status || ''" readonly placeholder="Status anggota" class="{{ $inputClass }}">
                </div>

                <button type="button" x-on:click="tambah()"
                        class="flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-brand px-5 text-base font-medium text-white hover:bg-blue-700">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah Anggota
                </button>
            </div>

            <template x-if="errorAnggota">
                <p role="alert" class="text-sm text-red-600" x-text="errorAnggota"></p>
            </template>

            <div class="overflow-x-auto rounded-md border border-gray-300">
                <table class="w-full min-w-[480px] border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-100 text-left">
                            <th scope="col" class="w-1/3 px-2.5 py-2.5 font-medium">Nama Anggota</th>
                            <th scope="col" class="w-1/3 px-2.5 py-2.5 font-medium">Status</th>
                            <th scope="col" class="w-1/3 px-2.5 py-2.5 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(a, i) in anggota" :key="a.id_user">
                            <tr class="border-t border-gray-300">
                                <td class="px-2.5 py-2.5">
                                    <span x-text="a.nama"></span>
                                    {{-- data yang dikirim ke backend --}}
                                    <input type="hidden" :disabled="a.kunci" :name="`anggota[${i}][id_user]`" :value="a.id_user">
                                </td>
                                <td class="px-2.5 py-2.5" x-text="a.status"></td>
                                <td class="px-2.5 py-1.5">
                                    {{-- akun yang login (pengaju) tidak bisa dihapus --}}
                                    <template x-if="!a.kunci">
                                        <button type="button" x-on:click="hapus(i)" :aria-label="`Hapus ${a.nama}`"
                                                class="flex size-8 cursor-pointer items-center justify-center rounded-lg bg-red-100 text-red-500 hover:bg-red-200">
                                            <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12M10 11v5M14 11v5"/></svg>
                                        </button>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
        </template>

        {{-- 3. UNGGAH DOKUMEN --}}
        <section class="{{ $sectionClass }}" aria-labelledby="h-dokumen">
            <div class="flex items-center gap-2.5">
                <span class="{{ $numClass }}" x-text="perluAnggota ? 3 : 2">3</span>
                <h2 id="h-dokumen" class="text-[15px] font-semibold">Dokumen Pendukung</h2>
            </div>

            <template x-for="f in dokumenAdminTampil" :key="f.id_isian_kategori">
                <p class="rounded-md border border-blue-100 bg-blue-50/50 px-3.5 py-3 text-sm text-gray-700">
                    Dokumen kategori: <strong x-text="f.input"></strong>
                    <span x-show="f.wajib" class="text-red-600">*</span>
                    <span> — masukkan tautannya di bawah.</span>
                </p>
            </template>

            <template x-for="(d, i) in dokumen" :key="d.id">
                <div class="overflow-hidden rounded-lg border border-gray-200">
                    <div class="flex items-center justify-between gap-3 bg-[#02215c] px-3.5 py-3 text-white">
                        <h3 class="text-sm font-semibold" x-text="`Dokumen ${i + 1}`"></h3>
                        {{-- dokumen pertama tidak bisa dihapus --}}
                        <template x-if="i > 0">
                            <button type="button" x-on:click="hapusDokumen(i)" :aria-label="`Hapus Dokumen ${i + 1}`"
                                    class="flex cursor-pointer items-center gap-1.5 rounded-md bg-red-500 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-red-600">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12M10 11v5M14 11v5"/></svg>
                                Hapus
                            </button>
                        </template>
                    </div>

                    <div class="flex flex-col gap-4 p-3.5">
                        <div class="grid grid-cols-1 gap-4.5 md:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <label :for="`nama-${d.id}`" class="{{ $labelClass }}">Nama dokumen <span class="text-red-500" aria-label="wajib">*</span></label>
                                <input :id="`nama-${d.id}`" :name="`dokumen[${i}][nama]`" type="text" required x-model="d.nama"
                                       placeholder="Contoh : Proposal kegiatan" class="{{ $inputClass }}">
                            </div>
                            <div class="flex flex-col gap-2">
                                <label :for="`jenis-${d.id}`" class="{{ $labelClass }}">Jenis dokumen <span class="text-red-500" aria-label="wajib">*</span></label>
                                <div class="relative">
                                    <select :id="`jenis-${d.id}`" :name="`dokumen[${i}][jenis]`" required x-model="d.jenis" class="{{ $selectClass }}">
                                        <option value="">Pilih jenis dokumen</option>
                                        <option>Proposal</option>
                                        <option>Surat Tugas</option>
                                        <option>Sertifikat</option>
                                        <option>Laporan</option>
                                        <option>Dokumentasi</option>
                                        <option>Lainnya</option>
                                    </select>
                                    {!! $chevron !!}
                                </div>
                            </div>
                        </div>

                        <!-- <div class="flex flex-col gap-2">
                            <label :for="`ket-${d.id}`" class="{{ $labelClass }}">Keterangan</label>
                            <textarea :id="`ket-${d.id}`" :name="`dokumen[${i}][keterangan]`" rows="3" x-model="d.keterangan"
                                      placeholder="Keterangan singkat tentang dokumen ini"
                                      class="w-full resize-y rounded-lg border border-gray-200 bg-white px-3.5 py-2.5 text-[15px] text-gray-900 placeholder:text-gray-400"></textarea>
                        </div> -->

                        <div class="flex flex-col gap-2">
                            <label :for="`tautan-${d.id}`" class="{{ $labelClass }}">Tautan dokumen <span class="text-red-500" aria-label="wajib">*</span></label>
                            <input :id="`tautan-${d.id}`" :name="`dokumen[${i}][tautan]`" type="url" required x-model="d.tautan"
                                   placeholder="https://drive.google.com/..." class="{{ $inputClass }}">
                            <p class="text-[13px] text-gray-500">Tempel tautan Google Drive, OneDrive, atau cloud lain. Pastikan akses tautan dibuka untuk yang memiliki tautan.</p>
                        </div>
                    </div>
                </div>
            </template>

            <div>
                <button type="button" x-on:click="tambahDokumen()"
                        class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-md border border-brand bg-white px-4 text-[15px] text-brand hover:bg-blue-50">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah dokumen
                </button>
            </div>
        </section>

        {{-- TOMBOL --}}
        <div class="flex flex-wrap items-center justify-end gap-3 pt-4">
            <a href="{{ route('dosen.kegiatan.index') }}"
               class="flex h-11 items-center rounded-md bg-red-500 px-6 text-base text-white hover:bg-red-600">Batal</a>
            <button type="submit"
                    class="h-11 cursor-pointer rounded-md bg-brand px-6 text-base text-white hover:bg-blue-700">Simpan</button>
        </div>
    </form>

@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('formKegiatan', (kandidat, pengaju, medanKategori, awal) => ({
            mulai: '', selesai: '',

            // Field Penelitian/Pengabdian dimuat langsung dari pengaturan admin.
            medanKategori,
            daftarKategori: [],
            kategoriId: '',
            judulKegiatan: '',
            isianAdmin: [],
            jawabanAdmin: {},
            isianLoading: false,
            isianError: '',
            requestIsian: 0,
            get pilihan() { return this.daftarKategori.find(k => String(k.id_kategori) === String(this.kategoriId)); },
            get kategori() { return this.pilihan?.modul || ''; },
            get judulAdmin() {
                return this.isianAdmin.find(f => ['judul', 'judul_penelitian', 'nama_kegiatan'].includes(this.normalisasiNamaIsian(f.input)));
            },
            normalisasiNamaIsian(nama) {
                return String(nama || '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
            },
            get isianAdminTampil() {
                const sudahAda = new Set([
                    'penyelenggara', 'afiliasi', 'tahun_penyelenggaraan', 'tanggal_mulai', 'tanggal_selesai',
                    'judul', 'judul_penelitian', 'nama_kegiatan',
                ]);
                return this.isianAdmin.filter(f => {
                    const nama = this.normalisasiNamaIsian(f.input);
                    return f.jenis_input !== 'berkas' && !sudahAda.has(nama);
                });
            },
            get dokumenAdminTampil() {
                return this.isianAdmin.filter(f => f.jenis_input === 'berkas');
            },
            get nilaiRanah() {
                const skim = this.isianAdmin.find(f => this.normalisasiNamaIsian(f.input) === 'skim');
                const nilai = this.jawabanAdmin[skim?.id_isian_kategori]?.[0];
                return skim?.pilihan?.find(option => String(option.nilai) === String(nilai))?.label || '';
            },
            async muatIsianAdmin(id) {
                const permintaan = ++this.requestIsian;
                this.isianAdmin = [];
                this.jawabanAdmin = {};
                this.isianError = '';
                if (!id) {
                    this.isianLoading = false;
                    return;
                }

                this.isianLoading = true;
                try {
                    const response = await fetch(`/api/v1/kategori-kegiatan/${encodeURIComponent(id)}`, {
                        headers: {Accept: 'application/json'},
                        credentials: 'same-origin',
                    });
                    const hasil = await response.json();
                    if (!response.ok) throw new Error(hasil.message || 'Isian kategori gagal dimuat.');
                    if (permintaan !== this.requestIsian || String(this.kategoriId) !== String(id)) return;

                    this.isianAdmin = Array.isArray(hasil.data?.isian) ? hasil.data.isian : [];
                    this.jawabanAdmin = Object.fromEntries(this.isianAdmin.map(f => [f.id_isian_kategori, ['']]));
                    const dokumenProposal = this.dokumenAdminTampil[0];
                    this.dokumen = [{
                        id: 1,
                        nama: dokumenProposal?.input || '',
                        jenis: dokumenProposal ? 'Proposal' : '',
                        keterangan: '',
                        tautan: '',
                    }];
                    this.nextId = 2;
                } catch (error) {
                    if (permintaan === this.requestIsian) {
                        this.isianError = error.message || 'Isian kategori gagal dimuat.';
                    }
                } finally {
                    if (permintaan === this.requestIsian) this.isianLoading = false;
                }
            },
            async muatKategori() {
                try {
                    let page = 1;
                    const opsi = [];
                    while (true) {
                        const response = await fetch('/api/v1/kategori-kegiatan?jenis=Kegiatan+Dosen&per_page=100&page=' + page, {
                            headers: {Accept: 'application/json'},
                            credentials: 'same-origin',
                        });
                        const hasil = await response.json();
                        if (!response.ok) throw new Error(hasil.message || 'Kategori gagal dimuat.');
                        for (const k of hasil.data) {
                            const modul = ['Penelitian', 'Pengabdian'].find(nama => k.nama_kategori.toLowerCase().startsWith(nama.toLowerCase()));
                            if (modul) opsi.push({...k, modul});
                        }
                        if (page >= hasil.meta.last_page) break;
                        page++;
                    }
                    this.daftarKategori = opsi;
                    if (!opsi.length) this.pesanKategori = 'Kategori penelitian dan pengabdian belum tersedia.';
                } catch (error) {
                    this.pesanKategori = 'Gagal memuat master kategori. Muat ulang halaman untuk mencoba lagi.';
                }
            },
            pesanKategori: '',
            nilai: { ...awal.nilai },
            // Kartu Anggota: selalu ada, kecuali kategori Lomba yang bentuknya belum / bukan Tim
            get perluAnggota() { return this.kategori !== 'Lomba' || this.nilai.bentuk === 'Tim'; },
            get medan() {
                if (['Penelitian', 'Pengabdian'].includes(this.kategori)) return [];
                return (this.medanKategori[this.kategori] || {}).medan || [];
            },
            get labelPenyelenggara() { return ((this.medanKategori[this.kategori] || {}).penyelenggara || {}).label || 'Penyelenggara'; },
            get placeholderPenyelenggara() { return ((this.medanKategori[this.kategori] || {}).penyelenggara || {}).placeholder || 'Nama institusi'; },

            // Anggota: akun yang login (pengaju) selalu ada dan terkunci. Anggota lain kosong di awal.
            anggota: [
                { id_user: @js(auth()->id()), nama: pengaju, status: 'Dosen', kunci: true },
            ],
            cari: '',
            get calon() { return kandidat.find(a => a.label === this.cari.trim()); },
            errorAnggota: '',

            init() {
                this.muatKategori();
                this.$watch('kategoriId', id => {
                    this.nilai = {};
                    this.muatIsianAdmin(id);
                });
            },

            tambah() {
                const calon = this.calon;
                if (!calon) {
                    this.errorAnggota = 'Pilih akun dari daftar dosen atau mahasiswa.';
                    return;
                }
                if (this.anggota.some(a => Number(a.id_user) === Number(calon.id_user))) {
                    this.errorAnggota = 'Anggota ini sudah ada di daftar.';
                    return;
                }
                this.anggota.push({ ...calon, kunci: false });
                this.cari = '';
                this.errorAnggota = '';
            },
            hapus(i) { this.anggota.splice(i, 1); },

            // Dokumen. Dokumen 1 selalu ada, sisanya bisa ditambah / dihapus.
            nextId: 2,
            dokumen: [
                { id: 1, nama: '', jenis: '', keterangan: '', tautan: '' },
            ],
            tambahDokumen() {
                this.dokumen.push({ id: this.nextId++, nama: '', jenis: '', keterangan: '', tautan: '' });
            },
            hapusDokumen(i) { this.dokumen.splice(i, 1); },

            pesanValidasi: [],
            sedangMenyimpan: false,
            async simpan() {
                if (this.sedangMenyimpan) return;
                if (this.isianLoading || this.isianError) {
                    this.$dispatch('tampil-alert', {
                        tipe: 'error',
                        judul: 'Isian kategori belum siap',
                        pesan: this.isianError || 'Tunggu sampai isian kategori selesai dimuat.',
                    });
                    return;
                }

                // Ambil seluruh isi <form> secara otomatis (termasuk inputan detail[...], anggota, dokumen)
                const formElement = this.$el;
                const formData = new FormData(formElement);

                // ID kategori berasal dari master Kelompok 1.
                if (['Penelitian', 'Pengabdian'].includes(this.kategori)) {
                    const sebelumnya = this.isianAdmin.find(f => this.normalisasiNamaIsian(f.input) === 'penelitian_sebelumnya');
                    const idSebelumnya = sebelumnya && this.jawabanAdmin[sebelumnya.id_isian_kategori]?.[0];
                    if (idSebelumnya) formData.set('id_kegiatan_sebelumnya', idSebelumnya);
                }
                const url = '/api/v1/dosen/' + (this.kategori === 'Penelitian' ? 'penelitian' : 'pengabdian');

                this.pesanValidasi = [];
                this.sedangMenyimpan = true;
                try {
                    if (!['Penelitian', 'Pengabdian'].includes(this.kategori)) {
                        throw new Error('Penyimpanan kategori ini belum tersedia pada form ini.');
                    }
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('input[name="_token"]')?.value || ''
                        },
                        body: formData
                    });

                    const result = await response.json();

                    if (!response.ok) {
                        if (response.status === 422) {
                            this.pesanValidasi = Object.entries(result.errors || {}).flatMap(([kolom, pesan]) => {
                                const label = kolom.split('.').map(bagian =>
                                    /^\d+$/.test(bagian) ? Number(bagian) + 1 : bagian.replaceAll('_', ' ')
                                ).join(' ');
                                return [].concat(pesan).map(teks => label + ': ' + teks);
                            });
                        }
                        throw new Error(this.pesanValidasi[0] || result.message || 'Terjadi kesalahan validasi saat menyimpan.');
                    }

                    window.location.assign(@js(url('/pengajuan/dosen')) + '/' + result.data.id_kegiatan);

                    this.$dispatch('tampil-alert', {
                        tipe: 'sukses',
                        judul: 'Data berhasil disimpan',
                        pesan: result.message || 'Data kegiatan berhasil disimpan.'
                    });

                } catch (error) {
                    this.$dispatch('tampil-alert', {
                        tipe: 'error',
                        judul: 'Gagal menyimpan data',
                        pesan: error.message
                    });
                } finally {
                    this.sedangMenyimpan = false;
                }
            },
        }));
    });
</script>
@endpush
