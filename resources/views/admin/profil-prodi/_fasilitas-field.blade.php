<div class="grid gap-3 sm:grid-cols-2">
    <label class="grid gap-1 text-sm">Nama
        <input class="rounded border border-gray-300 p-2" name="nama" required maxlength="255" value="{{ $isianLama ? old('nama', $item?->nama) : $item?->nama }}">
    </label>
    <label class="grid gap-1 text-sm">Urutan tampil
        <input class="rounded border border-gray-300 p-2" type="number" name="urutan" required min="0" max="999999" value="{{ $isianLama ? old('urutan', $item?->urutan ?? $urutanBaru) : ($item?->urutan ?? $urutanBaru) }}">
    </label>
    <label class="grid gap-1 text-sm sm:col-span-2">Deskripsi
        <textarea class="rounded border border-gray-300 p-2" name="deskripsi" rows="3" maxlength="5000">{{ $isianLama ? old('deskripsi', $item?->deskripsi) : $item?->deskripsi }}</textarea>
    </label>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="tampil" value="0">
        <input type="checkbox" name="tampil" value="1" @checked($isianLama ? old('tampil', $item?->tampil) : $item?->tampil)>
        Tampilkan ke publik
    </label>
</div>
