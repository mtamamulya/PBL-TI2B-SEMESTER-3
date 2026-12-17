{{--
    resources/views/admin/kegiatan-tambah.blade.php
    Form Tambah Kegiatan Admin dan Kaprodi, dengan kolom dari master kategori.
--}}
@extends(request()->routeIs('kaprodi.*') ? 'layouts.kaprodi' : 'layouts.admin')

@section('title', 'Tambah Kegiatan')

@php
    $isKaprodi = request()->routeIs('kaprodi.*');
    $card   = 'flex flex-col gap-4 rounded-lg border border-black/[0.06] bg-white p-4';
    $label  = 'text-base font-medium text-[#0A0A0A]';
    $field  = 'h-10 w-full rounded-lg border border-[#E8E8EC] bg-white px-3 text-base text-[#2E2E2E] outline-none placeholder:text-[#A8A8A8] focus:border-[#2277FF]';
    $select = $field.' appearance-none pr-10';
    $error  = 'text-sm text-[#FF3F3F]';
    $chev   = '<svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6 -6" /></svg>';
@endphp

@section('content')
<main class="flex flex-col gap-8 px-4 py-8 sm:px-6">
    <div class="flex flex-col gap-2">
        <h1 class="text-[32px] font-bold leading-[38px] tracking-[-0.2px]">Tambah Kegiatan</h1>
        <x-admin.breadcrumb :items="[
            ['Dashboard', $isKaprodi ? 'kaprodi.dashboard' : 'admin.dashboard'],
            ['Kegiatan', $isKaprodi ? 'kaprodi.kegiatan.index' : 'admin.kegiatan.index'],
            ['Tambah'],
        ]" />
    </div>

    <form method="POST" action="{{ route($isKaprodi ? 'kaprodi.kegiatan.store' : 'admin.kegiatan.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6 rounded-lg bg-white p-4 shadow-sm sm:p-6" novalidate>
        @csrf
        <input type="hidden" name="isian_dinamis" value="1">

        {{-- ============ 1. Informasi Kegiatan ============ --}}
        <section class="{{ $card }}">
            <div class="flex items-center gap-[11px]">
                <span class="flex size-6 items-center justify-center rounded-full bg-[#2277FF] text-sm font-semibold text-white">1</span>
                <h2 class="text-sm font-semibold text-[#0A0A0A]">Informasi Kegiatan</h2>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="flex min-w-0 flex-col gap-2">
                    <label for="id_kategori" class="{{ $label }}">Kategori</label>
                    <div class="relative">
                        <select id="id_kategori" name="id_kategori" class="{{ $select }}">
                            <option value="">Pilih kategori</option>
                            @foreach (collect($kategori)->groupBy(fn ($k) => $k['jenis'] ?? 'Lainnya') as $jenis => $items)
                                <optgroup label="{{ $jenis }}">
                                    @foreach ($items as $k)
                                        <option value="{{ $k['id_kategori'] }}" data-jenis="{{ $jenis }}" @disabled(!$k['langsung']) @selected($k['langsung'] && (string) old('id_kategori') === (string) $k['id_kategori'])>{{ $k['nama_kategori'] }}{{ $k['langsung'] ? '' : ' (Butuh surat)' }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        {!! $chev !!}
                    </div>
                    @error('id_kategori') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    @if (!collect($kategori)->contains('langsung', true))
                        <p class="text-sm text-[#52525B]">
                            Belum ada kategori "Langsung kegiatan".
                            @if (request()->routeIs('admin.*'))
                                <a class="font-medium text-[#1B65DB] underline" href="{{ route('admin.kegiatan.kategori-kegiatan.create', ['kebutuhan' => 'kegiatan']) }}">Tambah kategori langsung</a>
                            @else
                                Minta admin menambahkan kategori tersebut.
                            @endif
                        </p>
                    @endif
                    @if (collect($kategori)->contains('langsung', false))
                        <p class="text-sm text-[#52525B]">Kategori "Butuh surat" harus melalui pengajuan dan persetujuan terlebih dahulu.</p>
                    @endif
                </div>

                <div class="flex min-w-0 flex-col gap-2">
                    <label for="jenis_kegiatan_tampil" class="{{ $label }}">Jenis kegiatan <span class="text-[#A8A8A8]">(otomatis dari kategori)</span></label>
                    <input id="jenis_kegiatan_tampil" type="text" value="{{ old('jenis_kegiatan') }}" placeholder="Pilih kategori dulu" readonly tabindex="-1" class="{{ $field }} cursor-not-allowed bg-[#F5F5F7]">
                    @error('jenis_kegiatan') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex min-w-0 flex-col gap-2">
                <label for="nama_kegiatan" class="{{ $label }}">Nama kegiatan</label>
                <input id="nama_kegiatan" name="nama_kegiatan" type="text" value="{{ old('nama_kegiatan') }}" placeholder="Contoh: Seminar Nasional AI 2026" class="{{ $field }}">
                @error('nama_kegiatan') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>

            {{-- Pemilik kegiatan: ketik minimal 1 huruf --}}
            <div id="bagianPemilik" class="relative hidden space-y-2">
                <label for="pemilik_cari" class="{{ $label }}">Pemilik kegiatan (opsional)</label>
                <input type="hidden" id="pemilik" name="pemilik" value="" disabled>
                <div class="relative">
                    <input id="pemilik_cari" type="search" autocomplete="off"
                           placeholder="Ketik minimal 1 huruf nama, NIM, atau NIP..."
                           aria-describedby="pemilik-petunjuk"
                           aria-autocomplete="list"
                           aria-controls="pemilik_hasil"
                           class="{{ $field }} pr-10" disabled>
                    <button type="button" id="pemilik_hapus" aria-label="Hapus pemilik kegiatan"
                            class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-lg font-semibold leading-none text-[#8A8A90] hover:text-[#E5484D]">×</button>
                </div>
                <ul id="pemilik_hasil" role="listbox" aria-label="Hasil pencarian pemilik kegiatan"
                    class="hidden max-h-60 overflow-y-auto rounded-lg border border-[#E8E8EC] bg-white shadow-sm"></ul>
                <p id="pemilik_status" class="hidden text-sm text-[#6E6E76]" role="status"></p>
                <p id="pemilik-petunjuk" class="text-sm text-[#6E6E76]">Jika dikosongkan, akun Anda tercatat sebagai pencatat kegiatan.</p>
                @error('pemilik') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col gap-2">
                <p id="statusIsianKategori" class="text-sm text-[#6E6E76]" role="status"></p>
                <div id="isianKategori" class="grid gap-4 md:grid-cols-2"></div>
                <div id="galatIsianKategori">
                    @error('detail') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    @error('detail_jenis_dokumen') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    @error('anggota_tim') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    @error('api') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                <button type="button" id="muatUlangIsian" class="hidden self-start text-sm font-medium text-[#2277FF]">Coba lagi</button>
            </div>
        </section>

        {{-- Aksi --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route(request()->routeIs('kaprodi.*') ? 'kaprodi.kegiatan.index' : 'admin.kegiatan.index') }}" class="inline-flex h-10 items-center rounded-lg bg-[#FF3F3F] px-5 text-base font-medium text-white hover:bg-[#E63535]">Batal</a>
            <button type="submit" id="simpanKegiatan" disabled class="inline-flex h-10 items-center rounded-lg bg-[#2277FF] px-5 text-base font-medium text-white hover:bg-[#1A63D8] disabled:cursor-not-allowed disabled:opacity-50">Simpan</button>
        </div>
    </form>

    <template id="pilihPesertaKegiatan">
        <fieldset class="flex min-w-0 flex-col gap-3 rounded-lg border border-[#E8E8EC] p-3 md:col-span-2">
            <legend class="{{ $label }} px-1" data-judul></legend>
            <fieldset>
                <legend class="text-sm font-medium" data-judul-kelompok></legend>
                <div class="mt-2 flex flex-wrap gap-3" data-kelompok></div>
            </fieldset>
            <label class="flex flex-col gap-1 text-sm font-medium">Cari peserta satu per satu
                <input type="search" placeholder="Ketik minimal 1 huruf nama, NIM, atau NIP" class="{{ $field }}" data-cari>
            </label>
            <ul class="hidden max-h-60 overflow-y-auto rounded-lg border border-[#E8E8EC] bg-white" aria-label="Hasil pencarian peserta" data-kandidat></ul>
            <p class="hidden text-sm text-[#6E6E76]" role="status" data-status-cari></p>
            <ul class="space-y-1 text-sm" aria-label="Peserta yang ditambahkan satu per satu" data-peserta></ul>
            <p class="text-sm text-[#6E6E76]" aria-live="polite" data-jumlah></p>
            <div data-nilai></div>
            <p class="{{ $error }} hidden" role="alert" data-galat></p>
        </fieldset>
    </template>
</main>
@endsection

@push('scripts')
<script>
(function () {
    var KANDIDAT = {{ Illuminate\Support\Js::from($kandidat) }};
    var pemilikLama = {{ Illuminate\Support\Js::from(old('pemilik', '')) }};
    var jenisDokumenLama = {{ Illuminate\Support\Js::from(old('detail_jenis_dokumen', [])) }};
    var anggotaTimLama = {{ Illuminate\Support\Js::from(old('anggota_tim', [])) }};

    var $ = function (id) { return document.getElementById(id); };

    var FIELD = 'h-10 w-full rounded-lg border border-[#E8E8EC] bg-white px-3 text-base text-[#2E2E2E] outline-none placeholder:text-[#A8A8A8] focus:border-[#2277FF]';
    var LABEL = 'text-base font-medium text-[#0A0A0A]';

    var urlKategori = {{ Illuminate\Support\Js::from(route(request()->routeIs('kaprodi.*') ? 'kaprodi.kegiatan.create.kategori' : 'admin.kegiatan.create.kategori', ['id' => 0], false)) }};
    var kategoriLama = {{ Illuminate\Support\Js::from((string) old('id_kategori', '')) }};
    var jawabanLama = {{ Illuminate\Support\Js::from(old('detail', [])) }};
    var galatIsian = {{ Illuminate\Support\Js::from($errors->getBag('default')->messages()) }};
    var selKategori = $('id_kategori');
    var permintaanIsian = 0;

    // =========================================================================
    // 1. AUTOCOMPLETE PEMILIK KEGIATAN (KETIK MINIMAL 1 HURUF)
    // =========================================================================
    var tipePemilikAktif = null;
    var inputPemilik = $('pemilik');
    var cariPemilik = $('pemilik_cari');
    var hapusPemilik = $('pemilik_hapus');
    var hasilPemilik = $('pemilik_hasil');
    var statusPemilik = $('pemilik_status');

    function tutupHasilPemilik() {
        hasilPemilik.replaceChildren();
        hasilPemilik.classList.add('hidden');
        statusPemilik.textContent = '';
        statusPemilik.classList.add('hidden');
    }

    function formatLabelKandidat(k) {
        return k.nama + (k.identitas ? ' (' + k.identitas + ')' : '');
    }

    function pilihPemilik(kandidat) {
        inputPemilik.value = kandidat ? kandidat.key : '';
        cariPemilik.value = kandidat ? formatLabelKandidat(kandidat) : '';
        hapusPemilik.classList.toggle('hidden', !kandidat);
        tutupHasilPemilik();
    }

    function saringPemilik() {
        if (!tipePemilikAktif) return;
        inputPemilik.value = '';
        var q = cariPemilik.value.trim().toLowerCase();
        hapusPemilik.classList.toggle('hidden', q.length === 0);
        tutupHasilPemilik();
        if (q.length < 1) return;

        var cocok = KANDIDAT.filter(function (k) {
            if (k.tipe !== tipePemilikAktif) return false;
            return [k.nama, k.identitas].some(function (v) {
                return String(v ?? '').toLowerCase().includes(q);
            });
        }).slice(0, 25);

        if (!cocok.length) {
            statusPemilik.textContent = 'Tidak ada ' + tipePemilikAktif.toLowerCase() + ' yang cocok.';
            statusPemilik.classList.remove('hidden');
            return;
        }

        cocok.forEach(function (k) {
            var li = document.createElement('li');
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'block w-full px-3 py-2 text-left text-sm hover:bg-[#F1F6FF] focus:bg-[#F1F6FF]';
            btn.textContent = k.nama + (k.identitas ? ' · ' + k.identitas : '');
            btn.addEventListener('click', function () {
                pilihPemilik(k);
            });
            li.append(btn);
            hasilPemilik.append(li);
        });
        hasilPemilik.classList.remove('hidden');
    }

    cariPemilik.addEventListener('input', saringPemilik);
    cariPemilik.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            tutupHasilPemilik();
            return;
        }
        if (event.key !== 'ArrowDown' && event.key !== 'Enter') return;
        event.preventDefault();
        if (hasilPemilik.classList.contains('hidden')) saringPemilik();
        var awal = hasilPemilik.querySelector('button');
        if (!awal) return;
        if (event.key === 'Enter' && hasilPemilik.children.length === 1) awal.click();
        else awal.focus();
    });

    hasilPemilik.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            tutupHasilPemilik();
            cariPemilik.focus();
            return;
        }
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        event.preventDefault();
        var baris = event.target.closest('li');
        var berikutnya = event.key === 'ArrowDown' ? baris?.nextElementSibling : baris?.previousElementSibling;
        if (berikutnya) berikutnya.querySelector('button').focus();
        else if (event.key === 'ArrowUp') cariPemilik.focus();
    });

    hapusPemilik.addEventListener('click', function () {
        pilihPemilik(null);
        cariPemilik.focus();
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('#bagianPemilik')) {
            tutupHasilPemilik();
        }
    });

    function tampilPemilik(jenis, pulihkan) {
        tipePemilikAktif = { 'Kegiatan Dosen': 'Dosen', 'Kegiatan Mahasiswa': 'Mahasiswa' }[jenis] || null;
        $('bagianPemilik').classList.toggle('hidden', !tipePemilikAktif);
        inputPemilik.disabled = !tipePemilikAktif;
        cariPemilik.disabled = !tipePemilikAktif;
        pilihPemilik(null);

        if (!tipePemilikAktif) return;

        cariPemilik.placeholder = tipePemilikAktif === 'Dosen'
            ? 'Ketik minimal 1 huruf nama atau NIP dosen...'
            : 'Ketik minimal 1 huruf nama atau NIM mahasiswa...';

        if (pulihkan && pemilikLama) {
            var ketemu = KANDIDAT.find(function (k) {
                return k.tipe === tipePemilikAktif && k.key === pemilikLama;
            });
            if (ketemu) pilihPemilik(ketemu);
        }
    }

    // =========================================================================
    // 2. KARTU PESERTA / ANGGOTA KEGIATAN
    // =========================================================================
    function kartuPeserta(field, lama, errors, jenis, opsiTambahan) {
        opsiTambahan = opsiTambahan || {};
        var isVirtual = !!opsiTambahan.virtual;
        var kartu = $('pilihPesertaKegiatan').content.firstElementChild.cloneNode(true);
        var id = field.id_isian_kategori;
        var nama = isVirtual ? 'anggota_tim' : ('detail.' + id);
        var elemen = function (key) { return kartu.querySelector('[data-' + key + ']'); };

        elemen('judul').textContent = field.input + (field.wajib ? ' *' : ' (opsional)');
        var sumberLama = isVirtual ? (Array.isArray(lama) ? lama : []) : Object.values(lama[id] || {});
        var pilihan = new Set(sumberLama.filter(function (nilai) { return typeof nilai === 'string'; }));
        var aktif = KANDIDAT.filter(function (kandidat) { return kandidat.aktif; });
        var kegiatanDosen = jenis === 'Kegiatan Dosen';
        var pesertaAktif = new Set(aktif.map(function (kandidat) { return kandidat.key; }));
        var jumlahKelompok = new Map();

        function kelompokPeserta(kandidat) {
            if (kegiatanDosen) return kandidat.tipe === 'Dosen' ? 'SemuaDosen' : null;
            return kandidat.angkatan ? 'Angkatan:' + kandidat.angkatan : null;
        }

        elemen('judul-kelompok').textContent = kegiatanDosen ? 'Pilih dosen sekaligus' : 'Pilih angkatan';
        aktif.forEach(function (kandidat) {
            var key = kelompokPeserta(kandidat);
            if (key) jumlahKelompok.set(key, (jumlahKelompok.get(key) || 0) + 1);
        });

        Array.from(jumlahKelompok).sort(function (a, b) { return b[0].localeCompare(a[0]); }).forEach(function (baris) {
            var label = document.createElement('label');
            label.className = 'inline-flex items-center gap-2 text-sm';
            var kotak = document.createElement('input');
            kotak.type = 'checkbox';
            kotak.checked = pilihan.has(baris[0]);
            kotak.addEventListener('change', function () {
                if (kotak.checked) pilihan.add(baris[0]); else pilihan.delete(baris[0]);
                renderPilihan();
            });
            var namaKelompok = kegiatanDosen ? 'Semua Dosen (' + baris[1] + ' aktif)' : baris[0].split(':')[1] + ' (' + baris[1] + ' mahasiswa)';
            label.append(kotak, namaKelompok);
            elemen('kelompok').append(label);
        });

        if (!jumlahKelompok.size) {
            elemen('kelompok').textContent = kegiatanDosen ? 'Belum ada dosen aktif.' : 'Belum ada angkatan dengan mahasiswa aktif di prodi ini.';
        }

        var cari = elemen('cari'), hasil = elemen('kandidat'), statusCari = elemen('status-cari');
        function tutupHasil() {
            hasil.replaceChildren();
            hasil.classList.add('hidden');
            statusCari.textContent = '';
            statusCari.classList.add('hidden');
        }
        function cariKandidat() {
            var query = cari.value.trim().toLowerCase();
            tutupHasil();
            if (query.length < 1) return;

            var cocok = aktif.filter(function (kandidat) {
                return !pilihan.has(kandidat.key) && [kandidat.nama, kandidat.identitas].some(function (nilai) {
                    return String(nilai ?? '').toLowerCase().includes(query);
                });
            }).slice(0, 30);
            if (!cocok.length) {
                statusCari.classList.remove('hidden');
                statusCari.textContent = 'Tidak ada hasil. Peserta yang sudah dipilih secara manual tidak ditampilkan.';
                return;
            }
            cocok.forEach(function (kandidat) {
                var baris = document.createElement('li');
                var tombol = document.createElement('button');
                tombol.type = 'button';
                tombol.className = 'block w-full px-3 py-2 text-left text-sm hover:bg-[#F1F6FF] focus:bg-[#F1F6FF]';
                tombol.textContent = kandidat.nama + ' · ' + kandidat.tipe + (kandidat.identitas ? ' · ' + kandidat.identitas : '');
                tombol.addEventListener('click', function () {
                    pilihan.add(kandidat.key);
                    cari.value = '';
                    renderPilihan();
                    cari.focus();
                });
                baris.append(tombol);
                hasil.append(baris);
            });
            hasil.classList.remove('hidden');
        }
        function renderPilihan() {
            var manual = elemen('peserta'), nilai = elemen('nilai');
            manual.replaceChildren();
            nilai.replaceChildren();
            var jumlah = 0;
            aktif.forEach(function (kandidat) {
                var dipilihManual = pilihan.has(kandidat.key);
                var lewatKelompok = pilihan.has(kelompokPeserta(kandidat));
                if (dipilihManual || lewatKelompok) jumlah++;
                if (!dipilihManual) return;
                var item = document.createElement('li');
                var hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'ml-2 text-[#E5484D]';
                hapus.textContent = 'Hapus pilihan manual';
                hapus.setAttribute('aria-label', 'Hapus pilihan manual ' + kandidat.nama);
                hapus.addEventListener('click', function () { pilihan.delete(kandidat.key); renderPilihan(); });
                item.append(kandidat.nama + ' · ' + kandidat.tipe + (lewatKelompok ? ' (juga dipilih lewat kelompok)' : ''), hapus);
                manual.append(item);
            });
            Array.from(pilihan).filter(function (key) {
                return jumlahKelompok.has(key) || pesertaAktif.has(key);
            }).forEach(function (key, i) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = isVirtual ? ('anggota_tim[' + i + ']') : ('detail[' + id + '][' + i + ']');
                input.value = key;
                input.disabled = kartu.disabled;
                nilai.append(input);
            });
            elemen('jumlah').textContent = jumlah + ' peserta unik. Batalkan pilihan ' + (kegiatanDosen ? 'Semua Dosen' : 'angkatan') + ' untuk mengeluarkan peserta yang ditambahkan lewat pilihan itu.';
            cariKandidat();
        }
        cari.addEventListener('input', cariKandidat);
        cari.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') tutupHasil();
            if (event.key !== 'ArrowDown' && event.key !== 'Enter') return;
            event.preventDefault();
            if (hasil.classList.contains('hidden')) cariKandidat();
            var awal = hasil.querySelector('button');
            if (!awal) return;
            if (event.key === 'Enter' && hasil.children.length === 1) awal.click();
            else awal.focus();
        });
        hasil.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                tutupHasil();
                cari.focus();
                return;
            }
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
            event.preventDefault();
            var baris = event.target.closest('li');
            var berikutnya = event.key === 'ArrowDown' ? baris?.nextElementSibling : baris?.previousElementSibling;
            if (berikutnya) berikutnya.querySelector('button').focus();
            else if (event.key === 'ArrowUp') cari.focus();
        });
        var galat = Object.keys(errors).find(function (key) { return key === nama || key.startsWith(nama + '.'); });
        if (galat) {
            elemen('galat').textContent = errors[galat][0];
            elemen('galat').classList.remove('hidden');
        }
        renderPilihan();

        kartu.aturTampil = function (tampil) {
            kartu.classList.toggle('hidden', !tampil);
            kartu.disabled = !tampil;
            if (!tampil) {
                pilihan.clear();
                cari.value = '';
                tutupHasil();
                kartu.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = false; });
                renderPilihan();
            } else {
                renderPilihan();
            }
        };

        return kartu;
    }

    // =========================================================================
    // 3. KARTU ISIAN DINAMIS (TERMASUK TAUTAN / BERKAS + JENIS DOKUMEN)
    // =========================================================================
    function kartuIsian(field, lama, errors, lamaJenisDok) {
        var id = field.id_isian_kategori;
        var nama = 'detail.' + id;
        var namaJenisDok = 'detail_jenis_dokumen.' + id;
        var banyak = Number(field.jumlah_isian) === 0;
        var file = field.jenis_input === 'berkas';
        var tautan = field.jenis_input === 'tautan';
        var butuhJenisDokumen = file || tautan;

        var barisLama = lama[id] && typeof lama[id] === 'object' ? lama[id] : {};
        var barisJenisDokLama = lamaJenisDok[id] && typeof lamaJenisDok[id] === 'object' ? lamaJenisDok[id] : {};
        var indeks = Object.keys(barisLama).filter(function (key) { return /^\d+$/.test(key); });
        if (!banyak) indeks = indeks.slice(0, 1);
        var berikutnya = 0;

        var grup = document.createElement('fieldset');
        grup.className = 'flex min-w-0 flex-col gap-2' + (butuhJenisDokumen ? ' md:col-span-2' : '');
        var judul = document.createElement('legend');
        judul.className = LABEL;
        judul.textContent = field.input + (field.wajib ? ' *' : ' (opsional)');
        grup.append(judul);

        var baris = document.createElement('div');
        baris.className = 'flex flex-col gap-2';
        grup.append(baris);

        function pesanIsian(wadah, key) {
            if (!errors[key]) return;
            var pesan = document.createElement('p');
            pesan.className = 'text-sm text-[#FF3F3F]';
            pesan.textContent = errors[key][0];
            wadah.append(pesan);
        }

        function tambahBaris(i) {
            berikutnya = Math.max(berikutnya, Number(i) + 1);
            var wadah = document.createElement('div');
            wadah.className = 'flex flex-col gap-1';

            var tag = Array.isArray(field.pilihan) ? 'select' : field.jenis_input === 'paragraf' ? 'textarea' : 'input';
            var kontrol = document.createElement(tag);
            var nilai = String(barisLama[i] ?? '');
            kontrol.name = 'detail[' + id + '][' + i + ']';
            kontrol.required = field.wajib && !banyak;
            kontrol.setAttribute('aria-label', field.input + (banyak ? ' ' + (Number(i) + 1) : ''));
            kontrol.className = tag === 'textarea' ? FIELD + ' min-h-24 py-2' : FIELD;

            if (tag === 'select') {
                kontrol.add(new Option('Pilih ' + field.input, ''));
                field.pilihan.forEach(function (opsi) { kontrol.add(new Option(opsi.label, opsi.nilai)); });
            } else if (tag === 'input') {
                kontrol.type = { tanggal: 'date', angka: 'number', rupiah: 'number', berkas: 'file', tautan: 'url' }[field.jenis_input] || 'text';
                if (kontrol.type === 'number') kontrol.step = 'any';
                if (tautan) kontrol.placeholder = 'https://drive.google.com/...';
                if (file) kontrol.accept = '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.txt';
            }
            if (!file) kontrol.value = nilai;

            if (butuhJenisDokumen) {
                var gridDok = document.createElement('div');
                gridDok.className = 'grid gap-2 sm:grid-cols-[220px_1fr]';

                var selJenisDok = document.createElement('select');
                selJenisDok.name = 'detail_jenis_dokumen[' + id + '][' + i + ']';
                selJenisDok.setAttribute('aria-label', 'Jenis dokumen untuk ' + field.input);
                selJenisDok.className = FIELD;
                selJenisDok.add(new Option('Pilih jenis dokumen', ''));

                var daftarJenisDok = Array.isArray(field.jenis_dokumen_pilihan) ? field.jenis_dokumen_pilihan : [];
                daftarJenisDok.forEach(function (opsi) {
                    selJenisDok.add(new Option(opsi.label, opsi.nilai));
                });
                selJenisDok.value = String(barisJenisDokLama[i] ?? '');

                var sinkronWajibJenisDok = function () {
                    var terisi = file ? (kontrol.files && kontrol.files.length > 0) : (kontrol.value.trim() !== '');
                    selJenisDok.required = terisi || (field.wajib && !banyak);
                };
                kontrol.addEventListener(file ? 'change' : 'input', sinkronWajibJenisDok);
                sinkronWajibJenisDok();

                gridDok.append(selJenisDok, kontrol);
                wadah.append(gridDok);
                pesanIsian(wadah, namaJenisDok + '.' + i);
            } else {
                wadah.append(kontrol);
            }

            if (banyak && Number(i) !== 0) {
                var hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'self-start text-sm text-[#E5484D]';
                hapus.textContent = 'Hapus isian';
                hapus.addEventListener('click', function () { wadah.remove(); });
                wadah.append(hapus);
            }
            pesanIsian(wadah, nama + '.' + i);
            baris.append(wadah);
        }

        (indeks.length ? indeks : [0]).forEach(tambahBaris);

        if (banyak) {
            var tambah = document.createElement('button');
            tambah.type = 'button';
            tambah.className = 'self-start text-sm font-medium text-[#2277FF]';
            tambah.textContent = file ? '+ Tambah berkas' : (tautan ? '+ Tambah tautan' : '+ Tambah isian');
            tambah.addEventListener('click', function () { tambahBaris(berikutnya); });
            grup.append(tambah);
        }
        pesanIsian(grup, nama);
        return grup;
    }

    // =========================================================================
    // 4. MUAT ISIAN KATEGORI & KONTROL KONDISIONAL KEPESERTAAN (TIM VS INDIVIDU)
    // =========================================================================
    async function muatIsian(pulihkan) {
        var nomor = ++permintaanIsian;
        var id = selKategori.value;
        var jenis = selKategori.selectedOptions[0]?.dataset.jenis || '';
        var pulihkanKategori = pulihkan && id === kategoriLama;
        var wadah = $('isianKategori'), status = $('statusIsianKategori');
        $('jenis_kegiatan_tampil').value = jenis;
        tampilPemilik(jenis, pulihkanKategori);
        $('simpanKegiatan').disabled = true;
        $('muatUlangIsian').classList.add('hidden');
        if (!pulihkan) $('galatIsianKategori').hidden = true;
        wadah.replaceChildren();
        status.textContent = id ? 'Memuat isian kategori…' : (selKategori.querySelector('option:enabled:not([value=""])') ? 'Pilih kategori untuk melihat isiannya.' : '');
        if (!id) return;

        try {
            var respons = await fetch(urlKategori.replace(/0$/, id), { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!respons.ok) throw new Error('Isian kategori gagal dimuat.');
            var data = await respons.json();
            if (nomor !== permintaanIsian) return;

            var selectKepesertaan = null;
            var kartuAnggotaList = [];
            var lamaAktif = pulihkanKategori ? jawabanLama : {};
            var lamaJenisDokAktif = pulihkanKategori ? jenisDokumenLama : {};
            var galatAktif = pulihkanKategori ? galatIsian : {};

            data.isian.forEach(function (field) {
                if (field.jenis_input === 'anggota_kegiatan') {
                    var kartu = kartuPeserta(field, lamaAktif, galatAktif, jenis, { virtual: false });
                    kartuAnggotaList.push(kartu);
                    wadah.append(kartu);
                    return;
                }

                var grup = kartuIsian(field, lamaAktif, galatAktif, lamaJenisDokAktif);
                wadah.append(grup);

                if (field.jenis_input === 'kepesertaan' || String(field.input ?? '').trim().toLowerCase() === 'kepesertaan') {
                    selectKepesertaan = grup.querySelector('select');
                }
            });

            if (selectKepesertaan && kartuAnggotaList.length === 0) {
                var virtualField = {
                    id_isian_kategori: 'tim',
                    input: 'Anggota Kegiatan',
                    wajib: true,
                };
                var kartuVirtual = kartuPeserta(
                    virtualField,
                    pulihkanKategori ? anggotaTimLama : [],
                    galatAktif,
                    jenis,
                    { virtual: true }
                );
                kartuAnggotaList.push(kartuVirtual);
                selectKepesertaan.closest('fieldset').after(kartuVirtual);
            }

            if (selectKepesertaan && kartuAnggotaList.length > 0) {
                var sinkronKepesertaan = function () {
                    var isTim = selectKepesertaan.value.trim().toLowerCase() === 'tim';
                    kartuAnggotaList.forEach(function (k) { k.aturTampil(isTim); });
                };
                selectKepesertaan.addEventListener('change', sinkronKepesertaan);
                sinkronKepesertaan();
            }

            status.textContent = data.isian.length ? '' : 'Kategori ini belum memiliki isian tambahan.';
            $('simpanKegiatan').disabled = false;
        } catch (_) {
            if (nomor !== permintaanIsian) return;
            status.textContent = 'Isian kategori gagal dimuat. Silakan coba lagi.';
            $('muatUlangIsian').classList.remove('hidden');
        }
    }

    selKategori.addEventListener('change', function () {
        kategoriLama = '';
        muatIsian(false);
    });
    $('muatUlangIsian').addEventListener('click', function () { muatIsian(selKategori.value === kategoriLama); });
    muatIsian(true);
})();
</script>
@endpush
