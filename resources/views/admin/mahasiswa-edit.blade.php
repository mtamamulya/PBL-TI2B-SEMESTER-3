{{--
    resources/views/admin/mahasiswa-edit.blade.php
    Form edit mahasiswa -> PUT /admin/mahasiswa/{id} (MahasiswaController@update via ApiClient).
--}}
@extends('layouts.admin')

@section('title', 'Edit Mahasiswa')

@php
    $mhsId       = $mahasiswa['id'] ?? request()->route('id');
    $mahasiswa   = $mahasiswa ?? [];
    $tahun       = $tahun ?? range((int) date('Y'), (int) date('Y') - 9);
    $statusAkad  = $statusAkad ?? ($mahasiswa['allowed_statuses'] ?? ['Aktif', 'Cuti', 'Drop Out', 'Meninggal Dunia']);
    $fotoUrl     = $fotoUrl ?? null;
    $statusFinal = in_array($mahasiswa['status'] ?? '', ['Lulus', 'Drop Out', 'Meninggal Dunia'], true);

    $field  = 'w-full rounded-lg border border-black/[0.06] bg-white px-4 py-1.5 text-base tracking-[-0.18px] text-[#2E2E2E] outline-none placeholder:text-[#A8A8A8] focus:border-[#2277FF] disabled:cursor-not-allowed disabled:bg-[#F9F9FB] disabled:text-[#8A8A90]';
    $label  = 'text-base font-medium leading-[22px] tracking-[-0.18px] text-[#0A0A0A]';
    $hint   = 'text-base tracking-[-0.18px] text-[#A8A8A8]';
    $error  = 'text-sm text-[#FF3F3F]';
    $card   = 'flex flex-col gap-6 rounded-md border border-black/[0.06] bg-white px-4 pb-6 pt-4';
    $select = 'h-10 w-full cursor-pointer appearance-none rounded-lg border border-black/[0.06] bg-white px-4 text-base tracking-[-0.18px] text-[#2E2E2E] outline-none focus:border-[#2277FF] disabled:cursor-not-allowed disabled:bg-[#F9F9FB] disabled:text-[#8A8A90]';
@endphp

@section('content')
<main class="flex flex-col gap-8 px-4 py-8 lg:px-6">
    <div class="flex flex-col gap-2">
        <h1 class="text-[32px] font-bold leading-[38px] tracking-[-0.2px]">Edit Mahasiswa</h1>
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-lg font-medium text-[#A8A8A8] lg:text-2xl lg:leading-[30px] lg:tracking-[-0.15px]">
            <a href="{{ \Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard', [], false) : '/admin/dashboard' }}" class="transition-colors hover:text-[#2277FF]">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.mahasiswa', [], false) }}" class="transition-colors hover:text-[#2277FF]">Data Mahasiswa</a>
            <span>/</span>
            <a href="{{ route('admin.mahasiswa.show', ['id' => $mhsId], false) }}" class="transition-colors hover:text-[#2277FF]">Detail</a>
            <span>/</span>
            <span>Edit</span>
        </nav>   
    </div>

    @if ($statusFinal)
        <div class="rounded-md border border-[#FFD9D9] bg-[#FFEDED] px-4 py-3 text-sm font-medium text-[#E5484D]" role="alert">
            Data mahasiswa berstatus <strong>{{ $mahasiswa['status'] }}</strong> sudah dikunci secara permanen dan tidak dapat diubah lagi.
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-md border border-[#FFD9D9] bg-[#FFEDED] px-4 py-3 text-sm text-[#E5484D]" role="alert">
            <p class="font-semibold">Perubahan belum disimpan. Periksa kembali isian berikut:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.mahasiswa.update', ['id' => $mhsId], false) }}" enctype="multipart/form-data" class="flex flex-col gap-6 rounded-lg bg-white px-4 pb-6 pt-4">
        @csrf
        @method('PUT')

        {{-- ============ 1. Identitas Mahasiswa ============ --}}
        <div class="{{ $card }}">
            <div class="flex items-center gap-[11px]">
                <div class="flex size-6 items-center justify-center rounded-full bg-[#2277FF] text-sm font-semibold text-white">1</div>
                <div class="text-sm font-semibold text-[#0A0A0A]">Identitas Mahasiswa</div>
            </div>
            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-4 md:flex-row">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="nama" class="{{ $label }}">Nama lengkap<span class="text-[#FF3F3F]"> *</span></label>
                        <input id="nama" name="nama" required @disabled($statusFinal) value="{{ old('nama', $mahasiswa['nama'] ?? '') }}" class="{{ $field }}">
                        @error('nama') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="nim" class="{{ $label }}">NIM<span class="text-[#FF3F3F]"> *</span></label>
                        <input id="nim" name="nim" required @disabled($statusFinal) value="{{ old('nim', $mahasiswa['nim'] ?? '') }}" class="{{ $field }}">
                        @error('nim') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ 2. Data Akademik ============ --}}
        <div class="{{ $card }}">
            <div class="flex items-center gap-[11px]">
                <div class="flex size-6 items-center justify-center rounded-full bg-[#2277FF] text-sm font-semibold text-white">2</div>
                <div class="text-sm font-semibold text-[#0A0A0A]">Data Akademik</div>
            </div>
            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-4 md:flex-row">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="angkatan" class="{{ $label }}">Angkatan (tahun masuk)<span class="text-[#FF3F3F]"> *</span></label>
                        <div class="relative">
                            <select id="angkatan" name="angkatan" @disabled($statusFinal) class="{{ $select }}">
                                @foreach ($tahun as $y)
                                    <option value="{{ $y }}" @selected((string) old('angkatan', $mahasiswa['angkatan'] ?? '') === (string) $y)>{{ $y }}</option>
                                @endforeach
                            </select>
                            <svg class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6 -6" /></svg>
                        </div>
                        @error('angkatan') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="status" class="{{ $label }}">Status akademik<span class="text-[#FF3F3F]"> *</span></label>
                        <div class="relative">
                            <select id="status" name="status" @disabled($statusFinal) class="{{ $select }}">
                                @foreach ($statusAkad as $s)
                                    <option value="{{ $s }}" @selected(old('status', $mahasiswa['status'] ?? '') === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                            <svg class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[#1C2024]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6 -6" /></svg>
                        </div>
                        @error('status') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ 3. Akun Login ============ --}}
        <div class="{{ $card }}">
            <div class="flex items-center gap-[11px]">
                <div class="flex size-6 items-center justify-center rounded-full bg-[#2277FF] text-sm font-semibold text-white">3</div>
                <div class="text-sm font-semibold text-[#0A0A0A]">Akun Login</div>
            </div>
            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-4 md:flex-row">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="email" class="{{ $label }}">Email akun<span class="text-[#FF3F3F]"> *</span></label>
                        <input id="email" name="email" type="email" required @disabled($statusFinal) value="{{ old('email', $mahasiswa['email'] ?? '') }}" class="{{ $field }}">
                        <div class="{{ $hint }}">Email harus unik menggunakan domain @mhs.polines.ac.id.</div>
                        @error('email') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="hidden flex-1 md:block"></div>
                </div>

                <div class="flex flex-col gap-4 md:flex-row">
                    {{-- Password baru --}}
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="password" class="{{ $label }}">Password baru<span class="text-[#A8A8A8]"> (opsional)</span></label>
                        <div class="relative">
                            <input id="password" name="password" type="password" @disabled($statusFinal) autocomplete="new-password" placeholder="kosongkan jika tidak diubah" class="{{ $field }} pr-10">
                            <button type="button" id="toggle-password" @disabled($statusFinal) aria-label="Tampilkan atau sembunyikan password" class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-[#A8A8A8] transition-colors hover:text-[#2E2E2E] disabled:cursor-not-allowed">
                                <svg id="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6" /></svg>
                                <svg id="icon-eye-off" class="hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.585 10.587a2 2 0 0 0 2.829 2.828" /><path d="M16.681 16.673a8.717 8.717 0 0 1 -4.681 1.327c-3.6 0 -6.6 -2 -9 -6c1.272 -2.12 2.712 -3.678 4.32 -4.674m2.86 -1.146a9.055 9.055 0 0 1 1.82 -.18c3.6 0 6.6 2 9 6c-.666 1.11 -1.379 2.067 -2.138 2.87" /><path d="M3 3l18 18" /></svg>
                            </button>
                        </div>
                        <div class="{{ $hint }}">Password lama tidak ditampilkan. Isi hanya jika ingin menggantinya.</div>
                        @error('password') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    {{-- Foto profil --}}
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <span class="{{ $label }}">Foto profil<span class="text-[#A8A8A8]"> (opsional)</span></span>
                        <div class="flex items-center gap-6">
                            <div class="relative size-[96px] shrink-0">
                                <div class="flex size-full items-center justify-center overflow-hidden rounded-full bg-[#E4C9AE]">
                                    <img id="foto-preview" src="{{ $fotoUrl ?? '' }}" alt="Foto profil" class="size-full object-cover {{ $fotoUrl ? '' : 'hidden' }}">
                                    <span id="foto-inisial" class="text-5xl font-bold text-[#7A4A1E] {{ $fotoUrl ? 'hidden' : '' }}">{{ mb_strtoupper(mb_substr($mahasiswa['nama'] ?? 'M', 0, 1)) }}</span>
                                </div>
                                @unless ($statusFinal)
                                    <label for="foto" title="Pilih foto" class="absolute bottom-0 right-0 flex size-10 cursor-pointer items-center justify-center rounded-full border-2 border-white bg-[#2277FF] text-white">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>
                                    </label>
                                    <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                                @endunless
                            </div>
                            <div class="flex flex-col gap-2">
                                <div id="foto-hint" class="{{ $hint }}">
                                    {{ $fotoUrl ? 'Klik pensil untuk mengganti foto.' : 'Belum ada foto. Klik pensil untuk memilih.' }} JPG, PNG, atau WebP, maksimal 2 MB.
                                </div>
                                @unless ($statusFinal)
                                    <label id="wrap-hapus-foto" class="{{ $fotoUrl ? 'flex' : 'hidden' }} items-center gap-2 text-sm text-[#2E2E2E]">
                                        <input id="hapus_foto" type="checkbox" name="hapus_foto" value="1" class="size-4 accent-[#FF3F3F]">
                                        Hapus foto saat ini
                                    </label>
                                @endunless
                            </div>
                        </div>
                        <p id="err-foto" class="{{ $error }}" hidden></p>
                        @error('foto') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Tombol --}}
        <div class="flex flex-wrap items-center gap-4">
            <a href="{{ route('admin.mahasiswa.show', ['id' => $mhsId], false) }}" class="cursor-pointer rounded-md bg-[#FF3F3F] px-4 py-2 text-lg font-medium leading-[22px] tracking-[-0.18px] text-[#FEFEFE] shadow-[0_1px_2px_rgba(0,0,0,0.12)]">{{ $statusFinal ? 'Kembali' : 'Batal' }}</a>
            @unless ($statusFinal)
                <button type="submit" class="cursor-pointer rounded-md bg-[#2277FF] px-4 py-2 text-lg font-medium leading-[22px] tracking-[-0.18px] text-[#FEFEFE] shadow-[0_1px_2px_rgba(0,0,0,0.12)]">Simpan Perubahan</button>
            @endunless
        </div>
    </form>
</main>
@endsection

@push('scripts')
<script>
(function () {
    var inputFoto = document.getElementById('foto');
    var preview = document.getElementById('foto-preview');
    var inisial = document.getElementById('foto-inisial');
    var errFoto = document.getElementById('err-foto');
    var hapusFoto = document.getElementById('hapus_foto');
    var allowed = ['image/jpeg', 'image/png', 'image/webp'];
    var selectAngkatan = document.getElementById('angkatan');
    var selectStatus = document.getElementById('status');
    var statusAwal = @json($mahasiswa['status'] ?? 'Aktif');
    var STATUS_REGULER = ['Aktif', 'Cuti', 'Drop Out', 'Meninggal Dunia'];
    var STATUS_SEMUA = ['Aktif', 'Cuti', 'Drop Out', 'Skripsi/TA', 'Lulus', 'Meninggal Dunia'];
    var STATUS_FINAL = ['Lulus', 'Drop Out', 'Meninggal Dunia'];
    var inputPassword = document.getElementById('password');
    var togglePassword = document.getElementById('toggle-password');
    var iconEye = document.getElementById('icon-eye');
    var iconEyeOff = document.getElementById('icon-eye-off');

    if (inputFoto) {
        inputFoto.addEventListener('change', function () {
            errFoto.textContent = '';
            errFoto.hidden = true;
            var file = inputFoto.files[0];
            if (!file) return;

            if (!allowed.includes(file.type)) {
                errFoto.textContent = 'Foto harus berformat JPG, PNG, atau WebP.';
                errFoto.hidden = false;
                inputFoto.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                errFoto.textContent = 'Ukuran foto maksimal 2 MB.';
                errFoto.hidden = false;
                inputFoto.value = '';
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            inisial.classList.add('hidden');
            if (hapusFoto) hapusFoto.checked = false;
        });
    }

    if (hapusFoto) {
        hapusFoto.addEventListener('change', function () {
            if (!hapusFoto.checked) return;
            inputFoto.value = '';
            preview.classList.add('hidden');
            inisial.classList.remove('hidden');
        });
    }

    function hitungSemesterDariAngkatan(angkatan) {
        var now = new Date();
        var bulan = now.getMonth() + 1;
        var tahun = now.getFullYear();
        var isGenap = bulan < 7;
        var tahunAwal = isGenap ? tahun - 1 : tahun;
        return Math.max(1, ((tahunAwal - angkatan) * 2) + (isGenap ? 2 : 1));
    }

    if (selectAngkatan && selectStatus) {
        selectAngkatan.addEventListener('change', function () {
            if (STATUS_FINAL.includes(statusAwal)) {
                return;
            }
            var angkatan = parseInt(selectAngkatan.value, 10);
            var sem = hitungSemesterDariAngkatan(angkatan);
            var pilihanSaatIni = selectStatus.value;
            var bolehTaLulus = sem > 8 || statusAwal === 'Skripsi/TA';
            var opsi = bolehTaLulus ? STATUS_SEMUA : STATUS_REGULER;

            selectStatus.innerHTML = opsi.map(function (s) {
                return '<option value="' + s + '">' + s + '</option>';
            }).join('');

            selectStatus.value = opsi.includes(pilihanSaatIni) ? pilihanSaatIni : opsi[0];
        });
    }

    if (inputPassword && togglePassword) {
        togglePassword.addEventListener('click', function () {
            var isHidden = inputPassword.type === 'password';
            inputPassword.type = isHidden ? 'text' : 'password';
            iconEye.classList.toggle('hidden', isHidden);
            iconEyeOff.classList.toggle('hidden', !isHidden);
        });
    }
})();
</script>
@endpush