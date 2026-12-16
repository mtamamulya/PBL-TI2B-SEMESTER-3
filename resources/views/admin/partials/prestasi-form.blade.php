@php
    // Helper tampilan: pesan galat dan kelas input (border merah saat ada galat)
    $galat = fn (string $f) => $errors->has($f) ? '<p class="text-xs text-[#FF3F3F]">' . e($errors->first($f)) . '</p>' : '';
    $in    = fn (string $f) => 'h-11 w-full rounded-lg border bg-white px-3.5 text-[15px] text-[#111827] outline-none transition placeholder:text-[#9CA3AF] focus:border-[#2277FF] focus:ring-2 focus:ring-[#2277FF]/15 '
                             . ($errors->has($f) ? 'border-[#FF3F3F]' : 'border-[#E5E7EB]');
    $label = 'text-[14px] font-medium leading-[1.5] text-[#111827]';
    $hint  = 'text-xs leading-[1.5] text-[#6B7280]';
    $wajib = '<span class="text-[#FF3F3F]">*</span>';
    $chev  = '<svg class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6-6"/></svg>';
    $sectionCls = 'flex flex-col gap-4 rounded-xl border border-[#E5E7EB] bg-white p-5';
    $numCls = 'flex size-[26px] shrink-0 items-center justify-center rounded-full bg-[#2277FF] text-[13px] font-semibold text-white';
    $radioCls = 'flex cursor-pointer items-center gap-3 rounded-lg border border-[#E5E7EB] bg-white px-4 py-3 text-[15px] font-medium text-[#111827] transition-colors has-[:checked]:border-[#2277FF] has-[:checked]:bg-[#EFF6FF]';

    // Pilihan jenis dokumen harus sama dengan validasi di MahasiswaController.
    $jenisDokList = $jenisDokList ?? ['Sertifikat', 'Dokumentasi kegiatan'];
    $selDok = 'h-11 w-full appearance-none rounded-lg border border-[#E5E7EB] bg-white pl-3.5 pr-9 text-[15px] text-[#111827] outline-none transition focus:border-[#2277FF] focus:ring-2 focus:ring-[#2277FF]/15';

    // Anggota tim. Kirim $daftarMahasiswa dan $peranList dari controller (cadangan di bawah ini hanya contoh).
    $daftarMahasiswa = $daftarMahasiswa ?? ['Ivan Sigit Santoso', 'Anisa Aulia Nurusyifa', config('mahasiswa.nama'), 'Dewi Lestari', 'Fajar Nugroho', 'Rizky Pratama', 'Salsabila Putri'];
    $peranList       = $peranList ?? ['Ketua', 'Anggota'];
    $saranIsian      = $saranIsian ?? [];

    // Mode edit: controller mengirim $prestasi (data yang sudah ada). Tanpa itu, form dalam mode tambah.
    // Kunci yang dibaca: id, sumber, kegiatan, nama_lomba, penyelenggara, lokasi, dosen, tingkat, capaian, jenis,
    // kategori, tanggal_mulai, tanggal_selesai, bentuk, anggota[[nama, peran]], deskripsi, dokumen[[id, jenis, nama, ukuran, url]]
    $prestasi    = is_array($prestasi ?? null) ? $prestasi : [];
    $edit        = ! empty($prestasi['id']);
    $v           = fn (string $f, $default = '') => old($f, $prestasi[$f] ?? $default);
    $dokumenLama = $prestasi['dokumen'] ?? [];
    $dokumenInput = old('dokumen', []);
    $dokumenInput = is_array($dokumenInput) ? array_values($dokumenInput) : [];
@endphp

{{-- ================= FORMULIR ================= --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate
              x-data="formPrestasi(@js([
                  'sumber'          => $v('sumber', 'mandiri'),
                  'kegiatan'        => $v('kegiatan'),
                  'idKegiatan'      => $v('id_kegiatan'),
                  'namaLomba'       => $v('nama_lomba'),
                  'penyelenggara'   => $v('penyelenggara'),
                  'deskripsi'       => $v('deskripsi'),
                  'kegiatanList'    => $kegiatanList,
                  'bentuk'          => $v('bentuk', 'Individu'),
                  'anggota'         => old('anggota', $prestasi['anggota_form'] ?? []),
                  'daftarMahasiswa' => $daftarMahasiswa,
                  'anggotaOptions'  => $anggotaOptions,
                  'pemilikOptions' => $pemilikList,
                  'lokasi' => $v('lokasi'),
                  'dosen' => $v('dosen'),
                  'tingkat' => $v('tingkat'),
                  'tanggalMulai' => $v('tanggal_mulai'),
                  'tanggalSelesai' => $v('tanggal_selesai'),
                  'idUser'          => $v('id_user'),
                  'capaian'         => $v('capaian'),
                  'capaianOptions'  => $capaianList,
                  'saranIsian'      => $saranIsian,
                  'dokumenLama'     => $dokumenLama,
                  'dokumenInput'    => $dokumenInput,
                  'errors'          => $errors->getMessages(),
                  'jenisPrestasi' => $v('jenis'),
                  'bidangPrestasi' => old('kategori', $prestasi['kategori_form'] ?? ''),
              ]))"

              x-init="
                   $watch('idUser', () => {
                      sinkronPemilik();
                      if (idUser) sinkronTeksPemilik();
                   });
                    $watch('bentuk', () => {
                        sinkronPemilik();
                        galatBentuk = '';
                    });
                   $watch('sumber', () => {
                      sinkronPemilik();
                      pastikanPemilikValid();
                   });
                   $watch('idKegiatan', () => pastikanPemilikValid());
                   sinkronPemilik();
                   pastikanPemilikValid();
                   sinkronTeksPemilik();
              "
              x-on:submit="cekKirim($event)"
              class="flex w-full min-w-0 flex-col gap-5 rounded-xl bg-white p-5 shadow-[1px_0_3px_rgba(0,0,0,0.02),5px_2px_6px_rgba(0,0,0,0.02)]">
            @csrf
            @if ($edit)
                @method('PUT')
            @endif
            <input type="hidden" name="id_kegiatan" x-bind:value="idKegiatan">

            <p class="{{ $hint }}">{!! $wajib !!} Wajib diisi &bull; Kolom bertanda opsional dapat dikosongkan.</p>

            {{-- ===== Sumber kegiatan ===== --}}
            <section class="{{ $sectionCls }}">
                    <div class="flex items-center gap-2.5">
                        <span class="{{ $numCls }}">1</span>
                        <div>
                            <h2 class="text-[16px] font-bold text-[#111827]">Sumber kegiatan</h2>
                            <p class="{{ $hint }}">Kegiatan terkait bersifat opsional. Anda tetap dapat mencatat prestasi secara mandiri.</p>
                        </div>
                    </div>


                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="{{ $radioCls }}">
                            <input type="radio" name="sumber"
                                value="sebelumnya"
                                x-model="sumber"
                                x-on:change="gantiSumber()"
                                class="size-4 accent-[#2277FF]">
                            Dari kegiatan sebelumnya
                        </label>

                        <label class="{{ $radioCls }}">
                            <input type="radio" name="sumber"
                                value="mandiri"
                                x-model="sumber"
                                x-on:change="gantiSumber()"
                                class="size-4 accent-[#2277FF]">
                            Tanpa kegiatan sebelumnya
                        </label>
                    </div>


                    <div class="grid grid-cols-1 gap-4 rounded-lg border border-[#E5E7EB] bg-[#F9FAFB] p-4 transition-opacity md:grid-cols-2"
                         x-bind:class="sumber === 'mandiri' ? 'opacity-70' : ''">
                        <div class="flex flex-col gap-1.5">
                        <label for="kegiatan" class="{{ $label }}">Kegiatan sebelumnya <span class="font-normal text-[#6B7280]">(opsional)</span></label>
                        <div class="relative" x-on:click.outside="bukaKegiatan = false">
                            <input id="kegiatan" name="kegiatan" type="text"
                                autocomplete="off" role="combobox"
                                aria-autocomplete="list"
                                aria-controls="daftar-kegiatan"
                                x-bind:aria-expanded="bukaKegiatan && hasilKegiatan.length > 0"
                                x-model="kegiatan"
                                x-bind:disabled="sumber === 'mandiri'"
                                x-on:focus="bukaKegiatan = true; indeksKegiatan = 0"
                                x-on:input="ubahPencarianKegiatan()"
                                x-on:keydown.arrow-down.prevent="geserKegiatan(1)"
                                x-on:keydown.arrow-up.prevent="geserKegiatan(-1)"
                                x-on:keydown.enter="konfirmasiKegiatan($event)"
                                x-on:keydown.escape="bukaKegiatan = false"
                                x-on:keydown.tab="bukaKegiatan = false"
                                placeholder="Cari dan pilih kegiatan"
                                class="{{ $in('kegiatan') }} pr-9 disabled:cursor-not-allowed disabled:bg-[#F3F4F6]">

                            {!! $chev !!}

                            <ul id="daftar-kegiatan" role="listbox"
                                x-show="bukaKegiatan && hasilKegiatan.length"
                                x-cloak
                                class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">

                                <template x-for="(k, i) in hasilKegiatan" x-bind:key="k.id">
                                    <li>
                                        <button type="button" role="option"
                                                x-bind:aria-selected="i === indeksKegiatan"
                                                x-on:click="pilihKegiatan(k)"
                                                x-bind:class="i === indeksKegiatan ? 'bg-[#F2F6FD]' : ''"
                                                class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]">

                                            <span class="block font-medium"
                                                x-text="k.label"></span>

                                            <span class="block text-xs text-[#6B7280]"
                                                x-text="k.namaPemilik || ''"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>

                            <p x-show="bukaKegiatan && !hasilKegiatan.length"
                            x-cloak class="mt-1 text-xs text-[#6B7280]">
                                Tidak ditemukan kegiatan yang cocok.
                            </p>
                        </div>
                        {!! $galat('kegiatan') !!}
                        </div>
                        <div class="flex flex-col gap-1 {{ $hint }}">
                            <p>Aktif jika memilih 'Dari kegiatan sebelumnya'. Tidak wajib untuk prestasi mandiri.</p>
                            <p>Contoh pilihan: KMIPN VIII 2026 • Lomba</p>
                            <p>Nama lomba dan penyelenggara dapat diambil dari kegiatan terpilih, lalu dilengkapi sesuai sertifikat.</p>
                        </div>
                    </div>
            </section>

            {{-- ===== Informasi prestasi ===== --}}
            <section class="{{ $sectionCls }}">
                    <div class="flex items-center gap-2.5">
                        <span class="{{ $numCls }}">2</span>
                        <div>
                            <h2 class="text-[16px] font-bold text-[#111827]">Informasi prestasi</h2>
                            <p class="{{ $hint }}">Isikan nama lomba dan capaian sesuai dokumen bukti.</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5" x-show="bentuk === 'Individu'" x-cloak>
                        <label for="nama_pemilik" class="{{ $label }}">Nama pemilik prestasi {!! $wajib !!}</label>
                        <div class="relative" x-on:click.outside="bukaPemilik = false">
                            <input id="nama_pemilik" type="text" autocomplete="off" role="combobox"
                                   aria-autocomplete="list" aria-controls="daftar-pemilik"
                                   x-bind:aria-expanded="bukaPemilik && hasilPemilik.length > 0"
                                   x-model="cariPemilik" x-on:focus="bukaPemilik = true; indeksPemilik = 0"
                                   x-on:input="idUser = ''; bukaPemilik = true; indeksPemilik = 0; galatPemilik = ''"
                                   x-on:keydown.arrow-down.prevent="indeksPemilik = Math.min(indeksPemilik + 1, hasilPemilik.length - 1)"
                                   x-on:keydown.arrow-up.prevent="indeksPemilik = Math.max(0, indeksPemilik - 1)"
                                   x-on:keydown.enter.prevent="if (bukaPemilik && hasilPemilik.length) pilihPemilik(hasilPemilik[indeksPemilik])"
                                   x-on:keydown.escape="bukaPemilik = false"
                                   placeholder="Ketik nama atau email dosen/mahasiswa" class="{{ $in('id_user') }} pr-10">
                            <input id="id_user" name="id_user" type="hidden" x-bind:value="idUser" x-bind:disabled="bentuk === 'Tim'">
                            <svg class="pointer-events-none absolute right-3 top-[11px] size-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 9l6 6l6-6"/></svg>
                            <ul id="daftar-pemilik" role="listbox" x-show="bukaPemilik && hasilPemilik.length" x-cloak
                                class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">
                                <template x-for="(pemilik, i) in hasilPemilik" x-bind:key="pemilik.id">
                                    <li>
                                        <button type="button" role="option" x-bind:aria-selected="i === indeksPemilik"
                                                x-on:click="pilihPemilik(pemilik)"
                                                x-bind:class="i === indeksPemilik ? 'bg-[#F2F6FD]' : ''"
                                                class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]">
                                            <span class="block font-medium" x-text="pemilik.nama || pemilik.email"></span>
                                            <span class="block text-xs text-[#6B7280]" x-text="pemilik.email"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        <p x-show="bukaPemilik && !hasilPemilik.length" x-cloak
                           class="text-xs text-[#6B7280]">Tidak ditemukan pengguna yang cocok. Pastikan kegiatan atau kata kunci sudah benar.</p>
                        <p x-show="galatPemilik" x-cloak x-text="galatPemilik" class="text-xs text-[#FF3F3F]"></p>
                        <p class="{{ $hint }}">Pilih salah satu hasil pencarian; nama saja tidak cukup untuk menyimpan.</p>
                        {!! $galat('id_user') !!}
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="nama_lomba" class="{{ $label }}">Nama lomba {!! $wajib !!}</label>
                        <div class="relative" x-on:click.outside="tutupSaran('nama_lomba')">
                                <input id="nama_lomba" name="nama_lomba" type="text" maxlength="150" autocomplete="off" role="combobox"
                                       aria-autocomplete="list" aria-controls="pilihan-nama_lomba"
                                       x-bind:aria-expanded="bukaSaran === 'nama_lomba' && hasilSaran('nama_lomba').length > 0"
                                       x-model="namaLomba" x-bind:readonly="kunciDariKegiatan('namaLomba')"
                                       x-on:focus="if (!kunciDariKegiatan('namaLomba')) bukaOpsiSaran('nama_lomba')"
                                       x-on:input="ubahOpsiSaran('nama_lomba')"
                                       x-on:keydown.arrow-down.prevent="geserSaran('nama_lomba', 1)"
                                       x-on:keydown.arrow-up.prevent="geserSaran('nama_lomba', -1)"
                                       x-on:keydown.enter="konfirmasiSaran('nama_lomba', $event)"
                                       x-on:keydown.escape="tutupSaran('nama_lomba')"
                                       x-on:keydown.tab="tutupSaran('nama_lomba')"
                                       placeholder="Contoh: Techcomfest 2026" class="{{ $in('nama_lomba') }} pr-9">
                                <svg class="pointer-events-none absolute right-3 top-[11px] size-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 9l6 6l6-6"/></svg>
                                <ul id="pilihan-nama_lomba" role="listbox" x-show="bukaSaran === 'nama_lomba' && hasilSaran('nama_lomba').length" x-cloak
                                    class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">
                                    <template x-for="(saran, i) in hasilSaran('nama_lomba')" x-bind:key="saran">
                                        <li>
                                            <button type="button" role="option" x-bind:aria-selected="i === indeksSaran"
                                                    x-on:click="pilihSaran('nama_lomba', saran)"
                                                    x-bind:class="i === indeksSaran ? 'bg-[#F2F6FD]' : ''"
                                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]">
                                                <span class="block font-medium" x-text="saran"></span>
                                                <span class="block text-xs text-[#6B7280]">Nama lomba sebelumnya</span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        {!! $galat('nama_lomba') !!}
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="flex flex-col gap-1.5">
                            <label for="penyelenggara" class="{{ $label }}">Penyelenggara {!! $wajib !!}</label>
                            <div class="relative" x-on:click.outside="tutupSaran('penyelenggara')">
                                <input id="penyelenggara" name="penyelenggara" type="text" maxlength="150" autocomplete="off" role="combobox"
                                       aria-autocomplete="list" aria-controls="pilihan-penyelenggara"
                                       x-bind:aria-expanded="bukaSaran === 'penyelenggara' && hasilSaran('penyelenggara').length > 0"
                                       x-model="penyelenggara" x-bind:readonly="kunciDariKegiatan('penyelenggara')"
                                       x-on:focus="if (!kunciDariKegiatan('penyelenggara')) bukaOpsiSaran('penyelenggara')"
                                       x-on:input="ubahOpsiSaran('penyelenggara')"
                                       x-on:keydown.arrow-down.prevent="geserSaran('penyelenggara', 1)"
                                       x-on:keydown.arrow-up.prevent="geserSaran('penyelenggara', -1)"
                                       x-on:keydown.enter="konfirmasiSaran('penyelenggara', $event)"
                                       x-on:keydown.escape="tutupSaran('penyelenggara')"
                                       x-on:keydown.tab="tutupSaran('penyelenggara')"
                                       placeholder="Nama institusi penyelenggara" class="{{ $in('penyelenggara') }} pr-9">
                                <svg class="pointer-events-none absolute right-3 top-[11px] size-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 9l6 6l6-6"/></svg>
                                <ul id="pilihan-penyelenggara" role="listbox" x-show="bukaSaran === 'penyelenggara' && hasilSaran('penyelenggara').length" x-cloak
                                    class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">
                                    <template x-for="(saran, i) in hasilSaran('penyelenggara')" x-bind:key="saran">
                                        <li>
                                            <button type="button" role="option" x-bind:aria-selected="i === indeksSaran"
                                                    x-on:click="pilihSaran('penyelenggara', saran)"
                                                    x-bind:class="i === indeksSaran ? 'bg-[#F2F6FD]' : ''"
                                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]">
                                                <span class="block font-medium" x-text="saran"></span>
                                                <span class="block text-xs text-[#6B7280]">Penyelenggara sebelumnya</span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                            {!! $galat('penyelenggara') !!}
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="lokasi" class="{{ $label }}">Lokasi {!! $wajib !!}</label>
                            <div class="relative" x-on:click.outside="tutupSaran('lokasi')">
                                <input id="lokasi" name="lokasi" type="text" maxlength="150" autocomplete="off" role="combobox"
                                       aria-autocomplete="list" aria-controls="pilihan-lokasi"
                                       x-bind:aria-expanded="bukaSaran === 'lokasi' && hasilSaran('lokasi').length > 0"
                                       x-model="lokasi" x-bind:readonly="kunciDariKegiatan('lokasi')"
                                       x-on:focus="if (!kunciDariKegiatan('lokasi')) bukaOpsiSaran('lokasi')"
                                       x-on:input="ubahOpsiSaran('lokasi')"
                                       x-on:keydown.arrow-down.prevent="geserSaran('lokasi', 1)"
                                       x-on:keydown.arrow-up.prevent="geserSaran('lokasi', -1)"
                                       x-on:keydown.enter="konfirmasiSaran('lokasi', $event)"
                                       x-on:keydown.escape="tutupSaran('lokasi')"
                                       x-on:keydown.tab="tutupSaran('lokasi')"
                                       placeholder="Lokasi penyelenggaraan" class="{{ $in('lokasi') }} pr-9">
                                <svg class="pointer-events-none absolute right-3 top-[11px] size-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 9l6 6l6-6"/></svg>
                                <ul id="pilihan-lokasi" role="listbox" x-show="bukaSaran === 'lokasi' && hasilSaran('lokasi').length" x-cloak
                                    class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">
                                    <template x-for="(saran, i) in hasilSaran('lokasi')" x-bind:key="saran">
                                        <li>
                                            <button type="button" role="option" x-bind:aria-selected="i === indeksSaran"
                                                    x-on:click="pilihSaran('lokasi', saran)"
                                                    x-bind:class="i === indeksSaran ? 'bg-[#F2F6FD]' : ''"
                                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]">
                                                <span class="block font-medium" x-text="saran"></span>
                                                <span class="block text-xs text-[#6B7280]">Lokasi sebelumnya</span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                            {!! $galat('lokasi') !!}
                            <p class="{{ $hint }}">Gunakan lokasi tahap yang menghasilkan capaian: nama venue/gedung dan kota jika diketahui; untuk acara online tulis Daring.</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="flex flex-col gap-1.5">
                            <label for="dosen" class="{{ $label }}">Dosen pembimbing (opsional)</label>
                            <div class="relative" x-on:click.outside="tutupSaran('dosen')">
                                <input id="dosen" name="dosen" type="text" maxlength="100" autocomplete="off" role="combobox"
                                       aria-autocomplete="list" aria-controls="pilihan-dosen"
                                       x-bind:aria-expanded="bukaSaran === 'dosen' && hasilSaran('dosen').length > 0"
                                       x-model="dosen"
                                       x-on:focus="if (true) bukaOpsiSaran('dosen')"
                                       x-on:input="ubahOpsiSaran('dosen')"
                                       x-on:keydown.arrow-down.prevent="geserSaran('dosen', 1)"
                                       x-on:keydown.arrow-up.prevent="geserSaran('dosen', -1)"
                                       x-on:keydown.enter="konfirmasiSaran('dosen', $event)"
                                       x-on:keydown.escape="tutupSaran('dosen')"
                                       x-on:keydown.tab="tutupSaran('dosen')"
                                       placeholder="Nama dosen pembimbing" class="{{ $in('dosen') }} pr-9">
                                <svg class="pointer-events-none absolute right-3 top-[11px] size-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 9l6 6l6-6"/></svg>
                                <ul id="pilihan-dosen" role="listbox" x-show="bukaSaran === 'dosen' && hasilSaran('dosen').length" x-cloak
                                    class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">
                                    <template x-for="(saran, i) in hasilSaran('dosen')" x-bind:key="saran">
                                        <li>
                                            <button type="button" role="option" x-bind:aria-selected="i === indeksSaran"
                                                    x-on:click="pilihSaran('dosen', saran)"
                                                    x-bind:class="i === indeksSaran ? 'bg-[#F2F6FD]' : ''"
                                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]">
                                                <span class="block font-medium" x-text="saran"></span>
                                                <span class="block text-xs text-[#6B7280]">Dosen pembimbing</span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                            {!! $galat('dosen') !!}
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="kategori" class="{{ $label }}">Bidang Lomba/Prestasi</label>
                            <div class="relative" x-on:click.outside="tutupSaran('kategori')">
                                <input id="kategori" name="kategori" type="text" maxlength="100" autocomplete="off" role="combobox"
                                       aria-autocomplete="list" aria-controls="pilihan-kategori"
                                       x-bind:aria-expanded="bukaSaran === 'kategori' && hasilSaran('kategori').length > 0"
                                       x-model="bidangPrestasi" x-bind:readonly="kunciDariKegiatan('bidangPrestasi')"
                                       x-on:focus="if (!kunciDariKegiatan('bidangPrestasi')) bukaOpsiSaran('kategori')"
                                       x-on:input="ubahOpsiSaran('kategori')"
                                       x-on:keydown.arrow-down.prevent="geserSaran('kategori', 1)"
                                       x-on:keydown.arrow-up.prevent="geserSaran('kategori', -1)"
                                       x-on:keydown.enter="konfirmasiSaran('kategori', $event)"
                                       x-on:keydown.escape="tutupSaran('kategori')"
                                       x-on:keydown.tab="tutupSaran('kategori')"
                                       placeholder="Contoh: CTF" class="{{ $in('kategori') }} pr-9">
                                <svg class="pointer-events-none absolute right-3 top-[11px] size-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 9l6 6l6-6"/></svg>
                                <ul id="pilihan-kategori" role="listbox" x-show="bukaSaran === 'kategori' && hasilSaran('kategori').length" x-cloak
                                    class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">
                                    <template x-for="(saran, i) in hasilSaran('kategori')" x-bind:key="saran">
                                        <li>
                                            <button type="button" role="option" x-bind:aria-selected="i === indeksSaran"
                                                    x-on:click="pilihSaran('kategori', saran)"
                                                    x-bind:class="i === indeksSaran ? 'bg-[#F2F6FD]' : ''"
                                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]">
                                                <span class="block font-medium" x-text="saran"></span>
                                                <span class="block text-xs text-[#6B7280]">Bidang prestasi sebelumnya</span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                            {!! $galat('kategori') !!}
                        </div>
                    </div>

                    {{-- Tingkat dan jenis tetap pilihan terbatas, sedangkan capaian menerima nominasi khusus. --}}
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ([
                            ['tingkat', 'Tingkat kejuaraan', 'Pilih tingkat', $tingkatList, 'Dari kabupaten/kota hingga internasional'],
                            ['jenis',   'Jenis prestasi',   'Pilih jenis',   $jenisList, 'Akademik atau nonakademik'],
                        ] as [$f, $judul, $placeholder, $opsi, $ket])
                            <div class="flex flex-col gap-1.5">
                                <label for="{{ $f }}" class="{{ $label }}">{{ $judul }} {!! $wajib !!}</label>
                                <div class="relative">
                                    <select id="{{ $f }}" name="{{ $f }}"
                                            @if ($f === 'jenis') x-model="jenisPrestasi" @endif
                                            @if ($f === 'tingkat') x-model="tingkat" @endif

                                            @if ($f === 'tingkat')
                                                x-bind:disabled="kunciDariKegiatan('tingkat')"
                                            @endif
                                            @if ($f === 'jenis')
                                                x-bind:disabled="kunciDariKegiatan('jenisPrestasi')"
                                            @endif

                                            class="{{ $in($f) }} appearance-none pr-9">

                                        <option value="">{{ $placeholder }}</option>

                                        @foreach ($opsi as $o)
                                            <option value="{{ $o }}" @selected($v($f) === $o)>
                                                {{ $o }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @if ($f === 'tingkat')
                                        <input type="hidden" name="tingkat"
                                            x-bind:value="tingkat"
                                            x-bind:disabled="!kunciDariKegiatan('tingkat')">
                                    @endif

                                    @if ($f === 'jenis')
                                        <input type="hidden" name="jenis"
                                            x-bind:value="jenisPrestasi"
                                            x-bind:disabled="!kunciDariKegiatan('jenisPrestasi')">
                                    @endif
                                    {!! $chev !!}
                                </div>
                                {!! $galat($f) ?: '<span class="' . $hint . '">' . e($ket) . '</span>' !!}
                            </div>
                        @endforeach
                        <div class="flex flex-col gap-1.5">
                            <label for="capaian" class="{{ $label }}">Capaian / Juara {!! $wajib !!}</label>
<div class="relative" x-on:click.outside="tutupSaran('capaian')">
                                <input id="capaian" name="capaian" type="text" maxlength="255" autocomplete="off" role="combobox"
                                       aria-autocomplete="list" aria-controls="pilihan-capaian"
                                       x-bind:aria-expanded="bukaSaran === 'capaian' && hasilSaran('capaian').length > 0"
                                       x-model="capaian"
                                       x-on:focus="if (true) bukaOpsiSaran('capaian')"
                                       x-on:input="ubahOpsiSaran('capaian')"
                                       x-on:keydown.arrow-down.prevent="geserSaran('capaian', 1)"
                                       x-on:keydown.arrow-up.prevent="geserSaran('capaian', -1)"
                                       x-on:keydown.enter="konfirmasiSaran('capaian', $event)"
                                       x-on:keydown.escape="tutupSaran('capaian')"
                                       x-on:keydown.tab="tutupSaran('capaian')"
                                       placeholder="Pilih atau tulis capaian khusus" class="{{ $in('capaian') }} pr-9">
                                <svg class="pointer-events-none absolute right-3 top-[11px] size-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 9l6 6l6-6"/></svg>
                                <ul id="pilihan-capaian" role="listbox" x-show="bukaSaran === 'capaian' && hasilSaran('capaian').length" x-cloak
                                    class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">
                                    <template x-for="(saran, i) in hasilSaran('capaian')" x-bind:key="saran">
                                        <li>
                                            <button type="button" role="option" x-bind:aria-selected="i === indeksSaran"
                                                    x-on:click="pilihSaran('capaian', saran)"
                                                    x-bind:class="i === indeksSaran ? 'bg-[#F2F6FD]' : ''"
                                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]">
                                                <span class="block font-medium" x-text="saran"></span>
                                                <span class="block text-xs text-[#6B7280]">Pilihan atau riwayat capaian</span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                            <p x-show="galatCapaian" x-cloak x-text="galatCapaian" class="text-xs text-[#FF3F3F]"></p>
                            {!! $galat('capaian') ?: '<span class="' . $hint . '">Pilihan muncul saat diklik; nominasi khusus boleh diketik manual.</span>' !!}
                        </div>
                    </div>

                    {{-- Tanggal --}}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="flex flex-col gap-1.5">
                            <label for="tanggal_mulai" class="{{ $label }}">Tanggal mulai {!! $wajib !!}</label>
                            <input id="tanggal_mulai" name="tanggal_mulai" x-bind:readonly="kunciDariKegiatan('tanggalMulai')" type="date" x-model="tanggalMulai" class="{{ $in('tanggal_mulai') }}">
                            {!! $galat('tanggal_mulai') ?: '<span class="' . $hint . '">Sesuai bukti prestasi.</span>' !!}
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="tanggal_selesai" class="{{ $label }}">Tanggal selesai {!! $wajib !!}</label>
                            <input id="tanggal_selesai" name="tanggal_selesai" x-bind:readonly="kunciDariKegiatan('tanggalSelesai')" type="date" x-model="tanggalSelesai" class="{{ $in('tanggal_selesai') }}">
                            {!! $galat('tanggal_selesai') ?: '<span class="' . $hint . '">Sesuaikan dengan tanggal perolehan.</span>' !!}
                        </div>
                    </div>

                    {{-- Bentuk partisipasi --}}
                    <div class="flex flex-col gap-2.5">
                        <span class="{{ $label }}">Bentuk partisipasi {!! $wajib !!}</span>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            @foreach (['Individu', 'Tim'] as $b)
                                <label class="{{ $radioCls }}">
                                    <input type="radio" name="bentuk" value="{{ $b }}" x-model="bentuk" class="size-4 accent-[#2277FF]">
                                    {{ $b }}
                                </label>
                            @endforeach
                        </div>
                        {!! $galat('bentuk') !!}

                        <p x-show="galatBentuk" x-cloak
                        x-text="galatBentuk"
                        class="text-xs text-[#FF3F3F]"></p>

                        {{-- ===== Anggota tim (muncul saat memilih "Tim") ===== --}}
                        <div x-show="bentuk === 'Tim' && sumber === 'mandiri'" x-cloak x-transition class="flex flex-col gap-2.5">
                            <span class="{{ $label }}">Anggota {!! $wajib !!}</span>

                            <div class="flex flex-col gap-3 rounded-lg border border-[#E5E7EB] bg-white p-3.5">

                                {{-- Cari nama, pilih peran, tambah --}}
                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <div class="relative min-w-0 flex-1" x-on:click.outside="buka = false">
                                        <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#A8A8A8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0-14 0"/><path d="M21 21l-6-6"/></svg>
                                        <input type="text" autocomplete="off" placeholder="Cari nama anggota ..."
                                               x-model="cari"
                                               x-on:focus="buka = true"
                                               x-on:input="buka = true; idAnggota = ''; galatAnggota = ''"
                                               x-on:keydown.escape="buka = false"
                                               x-on:keydown.enter.prevent="tambahAnggota()"
                                               class="{{ $in('anggota') }} pl-9">

                                        <ul x-show="buka && hasil.length" x-cloak
                                            class="absolute z-20 mt-1 max-h-52 w-full overflow-auto rounded-lg border border-[#E5E7EB] bg-white py-1 shadow-lg">
                                            <template x-for="n in hasil" x-bind:key="n.id_user">
                                                <li>
                                                    <button type="button" x-on:click="pilihNama(n)"
                                                            class="block w-full px-3 py-2 text-left text-sm hover:bg-[#F2F6FD]" x-text="n.nama + ' (' + n.email + ')'"></button>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>

                                    <div class="relative sm:w-36">
                                        <select x-model="peran" x-on:change="galatAnggota = ''" aria-label="Peran anggota" class="{{ $selDok }}">
                                            <option value="">Pilih peran</option>
                                            @foreach ($peranList as $p)
                                                <option value="{{ $p }}">{{ $p }}</option>
                                            @endforeach
                                        </select>
                                        {!! $chev !!}
                                    </div>

                                    <button type="button" x-on:click="tambahAnggota()"
                                            class="flex h-[38px] items-center justify-center gap-1.5 rounded-lg bg-[#2277FF] px-4 text-sm font-medium text-white transition hover:bg-[#1A63D9]">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5l0 14"/><path d="M5 12l14 0"/></svg>
                                        Tambah
                                    </button>
                                </div>

                                <p x-show="galatAnggota" x-cloak x-text="galatAnggota" class="-mt-1 text-xs text-[#FF3F3F]"></p>
                                {!! $galat('anggota') !!}

                                {{-- Tabel anggota: baru tampil setelah ada anggota yang ditambahkan --}}
                                <div x-show="anggota.length > 0" x-cloak class="overflow-hidden rounded-lg border border-[#E5E7EB] text-sm text-[#1C2024]">
                                    <div class="hidden grid-cols-[minmax(0,1fr)_120px_64px] bg-[#F9FAFB] text-xs font-medium text-[#6B7280] sm:grid">
                                        <div class="px-3 py-2">Nama</div>
                                        <div class="px-3 py-2">Peran</div>
                                        <div class="px-3 py-2">Aksi</div>
                                    </div>

                                    <template x-for="(a, i) in anggota" x-bind:key="a.id">
                                        <div class="grid grid-cols-[minmax(0,1fr)_120px_64px] items-center border-t border-[#E5E7EB] max-sm:grid-cols-[minmax(0,1fr)_64px]">
                                            <div class="min-w-0 px-3 py-2 max-sm:col-span-2 max-sm:truncate" x-text="a.nama"></div>
                                            <div class="px-3 py-2">
                                                <select x-model="a.peran"
                                                        x-on:change="aturPeran(a)"
                                                        class="{{ $selDok }}">
                                                    <option value="Ketua">Ketua</option>
                                                    <option value="Anggota">Anggota</option>
                                                </select>
                                            </div>
                                            <div class="px-3 py-1.5">
                                                <input type="hidden" x-bind:name="'anggota[' + i + '][id_user]'" x-bind:value="a.id_user" x-bind:disabled="bentuk !== 'Tim' || sumber !== 'mandiri'">
                                                <input type="hidden" x-bind:name="'anggota[' + i + '][nama]'" x-bind:value="a.nama" x-bind:disabled="bentuk !== 'Tim' || sumber !== 'mandiri'">
                                                <input type="hidden" x-bind:name="'anggota[' + i + '][peran]'" x-bind:value="a.peran" x-bind:disabled="bentuk !== 'Tim' || sumber !== 'mandiri'">
                                                <button type="button" aria-label="Hapus anggota" x-on:click="hapusAnggota(a.id)"
                                                        class="rounded-md bg-[#FBCBCB] p-1.5 text-[#FF3F3F] transition hover:bg-[#F8B4B4]">
                                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12"/><path d="M9 7v-3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Peserta kegiatan sebelumnya: hanya referensi, bukan anggota prestasi mandiri --}}
                    <div x-show="sumber === 'sebelumnya' && idKegiatan" x-cloak
                         class="rounded-lg border border-[#E5E7EB] bg-[#F9FAFB] p-4">
                        <h3 class="text-sm font-semibold text-[#111827]">Peserta Kegiatan Sebelumnya</h3>
                        <p class="mt-1 text-xs text-[#6B7280]">
                            Data berasal dari kegiatan yang dipilih dan tidak dapat diubah melalui formulir Prestasi.
                        </p>
                        <p x-show="idUser && !pesertaKegiatanTerpilih.some(p => String(p.id_user) === String(idUser))"
                           x-cloak class="mt-2 text-xs text-red-600">
                            Pemilik prestasi yang dipilih tidak terdaftar sebagai peserta kegiatan ini.
                        </p>
                        <div class="mt-3 flex flex-col gap-2">
                            <template x-for="p in pesertaKegiatanTerpilih" x-bind:key="p.id_user">
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-[#E5E7EB] bg-white px-3 py-2 text-sm">
                                    <span x-text="p.nama"></span>
                                    <span class="text-xs text-[#6B7280]" x-text="p.peran"></span>
                                </div>
                            </template>
                            <p x-show="pesertaKegiatanTerpilih.length === 0" class="text-xs text-[#6B7280]">
                                Belum ada peserta yang tercatat pada kegiatan ini.
                            </p>
                        </div>
                    </div>

                    {{-- Deskripsi --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="deskripsi" class="{{ $label }}">Deskripsi (opsional)</label>
                        <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="1000" x-model="deskripsi"
                                  placeholder="Jelaskan pencapaian, kontribusi Anda, dan informasi tambahan yang relevan."
                                  class="w-full resize-y rounded-lg border bg-white px-3 py-2.5 text-sm outline-none transition placeholder:text-[#A8A8A8] focus:border-[#2277FF] focus:ring-2 focus:ring-[#2277FF]/15 {{ $errors->has('deskripsi') ? 'border-[#FF3F3F]' : 'border-[#E5E7EB]' }}"></textarea>
                        <span class="{{ $hint }}">Maksimal 1.000 karakter • <span x-text="deskripsi.length"></span>/1.000</span>
                        {!! $galat('deskripsi') !!}
                    </div>
            </section>

            {{-- ===== Sertifikat / bukti (tautan) ===== --}}
            <section class="{{ $sectionCls }}">
                    <div class="flex items-center gap-2.5">
                        <span class="{{ $numCls }}">3</span>
                        <div>
                            <h2 class="text-[16px] font-bold text-[#111827]">Bukti prestasi {!! $wajib !!}</h2>
                            <p class="{{ $hint }}">Tambahkan tautan Google Drive atau OneDrive, atau unggah foto. Maksimal 5 bukti.</p>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-lg border border-[#E5E7EB]">
                        <div class="bg-[#071E38] px-4 py-2.5 text-white">
                            <h3 class="text-sm font-semibold">Tautan Bukti Utama</h3>
                        </div>
                        <div class="flex flex-col gap-3 p-4">
                    <div class="flex flex-col gap-3 rounded-lg border border-dashed border-[#AAC8F8] bg-[#F9FAFB] p-4">
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <div class="relative min-w-0 flex-1">
                                <label for="link-dokumen" class="sr-only">Tautan bukti prestasi</label>
                                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#A8A8A8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 15l6 -6"/><path d="M11 6l.463 -.536a5 5 0 0 1 7.071 7.072l-.534 .464"/><path d="M13 18l-.397 .534a5.068 5.068 0 0 1 -7.127 0a4.972 4.972 0 0 1 0 -7.071l.524 -.463"/></svg>
                                <input id="link-dokumen" type="url" inputmode="url" autocomplete="off" spellcheck="false"
                                       x-model.trim="linkBaru"
                                       x-on:input="galatDok = ''"
                                       x-on:keydown.enter.prevent="tambahDok()"
                                       placeholder="https://drive.google.com/... atau https://1drv.ms/..."
                                       class="h-11 w-full rounded-lg border bg-white pl-9 pr-3.5 text-[15px] text-[#111827] outline-none transition placeholder:text-[#9CA3AF] focus:border-[#2277FF] focus:ring-2 focus:ring-[#2277FF]/15"
                                       x-bind:class="galatDok ? 'border-[#FF3F3F]' : 'border-[#E5E7EB]'">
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
                                    class="flex h-11 shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#2277FF] px-4 text-[15px] font-semibold text-white transition hover:bg-[#1A66E0] sm:w-auto">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5l0 14"/><path d="M5 12l14 0"/></svg>
                                Tambah
                            </button>
                        </div>

                        <p x-show="galatDok" x-cloak x-text="galatDok" class="text-xs text-[#FF3F3F]"></p>
                        <p x-show="!galatDok" class="{{ $hint }}">Gunakan tautan HTTPS dan pastikan akses berbagi memungkinkan tautan dibuka.</p>
                    </div>
                        @foreach ($errors->getMessages() as $field => $pesanList)
                            @if (str_starts_with($field, 'dokumen.'))
                                @foreach ($pesanList as $pesan)
                                    <p class="text-xs text-[#FF3F3F]">{{ $pesan }}</p>
                                @endforeach
                            @endif
                        @endforeach
                        {!! $galat('dokumen') !!}
                    </div>
                    </div>

                    <div class="overflow-hidden rounded-lg border border-[#E5E7EB]">
                        <div class="bg-[#071E38] px-4 py-2.5 text-white">
                            <h3 class="text-sm font-semibold">Foto Dokumentasi Prestasi</h3>
                        </div>
                        <div class="flex flex-col gap-3 p-4">
                            <label for="foto-prestasi" class="flex cursor-pointer flex-col items-center gap-2 rounded-lg border border-dashed border-[#AAC8F8] bg-[#F9FAFB] px-4 py-6 text-center transition-colors hover:bg-[#EFF6FF]">
                                <svg class="text-[#2277FF]" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/><path d="M7 9l5 -5l5 5"/><path d="M12 4l0 12"/></svg>
                                <span class="text-sm font-semibold text-[#2277FF]">Pilih foto prestasi dari perangkat</span>
                                <span class="{{ $hint }}">JPG, PNG, atau WebP &bull; Maksimal 4 MB per foto &bull; Maksimal 5 bukti keseluruhan</span>
                                <input id="foto-prestasi" name="foto[]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only"
                                       x-on:change="pilihFoto($event)">
                            </label>

                            <div x-show="fotoPreview.length > 0" x-cloak class="grid gap-3 sm:grid-cols-2">
                                <template x-for="foto in fotoPreview" x-bind:key="foto.url">
                                    <div class="flex min-w-0 items-center gap-3 rounded-lg border border-[#E5E7EB] bg-[#F9FAFB] p-2.5">
                                        <img x-bind:src="foto.url" alt="Pratinjau foto prestasi" class="size-16 shrink-0 rounded-md object-cover">
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-[#111827]">Pratinjau Foto</p>
                                            <p class="truncate text-xs text-[#6B7280]" x-text="foto.nama"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div x-show="fotoLama.length > 0" x-cloak class="grid gap-3 sm:grid-cols-2">
                                <template x-for="foto in fotoLama" x-bind:key="'foto-lama-' + foto.id">
                                    <div class="flex min-w-0 items-center gap-3 rounded-lg border border-[#E5E7EB] bg-[#F9FAFB] p-2.5">
                                        <img x-bind:src="foto.url" alt="Foto prestasi tersimpan" class="size-16 shrink-0 rounded-md object-cover">
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-[#111827]">Foto Tersimpan</p>
                                            <p class="truncate text-xs text-[#6B7280]" x-text="foto.nama || foto.url"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <p class="{{ $hint }}">Biarkan kosong jika tidak ingin menambahkan foto. Foto dapat dihapus dari daftar bukti di bawah.</p>
                            {!! $galat('foto') !!}
                            @foreach ($errors->getMessages() as $field => $pesanList)
                                @if (str_starts_with($field, 'foto.'))
                                    @foreach ($pesanList as $pesan)
                                        <p class="text-xs text-[#FF3F3F]">{{ $pesan }}</p>
                                    @endforeach
                                @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Dokumen tersimpan dan tautan baru ditampilkan dalam satu daftar. --}}
                    <div x-show="dokLama.length + docs.length > 0" x-cloak class="overflow-hidden rounded-lg border border-[#E5E7EB] text-sm text-[#1C2024]">
                        <div class="hidden grid-cols-[minmax(0,1fr)_170px_64px] bg-[#F9FAFB] text-xs font-medium text-[#6B7280] sm:grid">
                            <div class="px-3 py-2">Tautan dokumen</div>
                            <div class="px-3 py-2">Jenis</div>
                            <div class="px-3 py-2">Aksi</div>
                        </div>

                        <template x-for="d in dokLama" x-bind:key="'lama-' + d.id">
                            <div class="grid grid-cols-[minmax(0,1fr)_64px] items-center border-t border-[#E5E7EB] sm:grid-cols-[minmax(0,1fr)_170px_64px]">
                                <div class="min-w-0 px-3 py-2">
                                    <a x-show="d.url" x-bind:href="d.url" target="_blank" rel="noopener"
                                       class="block truncate text-[#0062FF] hover:underline" x-bind:title="d.url" x-text="d.url"></a>
                                    <span x-show="!d.url" class="block truncate" x-text="d.nama"></span>
                                    <span class="mt-1 block text-xs text-[#6B7280] sm:hidden" x-text="d.jenis || 'Dokumen'"></span>
                                </div>
                                <div class="hidden truncate px-3 py-2 sm:block" x-text="d.jenis || 'Dokumen'"></div>
                                <div class="px-3 py-1.5">
                                    <input type="hidden" name="dokumen_pertahankan[]" x-bind:value="d.id">
                                    <button type="button" aria-label="Hapus dokumen tersimpan" x-on:click="hapusLama(d.id)"
                                            class="rounded-md bg-[#FBCBCB] p-1.5 text-[#FF3F3F] transition hover:bg-[#F8B4B4]">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12"/><path d="M9 7v-3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
                                    </button>
                                </div>
                            </div>
                        </template>

                        <template x-for="(d, i) in docs" x-bind:key="d.id">
                            <div class="grid grid-cols-[minmax(0,1fr)_64px] items-center border-t border-[#E5E7EB] sm:grid-cols-[minmax(0,1fr)_170px_64px]">
                                <div class="min-w-0 px-3 py-2">
                                    <a x-bind:href="d.url" target="_blank" rel="noopener"
                                       class="block truncate text-[#0062FF] hover:underline" x-bind:title="d.url" x-text="d.url"></a>
                                    <span class="mt-1 block text-xs text-[#6B7280] sm:hidden" x-text="d.jenis"></span>
                                </div>
                                <div class="hidden truncate px-3 py-2 sm:block" x-text="d.jenis"></div>
                                <div class="px-3 py-1.5">
                                    <input type="hidden" x-bind:name="'dokumen[' + i + '][url]'" x-bind:value="d.url">
                                    <input type="hidden" x-bind:name="'dokumen[' + i + '][jenis]'" x-bind:value="d.jenis">
                                    <button type="button" aria-label="Hapus tautan" x-on:click="hapusDok(d.id)"
                                            class="rounded-md bg-[#FBCBCB] p-1.5 text-[#FF3F3F] transition hover:bg-[#F8B4B4]">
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

            {{-- Tombol aksi: tepat di bawah bagian penambahan dokumen --}}
            <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="{{ $hint }}">Periksa kembali informasi prestasi dan tautan bukti sebelum menyimpan.</p>
                <div class="flex flex-col gap-3 text-[15px] font-semibold sm:flex-row">
                <a href="{{ route('admin.prestasi') }}"
                   class="flex h-10 items-center justify-center rounded-lg border border-[#E5E7EB] bg-white px-4 text-[#55555C] transition hover:bg-[#F9FAFB]">Batal</a>
                <button type="submit"
                        class="flex h-10 items-center justify-center rounded-lg bg-[#2277FF] px-5 text-white transition hover:bg-[#1A66E0]">{{ $edit ? 'Simpan perubahan' : 'Simpan' }}</button>
                </div>
            </div>
</form>

<script>
    // Dideklarasikan global supaya bisa dipakai x-data (Alpine dimuat setelah script ini).
    function formPrestasi(cfg) {
        return {
            sumber: cfg.sumber,
            kegiatan: cfg.kegiatan,
            idKegiatan: cfg.idKegiatan,
            namaLomba: cfg.namaLomba,
            penyelenggara: cfg.penyelenggara,
            deskripsi: cfg.deskripsi,
            kegiatanList: cfg.kegiatanList,
            bukaKegiatan: false,
            indeksKegiatan: 0,
            idUser: cfg.idUser,
            cariPemilik: '',
            bukaPemilik: false,
            indeksPemilik: 0,
            galatPemilik: '',
            capaian: cfg.capaian || '',
            // Saran dari API tetap string. Semua field teks memakai satu renderer dropdown.
            saranIsian: { ...(cfg.saranIsian || {}), capaian: cfg.capaianOptions || [] },
            bukaSaran: '',
            filterSaran: false,
            indeksSaran: 0,
            galatCapaian: '',
            anggotaOptions: cfg.anggotaOptions || [],
            pemilikOptions: cfg.pemilikOptions || [],
            lokasi: cfg.lokasi || '',
            dosen: cfg.dosen || '',
            tingkat: cfg.tingkat || '',
            tanggalMulai: cfg.tanggalMulai || '',
            tanggalSelesai: cfg.tanggalSelesai || '',
            jenisPrestasi: cfg.jenisPrestasi || '',
            bidangPrestasi: cfg.bidangPrestasi || '',

            // ----- Bentuk partisipasi & anggota tim -----
            bentuk: cfg.bentuk,
            galatBentuk: '',
            daftarMahasiswa: cfg.daftarMahasiswa || [],
            anggota: (cfg.anggota || []).map((a, i) => ({
                id: i + 1,
                id_user: a.id_user ?? '',
                nama: a.nama ?? '',
                peran: a.peran ?? ''
            })),
            nextAnggota: (cfg.anggota || []).length + 1,
            cari: '',
            idAnggota : '',
            peran: '',
            buka: false,
            galatAnggota: '',

            labelPemilik(pemilik) {
                const nama = String(pemilik.nama || pemilik.email || '').trim();
                const email = String(pemilik.email || '').trim();
                return email && email !== nama ? `${nama} (${email})` : nama;
            },

            sinkronTeksPemilik() {
                const terpilih = this.pemilikOptions.find(
                    p => String(p.id) === String(this.idUser)
                );
                this.cariPemilik = terpilih ? this.labelPemilik(terpilih) : '';
            },

            get hasilPemilik() {
                const q = this.idUser ? '' : this.cariPemilik.trim().toLowerCase();
                return this.pemilikTersedia.filter(p =>
                    !q || `${p.nama || ''} ${p.email || ''}`.toLowerCase().includes(q)
                ).slice(0, 8);
            },

            pilihPemilik(pemilik) {
                this.idUser = String(pemilik.id);
                this.cariPemilik = this.labelPemilik(pemilik);
                this.bukaPemilik = false;
                this.galatPemilik = '';
            },

            modelSaran(field) {
                return {
                    nama_lomba: 'namaLomba',
                    penyelenggara: 'penyelenggara',
                    lokasi: 'lokasi',
                    dosen: 'dosen',
                    kategori: 'bidangPrestasi',
                    capaian: 'capaian',
                }[field];
            },

            hasilSaran(field) {
                const pilihan = this.saranIsian[field] || [];
                const model = this.modelSaran(field);
                if (!model) return [];
                // Saat fokus tampil semua; setelah mengetik, saring menurut teks.
                const q = this.bukaSaran === field && this.filterSaran
                    ? String(this[model] || '').trim().toLowerCase()
                    : '';
                return pilihan.filter(teks =>
                    !q || String(teks).toLowerCase().includes(q)
                ).slice(0, 8);
            },

            bukaOpsiSaran(field) {
                if (field !== 'capaian' && this.kunciDariKegiatan(this.modelSaran(field))) return;
                this.bukaSaran = field;
                this.filterSaran = false;
                this.indeksSaran = 0;
            },

            ubahOpsiSaran(field) {
                if (field !== 'capaian' && this.kunciDariKegiatan(this.modelSaran(field))) return;
                this.bukaSaran = field;
                this.filterSaran = true;
                this.indeksSaran = 0;
                if (field === 'capaian') this.galatCapaian = '';
            },

            geserSaran(field, arah) {
                if (this.bukaSaran !== field) this.bukaOpsiSaran(field);
                if (this.bukaSaran !== field) return;
                const total = this.hasilSaran(field).length;
                if (total) this.indeksSaran = Math.max(0, Math.min(total - 1, this.indeksSaran + arah));
            },

            konfirmasiSaran(field, event) {
                if (this.bukaSaran !== field) return;
                const pilihan = this.hasilSaran(field)[this.indeksSaran];
                if (pilihan == null) return;
                event.preventDefault();
                this.pilihSaran(field, pilihan);
            },

            pilihSaran(field, nilai) {
                const model = this.modelSaran(field);
                if (!model) return;
                this[model] = String(nilai);
                this.tutupSaran(field);
                if (field === 'capaian') this.galatCapaian = '';
            },

            tutupSaran(field) {
                if (this.bukaSaran === field) this.bukaSaran = '';
            },

            get pemilikTersedia() {
                if (this.sumber !== 'sebelumnya') {
                    return this.pemilikOptions;
                }

                if (!this.idKegiatan) {
                    return [];
                }

                const idPeserta = this.pesertaKegiatanTerpilih.map(
                    p => String(p.id_user)
                );

                return this.pemilikOptions.filter(
                    u => idPeserta.includes(String(u.id))
                );
            },

            pastikanPemilikValid() {
                if (this.sumber !== 'sebelumnya' || !this.idUser) return;

                const tersedia = this.pemilikTersedia.some(
                    p => String(p.id) === String(this.idUser)
                );

                if (!tersedia) {
                    this.idUser = '';
                    this.cariPemilik = '';
                }
            },

            get pesertaKegiatanTerpilih() {
                const kegiatan = this.kegiatanList.find(
                    k => String(k.id) === String(this.idKegiatan)
                );

                if (!kegiatan) return [];

                const peserta = (kegiatan.anggota || []).map(a => ({
                    ...a
                }));

                const pemilikSudahAda = peserta.some(
                    a => String(a.id_user) === String(kegiatan.idPemilik)
                );

                if (kegiatan.idPemilik && !pemilikSudahAda) {
                    peserta.unshift({
                        id_user: kegiatan.idPemilik,
                        nama: kegiatan.namaPemilik,
                        peran: 'Pemilik kegiatan'
                    });
                }

                if (
                    this.bentuk === 'Tim' &&
                    !peserta.some(a => a.peran === 'Ketua')
                ) {
                    return peserta.map(a => ({
                        ...a,
                        peran: String(a.id_user) === String(kegiatan.idPemilik)
                            ? 'Ketua'
                            : a.peran
                    }));
                }

                return peserta;
            },

            sinkronPemilik() {
                if (this.bentuk !== 'Tim') return;

                this.idUser = '';
                this.cariPemilik = '';
                this.bukaPemilik = false;
                this.galatPemilik = '';
            },

            // Saran nama: yang cocok dengan ketikan dan belum ditambahkan.
            get hasil() {
                const q = this.cari.trim().toLowerCase();

                return this.anggotaOptions
                    .filter(u => !this.anggota.some(a =>
                        String(a.id_user) === String(u.id_user)
                    ))
                    .filter(u =>
                        !q || `${u.nama} ${u.email}`.toLowerCase().includes(q)
                    )
                    .slice(0, 6);
            },

            pilihNama(user) {
                this.cari = user.nama;
                this.idAnggota = user.id_user;
                this.buka = false;
                this.galatAnggota = '';
            },


            tambahAnggota() {
                const user = this.anggotaOptions.find(
                    u => String(u.id_user) === String(this.idAnggota)
                );

                if (!user) {
                    this.galatAnggota = 'Pilih anggota dari daftar yang tersedia.';
                    return;
                }

                if (!this.peran) {
                    this.galatAnggota = 'Pilih peran anggota.';
                    return;
                }

                if (this.anggota.some(
                    a => String(a.id_user) === String(user.id_user)
                )) {
                    this.galatAnggota = 'Anggota tersebut sudah ditambahkan.';
                    return;
                }

                if (this.peran === 'Ketua') {
                    this.anggota.forEach(a => {
                        if (a.peran === 'Ketua') {
                            a.peran = 'Anggota';
                        }
                    });
                }

                this.anggota.push({
                    id: this.nextAnggota++,
                    id_user: user.id_user,
                    nama: user.nama,
                    peran: this.peran
                });

                this.cari = '';
                this.idAnggota = '';
                this.peran = '';
                this.buka = false;
                this.galatAnggota = '';
            },

            aturPeran(anggotaDipilih) {
                if (anggotaDipilih.peran === 'Ketua') {
                    this.anggota.forEach(a => {
                        if (a.id !== anggotaDipilih.id && a.peran === 'Ketua') {
                            a.peran = 'Anggota';
                        }
                    });
                }

                this.galatAnggota = '';
            },

            hapusAnggota(id) {
                this.anggota = this.anggota.filter(a => a.id !== id);
                this.galatAnggota = '';
            },

            // ----- Dokumen (tautan) -----
            maxDok: 5,
            dokLama: (cfg.dokumenLama || []).map(d => ({ ...d })),
            fotoPreview: [],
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

            get fotoLama() {
                return this.dokLama.filter(d => this.isFoto(d.url));
            },

            isFoto(url) {
                return /\.(jpe?g|png|webp)(?:[?#].*)?$/i.test(String(url || ''));
            },

            pilihFoto(event) {
                this.fotoPreview.forEach(foto => URL.revokeObjectURL(foto.url));
                this.fotoPreview = Array.from(event.target.files || []).map(file => ({
                    nama: file.name,
                    url: URL.createObjectURL(file),
                }));
            },

            kunciDariKegiatan(field) {
                if (this.sumber !== 'sebelumnya' || !this.idKegiatan) {
                    return false;
                }

                const k = this.kegiatanList.find(
                    x => String(x.id) === String(this.idKegiatan)
                );

                if (!k) return false;

                const mapping = {
                    namaLomba: 'nama',
                    penyelenggara: 'penyelenggara',
                    lokasi: 'lokasi',
                    tingkat: 'tingkat',
                    jenisPrestasi: 'jenisPrestasi',
                    bidangPrestasi: 'bidangPrestasi',
                    tanggalMulai: 'tanggalMulai',
                    tanggalSelesai: 'tanggalSelesai'
                };

                const nilai = String(k[mapping[field]] ?? '').trim();

                if (!nilai) return false;

                if (field === 'tingkat') {
                    return [
                        'Kabupaten/Kota', 'Provinsi',
                        'Nasional', 'Internasional'
                    ].includes(nilai);
                }

                if (field === 'jenisPrestasi') {
                    return [
                        'akademik', 'nonakademik',
                        'non-akademik', 'non akademik'
                    ].includes(nilai.toLowerCase());
                }

                return true;
            },


            bersihkanDataKegiatan() {
                this.bentuk = 'Individu';
                this.anggota = [];
                this.galatBentuk = '';

                this.idKegiatan = '';
                this.idUser = '';
                this.cariPemilik = '';
                this.bukaPemilik = false;
                this.bukaSaran = '';
                this.namaLomba = '';
                this.penyelenggara = '';
                this.lokasi = '';
                this.dosen = '';
                this.tingkat = '';
                this.tanggalMulai = '';
                this.tanggalSelesai = '';
                this.jenisPrestasi = '';
                this.bidangPrestasi = '';

                this.cari = '';
                this.idAnggota = '';
                this.peran = '';
                this.galatAnggota = '';
            },

            gantiSumber() {
                this.kegiatan = '';
                this.bukaKegiatan = false;
                this.indeksKegiatan = 0;
                this.bersihkanDataKegiatan();
            },

            get hasilKegiatan() {
                const q = this.idKegiatan
                    ? ''
                    : String(this.kegiatan || '').trim().toLowerCase();

                return this.kegiatanList.filter(k =>
                    !q || `${k.label || ''} ${k.namaPemilik || ''}`
                        .toLowerCase().includes(q)
                ).slice(0, 8);
            },

            ubahPencarianKegiatan() {
                if (this.idKegiatan) {
                    this.bersihkanDataKegiatan();
                }

                this.bukaKegiatan = true;
                this.indeksKegiatan = 0;
            },

            geserKegiatan(arah) {
                this.bukaKegiatan = true;

                const total = this.hasilKegiatan.length;

                if (total) {
                    this.indeksKegiatan = Math.max(
                        0,
                        Math.min(total - 1, this.indeksKegiatan + arah)
                    );
                }
            },

            konfirmasiKegiatan(event) {
                if (!this.bukaKegiatan) return;

                const kegiatan = this.hasilKegiatan[this.indeksKegiatan];

                if (!kegiatan) return;

                event.preventDefault();
                this.pilihKegiatan(kegiatan);
            },
            // Jika kegiatan yang dipilih ada di daftar, isi nama lomba dan penyelenggara otomatis.

            pilihKegiatan(k) {
                // Bersihkan data kegiatan lama terlebih dahulu.
                if (this.sumber !== 'sebelumnya' || !k) return;

                this.bersihkanDataKegiatan();

                this.kegiatan = k.label;
                this.bukaKegiatan = false;
                this.indeksKegiatan = 0;

                const teks = nilai =>
                    nilai == null ? '' : String(nilai).trim();

                // Identitas kegiatan dan pemilik.
                this.idKegiatan = k.id;
                this.namaLomba = teks(k.nama);
                this.idUser = teks(k.idPemilik);

                // Bentuk partisipasi mengikuti peserta kegiatan.
                this.bentuk = this.pesertaKegiatanTerpilih.length > 1
                    ? 'Tim'
                    : 'Individu';

                // Nilai dari isian dinamis kegiatan.
                this.penyelenggara = teks(k.penyelenggara);
                this.lokasi = teks(k.lokasi);
                this.dosen = teks(k.dosenPembimbing);
                this.tanggalMulai = teks(k.tanggalMulai);
                this.tanggalSelesai = teks(k.tanggalSelesai);
                this.bidangPrestasi = teks(k.bidangPrestasi);

                // Tingkat kejuaraan.
                const tingkatValid = [
                    'Kabupaten/Kota',
                    'Provinsi',
                    'Nasional',
                    'Internasional'
                ];

                const tingkat = teks(k.tingkat);

                this.tingkat = tingkatValid.includes(tingkat)
                    ? tingkat
                    : '';

                // Jenis prestasi.
                const jenis = teks(k.jenisPrestasi).toLowerCase();

                if (jenis === 'akademik') {
                    this.jenisPrestasi = 'Akademik';
                } else if ([
                    'nonakademik',
                    'non-akademik',
                    'non akademik'
                ].includes(jenis)) {
                    this.jenisPrestasi = 'Nonakademik';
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
                const photoCount = document.getElementById('foto-prestasi')?.files.length || 0;
                if (this.docs.length + this.dokLama.length + photoCount >= this.maxDok) {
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
                this.galatBentuk = '';

                if (
                    this.sumber === 'sebelumnya' &&
                    this.bentuk === 'Tim' &&
                    this.idKegiatan &&
                    this.pesertaKegiatanTerpilih.length < 2
                ) {
                    this.galatBentuk =
                        'Prestasi tim dari kegiatan sebelumnya memerlukan minimal dua peserta.';
                    valid = false;
                }

                const pemilikValid = this.pemilikTersedia.some(p =>
                    String(p.id) === String(this.idUser)
                );
                if (this.bentuk === 'Individu' && !pemilikValid) {
                    this.galatPemilik = 'Pilih pemilik prestasi dari hasil pencarian.';
                    valid = false;
                } else {
                    this.galatPemilik = '';
                }

                if (!this.capaian.trim()) {
                    this.galatCapaian = 'Capaian/Juara wajib diisi.';
                    valid = false;
                } else {
                    this.galatCapaian = '';
                }

                if (this.bentuk === 'Tim' && this.sumber === 'mandiri') {
                    const jumlahKetua = this.anggota.filter(
                        a => a.peran === 'Ketua'
                    ).length;

                    if (this.anggota.length < 2) {
                        this.galatAnggota = 'Tim minimal terdiri dari 2 orang.';
                        valid = false;
                    } else if (jumlahKetua !== 1) {
                        this.galatAnggota = 'Tim harus memiliki tepat satu Ketua.';
                        valid = false;
                    } else {
                        this.galatAnggota = '';
                    }
                }

                const photoCount = document.getElementById('foto-prestasi')?.files.length || 0;
                if (this.dokLama.length + this.docs.length + photoCount === 0) {
                    this.galatDok = 'Tambahkan minimal satu tautan atau foto bukti prestasi.';
                    valid = false;
                }

                if (this.dokLama.length + this.docs.length + photoCount > this.maxDok) {
                    this.galatDok = 'Maksimal ' + this.maxDok + ' bukti prestasi.';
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
