@extends(! empty($isStudent) ? 'layouts.mahasiswa-tim' : 'layouts.app')
@section('title', 'Edit Kegiatan')
@section('content')
    <h1 class="text-3xl font-bold">Edit Kegiatan</h1>
    @if (! empty($isStudent))
        <x-mahasiswa.breadcrumb :items="[
            ['Dashboard', 'mahasiswa.dashboard'],
            ['Pengajuan', 'pengajuan.index'],
            ['Kegiatan Mahasiswa', 'kegiatan.index'],
            ['Edit Kegiatan'],
        ]" />
    @endif
    <p>{{ $kegiatan->kategori?->nama_kategori }}</p>
    @if ($kegiatan->statusTerkini?->catatan_revisi)
        <p class="rounded-md bg-orange-50 p-3">{{ $kegiatan->statusTerkini->catatan_revisi }}</p>
    @endif
    <form action="{{ route(! empty($isStudent) ? 'kegiatan.update' : 'dosen.kegiatan.update', $kegiatan) }}" method="POST" class="grid gap-5 rounded-lg bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')
        @if ($errors->any())
            <ul role="alert" class="text-red-700">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <label class="grid gap-2"><span>Nama kegiatan <span class="text-red-500" aria-label="wajib">*</span></span>
            <input name="nama_kegiatan" required maxlength="255" class="rounded-lg border p-3" value="{{ old('nama_kegiatan', $kegiatan->nama_kegiatan) }}">
        </label>
        @foreach ($fields as $field)
            <label class="grid gap-2"><span>{{ ucfirst(str_replace('_', ' ', $field->input)) }} @if ($field->aturan === 'NOT NULL')<span class="text-red-500" aria-label="wajib">*</span>@endif</span>
                <input name="detail[{{ $field->getKey() }}]" @required($field->aturan === 'NOT NULL') class="rounded-lg border p-3"
                       type="{{ match ($field->jenis_input) { 'tanggal' => 'date', 'angka', 'rupiah' => 'number', default => 'text' } }}"
                       @if (in_array($field->jenis_input, ['angka', 'rupiah'])) step="any" @endif
                       value="{{ old('detail.'.$field->getKey(), $kegiatan->detail->firstWhere('id_isian_kategori', $field->getKey())?->isian) }}">
            </label>
        @endforeach
        <div class="flex items-center justify-end gap-4">
            @if (! empty($isStudent))
                <a href="{{ route('kegiatan.index') }}">Batal</a>
            @else
                <a href="{{ route('dosen.kegiatan.show', $kegiatan) }}">Batal</a>
            @endif
            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">Simpan</button>
        </div>
    </form>
    @if ($kegiatan->statusTerkini?->status === 'direvisi')
        @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
        @foreach ($kegiatan->dokumen as $dokumen)
            @unless ($dokumen->bukti_history_exists)
                <form method="POST" enctype="multipart/form-data" action="{{ route('dosen.kegiatan.dokumen.update', [$kegiatan, $dokumen]) }}" class="my-4 grid gap-3 rounded-lg border bg-white p-4">
                    @csrf
                    @method('PUT')
                    <label>Ganti lampiran {{ $dokumen->nama_file }} <span class="text-red-500" aria-label="wajib">*</span>
                        <input type="file" name="file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                    </label>
                    <p class="text-sm">PDF, Word, JPG, atau PNG. Maksimal 5 MB.</p>
                    <button class="justify-self-start rounded-lg bg-brand px-4 py-2 text-white">Simpan lampiran</button>
                </form>
            @endunless
        @endforeach
        @unless (! empty($isStudent))
            <a href="{{ route('pengajuan.dosen.show', $kegiatan) }}">Buka pengajuan untuk mengajukan ulang</a>
        @endunless
    @endif
@endsection
