<section id="slideshow-prodi" class="scroll-mt-24 rounded-lg border border-[#EFEFF1] bg-white p-5 shadow-sm sm:p-6">
    @php
        $kelola = $prefix === 'admin' && isset($slides);
        $aktif = collect($slides ?? [])->where('aktif', true)->count();
        $biru = 'rounded-md bg-[#226CFF] px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50';
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-[#111]">Slideshow Landing Page</h2>
            @isset($slides)
                <p class="mt-1 text-sm text-[#6E6E76]">{{ $aktif }} dari 5 slide aktif. Beranda menampilkan slide aktif sesuai urutan di bawah.</p>
            @else
                <p class="mt-1 text-sm text-[#6E6E76]">Pengaturan slide tersedia setelah migrasi dan penyimpanan identitas prodi.</p>
            @endisset
        </div>
        @if ($kelola)
            <button type="button" data-action="baru" class="{{ $biru }}">+ Tambah Slide</button>
        @endif
    </div>
    <p data-feedback role="status" hidden class="mt-3 rounded-lg p-3 text-sm"></p>
    @foreach ($slides ?? [] as $slide)
        @php
            $id = $slide['id'];
            $foto = route($prefix.'.prodi.slideshow.foto', $id);
        @endphp
        <article class="mt-4 flex flex-wrap items-center gap-4 border-t border-gray-200 pt-4" data-pos="{{ $loop->index }}">
            <span class="text-sm font-medium text-gray-500">{{ $loop->iteration }}</span>
            <img src="{{ $foto }}" loading="lazy" alt="{{ $slide['judul'] }}" class="h-20 w-32 rounded-lg object-cover">
            <div class="min-w-0 flex-1 basis-56">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="break-words font-semibold" style="overflow-wrap:anywhere">{{ $slide['judul'] }}</h3>
                    <span class="rounded-full px-2 py-1 text-xs {{ $slide['aktif'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">{{ $slide['aktif'] ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <p class="mt-1 text-sm text-gray-600" style="overflow-wrap:anywhere">{{ $slide['keterangan'] }}</p>
            </div>
            @if ($kelola)
                <div class="flex items-center gap-2">
                    @foreach (['naik' => 'Naikkan', 'turun' => 'Turunkan', 'edit' => 'Edit', 'hapus' => 'Hapus'] as $aksi => $label)
                        <button type="button" data-action="{{ $aksi }}" title="{{ $label }} slide" aria-label="{{ $label }} slide {{ $slide['judul'] }}"
                            @disabled(($aksi === 'naik' && $loop->parent->first) || ($aksi === 'turun' && $loop->parent->last) || ($aksi === 'hapus' && $aktif === 1 && $slide['aktif']))
                            class="grid h-9 w-9 place-items-center rounded-md disabled:cursor-not-allowed disabled:opacity-30 {{ $aksi === 'hapus' ? 'bg-red-100 text-red-600 hover:bg-red-200' : 'bg-blue-50 text-blue-600 hover:bg-blue-100' }}">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @if ($aksi === 'edit')
                                    <path d="M12 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7M17 3a2.8 2.8 0 0 1 4 4L11 17l-5 1 1-5Z"/>
                                @elseif ($aksi === 'hapus')
                                    <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/>
                                @else
                                    <path d="M12 20V4m-7 7 7-7 7 7" transform="rotate({{ $aksi === 'naik' ? 0 : 180 }} 12 12)"/>
                                @endif
                            </svg>
                        </button>
                    @endforeach
                </div>
            @endif
        </article>
    @endforeach

    @if ($kelola)
        <dialog aria-labelledby="slide-heading" class="m-auto w-[92%] max-w-lg rounded-xl bg-white p-6 shadow-xl backdrop:bg-black/50" style="max-height:90dvh;overflow:auto">
            <h3 id="slide-heading" class="mb-4 text-xl font-semibold"></h3>
            <form enctype="multipart/form-data" class="space-y-4 text-sm">
                @csrf
                <img data-preview hidden alt="Pratinjau slide" class="w-full rounded-lg object-cover" style="aspect-ratio: 16/7">
                <p data-confirm hidden class="break-words"></p>
                <fieldset class="space-y-3">
                    <label class="block font-medium">Foto <span data-hint class="font-normal text-gray-500"></span>
                        <input name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full rounded-lg border border-gray-200 p-2">
                    </label>
                    <p class="text-xs text-gray-500">JPG, PNG atau WebP hingga 10 MB. Gunakan foto horizontal dengan subjek di tengah.</p>
                    <label class="block font-medium">Judul * <span class="text-xs text-gray-500">(maksimal 100 karakter)</span>
                        <input name="judul" maxlength="100" required class="mt-1 block w-full rounded-lg border border-gray-300 p-2">
                    </label>
                    <label class="block font-medium">Keterangan * <span class="text-xs text-gray-500">(maksimal 300 karakter)</span>
                        <textarea name="keterangan" rows="3" maxlength="300" required class="mt-1 block w-full rounded-lg border border-gray-300 p-2"></textarea>
                    </label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="aktif"> Tampilkan di beranda</label>
                    <p data-limit class="text-xs text-gray-600"></p>
                </fieldset>
                <p role="alert" class="text-red-600"></p>
                <div class="flex justify-end gap-2">
                    <button type="button" data-cancel class="rounded-md border border-gray-200 px-4 py-2">Batal</button>
                    <button type="submit" class="{{ $biru }}">Simpan</button>
                </div>
            </form>
        </dialog>
        <script>
        (() => {
            const panel = document.getElementById('slideshow-prodi');
            const dialog = panel.querySelector('dialog'), form = dialog.querySelector('form');
            const inputs = form.elements, preview = form.querySelector('[data-preview]');
            const alert = form.querySelector('[role=alert]'), feedback = panel.querySelector('[data-feedback]');
            const submit = form.querySelector('[type=submit]'), confirm = form.querySelector('[data-confirm]');
            const items = {{ Illuminate\Support\Js::from($slides) }};
            const base = @js(route('admin.prodi.slideshow.store'));
            const total = items.filter(item => item.aktif).length;
            let current, action, objectUrl, busy = false;

            function showImage(url) {
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = null;
                preview.hidden = !url;
                if (url) preview.src = url;
                else preview.removeAttribute('src');
            }
            inputs.foto.onchange = () => {
                const file = inputs.foto.files[0];
                const invalid = file && (file.size > 10 * 1024 * 1024 || !['image/jpeg','image/png','image/webp'].includes(file.type));
                alert.textContent = invalid ? 'Pilih JPG, PNG atau WebP maksimal 10 MB.' : '';
                if (invalid) inputs.foto.value = '';
                showImage(current?.image);
                if (file && !invalid) {
                    objectUrl = URL.createObjectURL(file);
                    preview.src = objectUrl;
                    preview.hidden = false;
                }
            };
            dialog.onclose = () => showImage(null);
            dialog.oncancel = e => { if (busy) e.preventDefault(); };
            form.querySelector('[data-cancel]').onclick = () => { if (!busy) dialog.close(); };
            panel.addEventListener('click', e => {
                const button = e.target.closest('[data-action]');
                if (!button || busy) return;
                const row = button.closest('article');
                current = row ? {...items[row.dataset.pos], image: row.querySelector('img').src} : null;
                action = button.dataset.action;
                feedback.hidden = true;
                if (action === 'naik' || action === 'turun') return send();
                form.reset();
                const remove = action === 'hapus';
                const fields = form.querySelector('fieldset');
                fields.hidden = fields.disabled = remove;
                alert.textContent = '';
                dialog.querySelector('h3').textContent = remove ? 'Hapus slide?' : current ? 'Edit Slide' : 'Tambah Slide';
                confirm.hidden = !remove;
                confirm.textContent = remove ? 'Foto dan keterangan “' + current.judul + '” akan dihapus permanen.' : '';
                submit.textContent = remove ? 'Hapus Slide' : 'Simpan';
                submit.style.backgroundColor = remove ? '#dc2626' : '';
                showImage(current?.image);
                inputs.foto.required = !current;
                form.querySelector('[data-hint]').textContent = current ? '(kosongkan untuk memakai foto lama)' : '*';
                inputs.judul.value = current?.judul ?? '';
                inputs.keterangan.value = current?.keterangan ?? '';
                inputs.aktif.checked = current?.aktif ?? (total < 5);
                const last = current?.aktif && total === 1;
                const full = !current?.aktif && total >= 5;
                inputs.aktif.disabled = last || full || total === 0;
                form.querySelector('[data-limit]').textContent = full ? 'Lima slide sudah aktif. Nonaktifkan satu slide lain untuk menampilkan slide ini.' :
                    last || !total ? 'Minimal satu slide harus tetap aktif.' : '';
                dialog.showModal();
            });
            form.onsubmit = e => { e.preventDefault(); send(); };
            async function send() {
                if (busy) return;
                busy = submit.disabled = true;
                let url = base + (current ? '/' + current.id : '');
                const body = new FormData();
                body.set('_token', inputs._token.value);
                if (action === 'naik' || action === 'turun') {
                    url += '/urutan';
                    body.set('_method', 'PATCH');
                    body.set('arah', action);
                } else if (action === 'hapus') {
                    body.set('_method', 'DELETE');
                } else {
                    if (current) body.set('_method', 'PUT');
                    body.set('judul', inputs.judul.value.trim());
                    body.set('keterangan', inputs.keterangan.value.trim());
                    body.set('aktif', inputs.aktif.checked ? '1' : '0');
                    if (inputs.foto.files[0]) body.set('foto', inputs.foto.files[0]);
                }
                try {
                    const res = await fetch(url, {method: 'POST', headers: {Accept: 'application/json'}, body});
                    const data = await res.json();
                    if (!res.ok || !data.success) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Gagal menyimpan slide.');
                    sessionStorage.setItem('slide-feedback', data.message);
                    history.replaceState(history.state, '', '#slideshow-prodi');
                    location.reload();
                } catch (error) {
                    const target = dialog.open ? alert : feedback;
                    target.hidden = false;
                    target.style.color = '#dc2626';
                    target.textContent = error instanceof SyntaxError ? 'Respons server tidak valid. Muat ulang halaman.' : error.message;
                    busy = submit.disabled = false;
                }
            }
            const message = sessionStorage.getItem('slide-feedback');
            if (message) {
                sessionStorage.removeItem('slide-feedback');
                feedback.textContent = message;
                feedback.style.backgroundColor = '#ecfdf5';
                feedback.hidden = false;
                setTimeout(() => feedback.hidden = true, 4000);
            }
        })();
        </script>
    @endif
</section>
