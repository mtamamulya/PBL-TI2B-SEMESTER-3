@extends(! empty($isStudent) ? 'layouts.mahasiswa-tim' : 'layouts.app')
@section('title', !empty($draft) ? 'Edit Draft' : 'Edit Kegiatan')
@section('content')
    @php
        $draft = $draft ?? false;
    @endphp
    <h1 class="text-3xl font-bold">{{ $draft ? 'Edit Draft' : 'Edit Kegiatan' }}</h1>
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
    <form action="{{ route(! empty($isStudent) ? 'kegiatan.update' : 'dosen.kegiatan.update', $kegiatan) }}" method="POST" enctype="multipart/form-data" class="grid gap-5 rounded-lg bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')
        @if ($draft)
            <input type="hidden" name="asal" value="pengajuan">
            <p class="text-sm text-gray-600">Lengkapi isian bertanda * sebelum mengajukan ke admin. Anda bisa menyimpan draft terlebih dahulu.</p>
        @endif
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
                @php
                    $master = in_array($field->jenis_input, ['skim', 'kelompok_bidang'], true) ? $kegiatan->{'id_'.$field->jenis_input} : null;
                    $value = old('detail.'.$field->getKey(), $master ?? $kegiatan->detail->firstWhere('id_isian_kategori', $field->getKey())?->isian);
                @endphp
                @if (isset($pilihan[$field->jenis_input]))
                    <select name="detail[{{ $field->getKey() }}]" class="rounded-lg border p-3">
                        <option value="">Pilih {{ str_replace('_', ' ', $field->input) }}</option>
                        @foreach ($pilihan[$field->jenis_input] as $opsi)
                            <option value="{{ $opsi['nilai'] }}" @selected((string) $value === $opsi['nilai'])>{{ $opsi['label'] }}</option>
                        @endforeach
                    </select>
                @elseif ($field->jenis_input === 'paragraf')
                    <textarea name="detail[{{ $field->getKey() }}]" rows="4" class="rounded-lg border p-3">{{ $value }}</textarea>
                @else
                    <input name="detail[{{ $field->getKey() }}]" @required(!$draft && $field->aturan === 'NOT NULL') class="rounded-lg border p-3"
                           type="{{ match ($field->jenis_input) { 'tanggal' => 'date', 'tautan' => 'url', 'angka', 'rupiah' => 'number', default => 'text' } }}"
                           @if (in_array($field->jenis_input, ['angka', 'rupiah'])) step="any" @endif
                           value="{{ $value }}">
                @endif
            </label>
        @endforeach
        @if ($draft)
            <fieldset class="grid min-w-0 gap-4 border-t border-gray-200 pt-4">
                <legend class="text-lg font-semibold">Lampiran</legend>
                <p class="text-sm text-gray-600">PDF, Word, JPG, atau PNG, maksimal 5 MB per berkas. Kosongkan jika berkas lama tetap digunakan.</p>
                @foreach ($kegiatan->kategori->isianKategori->whereIn('jenis_input', ['berkas', 'file']) as $field)
                    @php
                        $answers = $kegiatan->detail->where('id_isian_kategori', $field->getKey());
                    @endphp
                    <label class="grid gap-2">
                        <span>{{ ucwords(str_replace('_', ' ', $field->input)) }} @if ($field->aturan === 'NOT NULL')<span class="text-red-500" aria-label="wajib">*</span>@endif</span>
                        @foreach ($answers as $answer)
                            <span class="break-all text-sm text-gray-600">{{ $kegiatan->dokumen->firstWhere('id_detail_kegiatan', $answer->getKey())?->nama_file ?? basename($answer->isian) }}</span>
                        @endforeach
                        <input type="file" name="detail_files[{{ $field->getKey() }}]" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full rounded-lg border p-3">
                    </label>
                @endforeach
                @foreach ($kegiatan->dokumen->whereNull('id_detail_kegiatan') as $dokumen)
                    <p class="break-all text-sm text-gray-600">{{ $dokumen->nama_file }}</p>
                @endforeach
                <label class="grid gap-2">
                    {{ $kegiatan->kategori->lampiran_peserta ? 'Tambah lampiran peserta' : 'Tambah dokumen pendukung' }}
                    <input type="file" name="lampiran" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full rounded-lg border p-3">
                </label>
            </fieldset>
        @endif
        <div class="flex items-center justify-end gap-4">
            @if ($draft)
                <a href="{{ route('pengajuan.dosen.show', $kegiatan) }}">Batal</a>
            @elseif (! empty($isStudent))
                <a href="{{ route('kegiatan.index') }}">Batal</a>
            @else
                <a href="{{ route('dosen.kegiatan.show', $kegiatan) }}">Batal</a>
            @endif
            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">{{ $draft ? 'Simpan Draft' : 'Simpan' }}</button>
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
