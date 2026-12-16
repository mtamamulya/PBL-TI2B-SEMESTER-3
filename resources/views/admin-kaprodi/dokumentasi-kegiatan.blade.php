<section class="{{ $section }}" x-data="dokumentasiKel1" data-url="{{ route($peran.'.kegiatan.dokumentasi.index', ['id' => request()->route('id')], false) }}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="{{ $num }}">5</span>
            <h2 class="text-sm font-semibold text-[#0A0A0A]">Dokumentasi Kegiatan</h2>
            <span x-show="siap" class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700" x-text="arsip.length + ' / ' + batas"></span>
        </div>
        <button type="button" style="display:none" x-show="siap && boleh && arsip.length < batas && !form"
            @click="form = true; pesan = ''; $nextTick(() => $refs.pilih.focus())" :disabled="sibuk"
            class="cursor-pointer rounded-md bg-[#2277FF] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
            + Tambah Dokumentasi
        </button>
    </div>
    <div class="space-y-2 text-sm" aria-live="polite">
        <p x-show="!siap && !galat" class="text-gray-500">Memuat dokumentasi...</p>
        <p x-show="siap && !boleh" x-text="'Unggah dokumentasi tersedia mulai ' + tanggal + '.'" class="text-gray-600"></p>
        <p x-show="siap && boleh && !arsip.length && !form" class="text-gray-500">Belum ada dokumentasi kegiatan.</p>
        <p x-show="siap && arsip.length >= batas" class="text-gray-600">Batas 5 file tercapai. Hapus satu file untuk menambah dokumentasi.</p>
        <p x-show="pesan" x-text="pesan" class="text-green-800"></p>
        <p x-show="galat" x-text="galat" role="alert" class="text-red-700"></p>
        <button x-show="galat && !siap" type="button" @click="galat = ''; muat()" class="cursor-pointer text-blue-700 underline">Muat ulang</button>
    </div>
    <form style="display:none" x-show="form && siap" @submit.prevent="unggah()" class="space-y-4 rounded-lg border border-blue-100 bg-blue-50/40 p-4 text-sm">
        <label class="block font-semibold" for="foto-kegiatan">Foto atau PDF</label>
        <p class="text-gray-600">JPG, PNG, WEBP atau PDF. Maksimal 10 MB per file dan 5 file per kegiatan.</p>
        <input type="file" id="foto-kegiatan" x-ref="pilih" multiple accept=".jpg,.jpeg,.png,.webp,.pdf"
            @change="pilih($event.target)" :disabled="sibuk"
            class="block w-full cursor-pointer file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-blue-200 file:bg-white file:px-3 file:py-2 file:text-blue-700">
        <template x-for="(item, i) in pilihan" :key="item.key">
            <label class="block">
                <span class="block break-all font-medium" x-text="item.file.name"></span>
                <input type="text" maxlength="1000" placeholder="Keterangan (opsional)" x-model="item.keterangan" :disabled="sibuk"
                    class="mt-2 w-full rounded-md border border-gray-200 bg-white px-3 py-2">
            </label>
        </template>
        <div class="flex justify-end gap-3">
            <button type="button" @click="batal()" :disabled="sibuk" class="cursor-pointer rounded-md border border-gray-200 bg-white px-4 py-2">Batal</button>
            <button type="submit" :disabled="sibuk || !pilihan.length" class="cursor-pointer rounded-md bg-[#2277FF] px-4 py-2 font-semibold text-white disabled:opacity-50">Simpan Dokumentasi</button>
        </div>
    </form>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" x-show="arsip.length">
        <template x-for="f in arsip" :key="f.id_dokumentasi">
            <article class="flex min-w-0 flex-col overflow-hidden rounded-lg border border-gray-200">
                <a :href="url(f)" target="_blank" rel="noopener" :aria-label="'Pratinjau ' + f.nama_file" class="flex h-40 items-center justify-center bg-gray-50">
                    <template x-if="f.tipe_file.startsWith('image/')">
                        <img :src="url(f)" :alt="f.nama_file" loading="lazy" class="h-full w-full object-contain">
                    </template>
                    <span x-show="f.tipe_file === 'application/pdf'" class="rounded-lg bg-red-50 px-4 py-2 font-semibold text-red-700">PDF</span>
                </a>
                <div class="flex flex-1 flex-col gap-2 p-3 text-sm">
                    <strong class="break-all" x-text="f.nama_file"></strong>
                    <p class="break-words" x-show="f.keterangan" x-text="f.keterangan"></p>
                    <p class="break-all text-xs text-gray-500" x-text="(f.pengunggah || 'Akun dihapus') + ' · ' + waktu(f.waktu)"></p>
                    <div class="mt-auto flex flex-wrap gap-4 pt-2 font-semibold">
                        <a :href="url(f)" target="_blank" rel="noopener" class="text-blue-700 hover:underline">Lihat</a>
                        <a :href="url(f) + '?unduh=1'" class="text-blue-700 hover:underline">Unduh</a>
                        <button type="button" @click="hapus(f)" :disabled="sibuk || form" class="ml-auto cursor-pointer text-red-600 disabled:opacity-40">Hapus</button>
                    </div>
                </div>
            </article>
        </template>
    </div>
</section>

@push('scripts')
<script>
function dokumentasiKel1() {
    return {
        arsip: [], pilihan: [], batas: 5, boleh: false, siap: false, sibuk: false, form: false,
        tanggal: '', pesan: '', galat: '', base: '',
        init() {
            this.base = this.$el.dataset.url;
            this.muat();
        },
        url(f) { return this.base + '/' + f.id_dokumentasi; },
        waktu(t) {
            return new Date(t.replace(' ', 'T') + 'Z').toLocaleString('id-ID', {
                timeZone: 'Asia/Jakarta', dateStyle: 'medium', timeStyle: 'short'
            }) + ' WIB';
        },
        async kirim(url, method = 'GET', body = null) {
            const res = await fetch(url, {
                method, body, headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });
            const json = await res.json().catch(() => null);
            if (!res.ok || !json?.success) {
                const detail = Object.values(json?.errors || {}).flat()[0];
                throw new Error(res.status >= 500 ? 'Layanan dokumentasi sedang tidak tersedia.' :
                    detail || json?.message || 'Permintaan gagal. Muat ulang halaman.');
            }
            return json.data;
        },
        async muat() {
            try {
                const data = await this.kirim(this.base);
                this.arsip = data.berkas;
                this.batas = data.batas;
                this.boleh = data.boleh_unggah;
                this.tanggal = data.tersedia_mulai?.split('-').reverse().join('/') || '';
                this.siap = true;
            } catch (e) {
                this.siap = false;
                this.galat = e.message;
            }
        },
        pilih(input) {
            const files = Array.from(input.files);
            this.pilihan = [];
            this.galat = '';
            if (files.length + this.arsip.length > this.batas) {
                this.galat = 'Sisa kuota ' + (this.batas - this.arsip.length) + ' file.';
            } else if (files.some(f => f.size > 10 * 1024 * 1024 || !/\.(jpe?g|png|webp|pdf)$/i.test(f.name))) {
                this.galat = 'Pilih foto atau PDF hingga 10 MB per file.';
            }
            if (this.galat) input.value = '';
            else this.pilihan = files.map((file, key) => ({file, key, keterangan: ''}));
        },
        batal() {
            this.form = false;
            this.pilihan = [];
            this.$refs.pilih.value = '';
            this.galat = '';
        },
        async unggah() {
            if (this.sibuk || !this.pilihan.length) return;
            this.sibuk = true;
            this.galat = '';
            const total = this.pilihan.length;
            try {
                while (this.pilihan.length) {
                    const item = this.pilihan[0];
                    this.pesan = 'Mengunggah ' + (total - this.pilihan.length + 1) + ' dari ' + total + ' file...';
                    const body = new FormData();
                    body.append('file', item.file);
                    body.append('keterangan', item.keterangan);
                    await this.kirim(this.base, 'POST', body);
                    this.pilihan.shift();
                }
                this.batal();
                this.pesan = 'Dokumentasi berhasil disimpan.';
            } catch (e) {
                this.pesan = '';
                this.$refs.pilih.value = '';
                this.galat = (total - this.pilihan.length) + ' dari ' + total + ' file tersimpan. ' + e.message;
            } finally {
                await this.muat();
                this.sibuk = false;
            }
        },
        async hapus(f) {
            if (this.sibuk || !await Kel1Dialog.tanya('Hapus dokumentasi?', 'Berkas "' + f.nama_file + '" akan dihapus permanen.', 'Hapus', 'hapus')) return;
            this.sibuk = true;
            this.pesan = this.galat = '';
            try {
                await this.kirim(this.url(f), 'DELETE');
                this.pesan = 'Dokumentasi berhasil dihapus.';
            } catch (e) {
                this.galat = e.message;
            } finally {
                await this.muat();
                this.sibuk = false;
            }
        }
    };
}
</script>
@endpush
