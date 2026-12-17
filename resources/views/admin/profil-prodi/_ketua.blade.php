<section class="rounded-lg border border-[#EFEFF1] bg-white p-[25px] shadow-[0_1px_3px_rgba(0,0,0,0.07)]">
    <h2 class="text-xl font-semibold text-[#111]">Ketua Program Studi</h2>
    <p class="mt-1 text-sm text-[#6E6E76]">Nama dan NIP ini digunakan pada surat persetujuan kegiatan.</p>
    @if ($prefix === 'admin' && ! $dummy)
        <form id="pp-ketua" class="mt-5 space-y-4" action="{{ route('admin.prodi.profil.ketua.update') }}" method="post">
            @csrf
            @method('PUT')
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="pp-nama-ketua" class="mb-1.5 block text-sm font-medium text-[#6E6E76]">Nama Lengkap dan Gelar <span class="text-[#E5484D]">*</span></label>
                    <input id="pp-nama-ketua" name="nama_kaprodi" required maxlength="150" value="{{ $ketua['nama'] ?? '' }}"
                           class="h-10 w-full rounded-[7px] border border-[#DEDEE3] px-3 text-sm outline-none focus:border-[#226CFF]">
                </div>
                <div>
                    <label for="pp-nip-ketua" class="mb-1.5 block text-sm font-medium text-[#6E6E76]">NIP <span class="text-[#E5484D]">*</span></label>
                    <input id="pp-nip-ketua" name="nip_kaprodi" required maxlength="25" pattern="[0-9 ]*[0-9][0-9 ]*" title="Gunakan angka dan spasi" value="{{ $ketua['nip'] ?? '' }}"
                           class="h-10 w-full rounded-[7px] border border-[#DEDEE3] px-3 text-sm outline-none focus:border-[#226CFF]">
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p role="status" class="text-sm"></p>
                <button type="submit" class="ml-auto rounded-[7px] bg-[#226CFF] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">Simpan Data Ketua Prodi</button>
            </div>
        </form>
        <script>
        (() => {
            const form = document.getElementById('pp-ketua');
            const nip = form.elements.nip_kaprodi;
            const nama = form.elements.nama_kaprodi;
            const pesan = form.querySelector('[role="status"]');
            const tombol = form.querySelector('button');
            let timer;
            form.addEventListener('submit', async event => {
                event.preventDefault();
                const lama = nip.defaultValue.replaceAll(' ', '');
                const ganti = lama && lama !== nip.value.replaceAll(' ', '');
                const peringatan = ganti ? '\n\nNIP berubah. Tanda tangan lama akan dinonaktifkan dan Kaprodi harus mengunggah tanda tangan baru.' : '';
                if (!await Kel1Dialog.tanya('Simpan data Ketua Prodi?', 'Identitas ini akan digunakan untuk surat berikutnya. Surat yang sudah ditandatangani tetap sama.' + peringatan, 'Simpan')) return;
                clearTimeout(timer);
                pesan.textContent = '';
                tombol.disabled = nama.readOnly = nip.readOnly = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'}
                    });
                    const hasil = await response.json();
                    if (!response.ok || !hasil.success) throw new Error(Object.values(hasil.errors || {}).flat()[0] || hasil.message || 'Data gagal disimpan.');
                    nip.defaultValue = nip.value = nip.value.trim();
                    nama.defaultValue = nama.value = nama.value.trim();
                    pesan.className = 'text-sm text-green-700';
                    pesan.textContent = hasil.message + (hasil.data.nip_berubah ? ' Kaprodi perlu mengunggah tanda tangan baru.' : '');
                    timer = setTimeout(() => pesan.textContent = '', 5000);
                } catch (error) {
                    pesan.className = 'text-sm text-red-600';
                    pesan.textContent = error instanceof SyntaxError ? 'Gagal menyimpan. Muat ulang halaman dan coba lagi.' : error.message;
                } finally {
                    tombol.disabled = nama.readOnly = nip.readOnly = false;
                }
            });
        })();
        </script>
    @else
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><dt class="font-medium">Nama Lengkap dan Gelar</dt><dd class="break-words text-sm">{{ $ketua['nama'] ?? 'Belum diisi' }}</dd></div>
            <div><dt class="font-medium">NIP</dt><dd class="text-sm">{{ $ketua['nip'] ?? 'Belum diisi' }}</dd></div>
        </dl>
    @endif
</section>
