<div id="panel-arsip" role="tabpanel" aria-labelledby="tab-btn-arsip" x-cloak x-show="tabAktif === 'arsip'" class="space-y-5 p-4 sm:p-6">
    <div>
        <h2 class="text-lg font-bold">Arsip Paket Mata Kuliah</h2>
        <p class="mt-1 text-sm text-[#6B6B72]" x-text="labelKonteksAktif()"></p>
    </div>
    <div class="overflow-x-auto rounded-sm border border-[#00002F]/15">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="bg-[#F7F7F9]">
                <tr>
                    <th class="{{ $th }}">Kode MK</th>
                    <th class="{{ $th }}">Nama Mata Kuliah</th>
                    <th class="{{ $th }}">Angkatan</th>
                    <th class="{{ $th }}">Tanggal Arsip</th>
                    <th class="{{ $th }} text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr x-show="!arsipList.length">
                    <td colspan="5" class="p-8 text-center text-gray-500" role="status"
                        x-text="loading.opsi || loading.arsip ? 'Memuat arsip...' : galatArsip || 'Belum ada paket yang diarsipkan untuk periode dan angkatan ini.'"></td>
                </tr>
                <template x-for="p in arsipList" :key="p.id">
                    <tr class="hover:bg-[#F7F7F8]">
                        <td class="{{ $td }}" x-text="p.kode_mk"></td>
                        <td class="{{ $td }} font-medium" x-text="p.nama_mk"></td>
                        <td class="{{ $td }}" x-text="p.angkatan"></td>
                        <td class="{{ $td }}" x-text="waktuArsip(p.diarsipkan)"></td>
                        <td class="{{ $td }}">
                            <div class="flex justify-center gap-2">
                                <button type="button" @click="bukaArsip(p)" :aria-label="'Detail arsip ' + p.nama_mk"
                                    class="{{ $tombolAksiPaket }} bg-[#E3EDFF] text-[#1F73FF] hover:bg-[#CFE0FF]">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path d="M2 12Q12 -4 22 12Q12 28 2 12Z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <span class="{{ $labelAksiPaket }}" aria-hidden="true">Detail arsip</span>
                                </button>
                                <button type="button" @click="bukaArsip(p, 'pulih')" :aria-label="'Pulihkan ' + p.nama_mk"
                                    class="{{ $tombolAksiPaket }} bg-green-100 text-green-700 hover:bg-green-200">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 4v6h6M3 10a9 9 0 1 1 2 8M12 7v5l3 2"/>
                                    </svg>
                                    <span class="{{ $labelAksiPaket }}" aria-hidden="true">Pulihkan paket</span>
                                </button>
                                <button
                                    type="button"
                                    x-on:click="bukaArsip(p, 'hapus')"
                                    :aria-label="'Hapus permanen ' + p.nama_mk"
                                    class="{{ $tombolAksiPaket }} bg-[#FFD9D9] text-[#E5484D] hover:bg-red-200"
                                >
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 7l16 0" />
                                        <path d="M10 11l0 6" />
                                        <path d="M14 11l0 6" />
                                        <path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" />
                                        <path d="M9 7v-3a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1v3" />
                                    </svg>
                                    <span class="{{ $labelAksiPaket }}" aria-hidden="true">Hapus permanen</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <dialog x-ref="dialogArsip" aria-labelledby="judul-arsip" @cancel="if (submitting) $event.preventDefault()"
        class="m-auto max-h-[85vh] w-[92%] max-w-2xl overflow-y-auto rounded-xl bg-white p-5 text-sm shadow-xl backdrop:bg-black/45 sm:p-6">
        <div class="flex items-center justify-between gap-3 border-b border-gray-200 pb-3">
            <h3 id="judul-arsip" class="text-lg font-bold" x-text="aksiArsip === 'hapus' ? 'Hapus Permanen Paket Mata Kuliah?' : aksiArsip === 'pulih' ? 'Pulihkan Paket Mata Kuliah?' : 'Detail Arsip Paket Mata Kuliah'"></h3>
            <button type="button" autofocus :disabled="submitting" aria-label="Tutup" class="cursor-pointer px-2 text-xl" @click="$refs.dialogArsip.close()">&times;</button>
        </div>
        <p x-show="loading.detailArsip" role="status" class="my-4">Memuat detail arsip...</p>
        <template x-if="detailArsip">
            <div class="mt-4 space-y-4">
                <div class="rounded-lg bg-gray-50 p-4 leading-6">
                    <h4 class="font-bold" x-text="detailArsip.kode_mk + ' — ' + detailArsip.nama_mk"></h4>
                    <p x-text="labelKonteksAktif() + ' · ' + detailArsip.jumlah_pertemuan + ' pertemuan'"></p>
                    <p x-text="'Pengampu paket: ' + (detailArsip.nama_dosen_utama || 'Belum ditetapkan')"></p>
                    <p class="text-gray-600" x-text="'Diarsipkan pada ' + waktuArsip(detailArsip.diarsipkan)"></p>
                </div>
                <h4 class="font-semibold">Penugasan saat diarsipkan</h4>
                <p x-show="!detailArsip.kelas.length" class="text-gray-500">Belum ada penugasan per kelas.</p>
                <template x-for="k in detailArsip.kelas" :key="k.id">
                    <div class="border-l-2 border-blue-300 pl-3 leading-6">
                        <p class="font-medium" x-text="'Kelas ' + k.nama_kelas + ' — ' + k.nama_dosen"></p>
                        <template x-for="g in k.pengganti" :key="g.pertemuan_mulai">
                            <p class="text-gray-600" x-text="'Pengganti: ' + g.nama_dosen + ' · ' + formatRentangPertemuan(g)"></p>
                        </template>
                    </div>
                </template>
                <p x-show="aksiArsip === 'hapus'" class="rounded-lg bg-red-50 p-3 text-red-800">
                    Paket ini tidak dapat dipulihkan setelah dihapus. Riwayat penugasan dan pengganti ikut dihapus, kecuali yang terkait dengan dokumen pengajaran. Dokumen dan data master mata kuliah tetap tersimpan.
                </p>
                <p x-show="aksiArsip === 'pulih'" class="rounded-lg bg-blue-50 p-3 text-blue-900">
                    Paket, pengampu, dan pengganti di atas akan aktif kembali. Jika paket memiliki pengampu utama, kelas baru yang sesuai juga akan mendapat pengampu tersebut.
                </p>
            </div>
        </template>
        <p role="alert" x-show="galatDetail" x-text="galatDetail" class="mt-4 text-red-700"></p>
        <div class="mt-5 flex flex-wrap justify-end gap-3">
            <button type="button" :disabled="submitting" @click="$refs.dialogArsip.close()" class="cursor-pointer rounded-md border border-gray-200 px-4 py-2" x-text="aksiArsip === 'detail' ? 'Tutup' : 'Batal'"></button>
            <button type="button" x-show="detailArsip && aksiArsip === 'hapus'" :disabled="submitting" @click="konfirmasiArsip()"
                class="cursor-pointer rounded-md bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                x-text="submitting ? 'Menghapus...' : 'Ya, Hapus Permanen'"></button>
            <button type="button" x-show="detailArsip && aksiArsip !== 'hapus'" :disabled="submitting" @click="aksiArsip === 'pulih' ? konfirmasiArsip() : aksiArsip = 'pulih'"
                class="cursor-pointer rounded-md bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-800 disabled:opacity-50"
                x-text="submitting ? 'Memulihkan...' : aksiArsip === 'pulih' ? 'Ya, Pulihkan Paket' : 'Pulihkan Paket'"></button>
        </div>
    </dialog>
</div>
