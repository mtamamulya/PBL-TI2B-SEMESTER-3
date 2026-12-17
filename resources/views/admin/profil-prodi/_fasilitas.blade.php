<section id="fasilitas-prodi" class="scroll-mt-24 rounded-lg bg-white p-5 shadow-sm">
    @php
        $bolehUbah = $prefix === 'admin';
        $tombolSimpan = 'rounded-md bg-[#1F73FF] px-4 py-2 text-sm font-medium text-white';
    @endphp
    <h2 class="text-lg font-semibold">Fasilitas</h2>

    @if ($fasilitasProdi === null)
        <p class="mt-3 text-sm">Penyimpanan fasilitas belum tersedia.</p>
    @else
        @if (session('status-fasilitas'))
            <p role="status" class="mt-3 text-sm text-green-700">{{ session('status-fasilitas') }}</p>
        @endif
        @if ($errors->any() && old('form_fasilitas'))
            <ul role="alert" class="mt-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif

        @if ($bolehUbah)
            <details class="mt-4 rounded-lg border border-gray-200 p-4" @if (old('form_fasilitas') === 'baru') open @endif>
                <summary class="cursor-pointer font-medium text-blue-700">Tambah fasilitas</summary>
                <form method="POST" action="{{ route('admin.prodi.fasilitas.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="form_fasilitas" value="baru">
                    @include('admin.profil-prodi._fasilitas-field', ['item' => null, 'isianLama' => old('form_fasilitas') === 'baru', 'urutanBaru' => min(999999, ($fasilitasProdi->max('urutan') ?? 0) + 1)])
                    <label class="block text-sm font-medium text-[#111]">Foto (JPG, PNG, WEBP, maksimal 4 MB per foto)
                        <input class="mt-2 block w-full cursor-pointer text-xs text-[#6E6E76] file:mr-3 file:cursor-pointer file:rounded-[7px] file:border-0 file:bg-[#EEF4FF] file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-[#226CFF] hover:file:bg-[#DCE8FF]" type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple required>
                    </label>
                    <p class="text-sm text-gray-600">Foto pertama menjadi foto utama. Pilihan ini bisa diubah setelah disimpan.</p>
                    <button class="{{ $tombolSimpan }}">Simpan fasilitas</button>
                </form>
            </details>
        @endif

        <div class="mt-4 space-y-4">
            @forelse ($fasilitasProdi as $item)
                <article class="rounded-lg border border-gray-200 p-4">
                    <h3 class="break-words font-semibold">{{ $item->nama }}</h3>
                    <p class="mt-1 text-sm">Urutan {{ $item->urutan }} · {{ $item->tampil ? 'Tampil' : 'Disembunyikan' }}</p>
                    @if ($item->deskripsi)
                        <p class="mt-2 whitespace-pre-line break-words text-sm">{{ $item->deskripsi }}</p>
                    @endif
                    <ul class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        @foreach ($item->foto as $foto)
                            <li class="min-w-0 space-y-2">
                                <a href="{{ $foto->url() }}" target="_blank" rel="noopener">
                                    <img src="{{ $foto->url() }}" alt="Foto {{ $loop->iteration }} {{ $item->nama }}" loading="lazy" class="aspect-video w-full rounded object-cover">
                                </a>
                                @if ($item->foto_utama_id === $foto->id)
                                    <span class="text-sm font-medium">Foto utama</span>
                                @elseif ($bolehUbah)
                                    <form method="POST" action="{{ route('admin.prodi.fasilitas.foto.utama', [$item, $foto]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="text-left text-sm text-blue-700">Jadikan foto utama</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.prodi.fasilitas.foto.destroy', [$item, $foto]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-sm text-red-700">Hapus foto</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($bolehUbah)
                        <details class="mt-4" @if (old('form_fasilitas') === 'edit-'.$item->id) open @endif>
                            <summary class="cursor-pointer text-sm font-medium text-blue-700">Edit fasilitas</summary>
                            <form method="POST" action="{{ route('admin.prodi.fasilitas.update', $item) }}" class="mt-3 space-y-3">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="form_fasilitas" value="edit-{{ $item->id }}">
                                @include('admin.profil-prodi._fasilitas-field', ['isianLama' => old('form_fasilitas') === 'edit-'.$item->id])
                                <button class="{{ $tombolSimpan }}">Simpan perubahan</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('admin.prodi.fasilitas.foto.store', $item) }}" enctype="multipart/form-data" class="mt-4 rounded-lg border border-[#EFEFF1] bg-[#FAFAFB] p-3.5">
                            @csrf
                            <input type="hidden" name="form_fasilitas" value="foto-{{ $item->id }}">
                            <label class="block text-xs font-medium text-[#111]">Tambah foto
                                <input class="mt-2 block w-full cursor-pointer text-xs text-[#6E6E76] file:mr-3 file:cursor-pointer file:rounded-[7px] file:border-0 file:bg-[#EEF4FF] file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-[#226CFF] hover:file:bg-[#DCE8FF]" type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple required>
                            </label>
                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-[#EFEFF1] pt-3">
                                <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 rounded-[7px] bg-[#226CFF] px-4 py-2 text-xs font-medium text-white shadow-xs transition-colors hover:bg-[#1b5ae0]">Unggah foto</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.prodi.fasilitas.destroy', $item) }}"
                            class="mt-4" data-hapus-fasilitas="{{ $item->nama }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-md border border-red-200 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                                Hapus fasilitas
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="text-sm text-gray-600">Belum ada fasilitas.</p>
            @endforelse
        </div>
    @endif
</section>

@if ($bolehUbah)
    @push('scripts')
        <script>
            document.querySelectorAll('form[data-hapus-fasilitas]').forEach((form) => {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const pesan = `${form.dataset.hapusFasilitas} beserta seluruh fotonya akan dihapus dari daftar fasilitas.`;
                    if (await Kel1Dialog.tanya('Hapus fasilitas?', pesan, 'Hapus', 'hapus')) {
                        form.submit();
                    }
                });
            });
        </script>
    @endpush
@endif
