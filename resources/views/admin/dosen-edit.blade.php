{{--
    resources/views/admin/dosen-edit.blade.php
    Form edit dosen -> PUT /admin/dosen/{id} (AdminDosenController@update via ApiClient).
    Nilai terisi ulang otomatis (old) bila validasi gagal.
--}}
@extends('layouts.admin')

@section('title', 'Edit Dosen')

@php
    $field    = 'w-full rounded-lg border border-black/[0.06] bg-white px-4 text-base tracking-[-0.18px] text-[#2E2E2E] outline-none placeholder:text-[#A8A8A8] focus:border-[#2277FF]';
    $label    = 'text-base font-medium leading-[22px] tracking-[-0.18px] text-[#0A0A0A]';
    $hint     = 'text-base leading-[22px] tracking-[-0.18px] text-[#A8A8A8]';
    $error    = 'text-sm text-[#FF3F3F]';
    $chev     = '<svg class="pointer-events-none absolute right-4 top-1/2 size-[18px] -translate-y-1/2 text-[#1C2024]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6 -6" /></svg>';
    $fotoLama = $dosen['foto'] ?? null;
    $fotoPublikLama = $dosen['foto_publik'] ?? null;
    $fotoPublikLama = $fotoPublikLama ? (\Illuminate\Support\Str::startsWith($fotoPublikLama, ['http://', 'https://', '/']) ? $fotoPublikLama : '/storage/'.$fotoPublikLama) : null;
    $inisial  = strtoupper(mb_substr(trim($dosen['nama_lengkap'] ?? '') ?: 'D', 0, 1));
@endphp

@section('content')
<main class="flex flex-col gap-8 px-4 py-8 md:px-6">
    <div class="flex flex-col gap-2">
        <h1 class="text-[32px] font-bold leading-[38px] tracking-[-0.2px]">Edit Dosen</h1>
        <p class="text-xl font-medium tracking-[-0.15px] text-[#A8A8A8] md:text-2xl md:leading-[30px]">Dashboard / Data Dosen / Detail / Edit</p>
    </div>

    <form method="POST" action="{{ route('admin.dosen.update', $dosen['id']) }}" enctype="multipart/form-data" class="flex flex-col items-end gap-6 rounded-lg bg-white px-4 pb-6 pt-4">
        @csrf
        @method('PUT')

        <div class="flex w-full flex-col gap-6">

            @if ($errors->any())
                <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    Perubahan belum disimpan. Periksa isian yang bertanda merah di bawah.
                </div>
            @endif

            {{-- ============ 1. Identitas Dosen ============ --}}
            <section class="flex flex-col gap-6 rounded-md border border-black/[0.06] bg-white px-4 pb-6 pt-4">
                <div class="flex items-center gap-[11px]">
                    <span class="flex size-6 items-center justify-center rounded-full bg-[#2277FF] text-sm font-semibold text-white">1</span>
                    <h2 class="text-sm font-semibold tracking-[-0.16px] text-[#0A0A0A]">Identitas Dosen</h2>
                </div>

                <div class="flex flex-col gap-4 md:flex-row md:items-start">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="nama_lengkap" class="{{ $label }}">Nama lengkap<span class="text-[#FF3F3F]"> *</span></label>
                        <input id="nama_lengkap" name="nama_lengkap" required value="{{ old('nama_lengkap', $dosen['nama_lengkap']) }}" class="{{ $field }} h-[36px]">
                        @error('nama_lengkap') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="nip" class="{{ $label }}">NIP<span class="text-[#FF3F3F]"> *</span></label>
                        <input id="nip" name="nip" required inputmode="numeric" value="{{ old('nip', $dosen['nip']) }}" class="{{ $field }} h-[36px]">
                        @error('nip') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-4 md:flex-row md:items-start">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="status_dosen" class="{{ $label }}">Status dosen<span class="text-[#FF3F3F]"> *</span></label>
                        <div class="relative">
                            <select id="status_dosen" name="status_dosen" class="{{ $field }} h-10 appearance-none pr-10">
                                @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Tidak Aktif'] as $v => $t)
                                    <option value="{{ $v }}" @selected(old('status_dosen', $dosen['status_dosen']) === $v)>{{ $t }}</option>
                                @endforeach
                            </select>
                            {!! $chev !!}
                        </div>
                        @error('status_dosen') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="hidden flex-1 md:block"></div>
                </div>
            </section>

            {{-- ============ 2. Akun Login ============ --}}
            <section class="flex flex-col gap-6 rounded-md border border-black/[0.06] bg-white px-4 pb-6 pt-4">
                <div class="flex items-center gap-[11px]">
                    <span class="flex size-6 items-center justify-center rounded-full bg-[#2277FF] text-sm font-semibold text-white">2</span>
                    <h2 class="text-sm font-semibold tracking-[-0.16px] text-[#0A0A0A]">Akun Login</h2>
                </div>

                <div class="flex flex-col gap-4 md:flex-row md:items-start">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="email" class="{{ $label }}">Email akun<span class="text-[#FF3F3F]"> *</span></label>
                        <input id="email" name="email" type="email" placeholder="nama@polines.ac.id" pattern="[^@\s]+@polines\.ac\.id" title="Gunakan email institusi @polines.ac.id" required value="{{ old('email', $dosen['email']) }}" class="{{ $field }} h-[36px]">
                        <p class="{{ $hint }}">Gunakan institusi (@polines.ac.id)</p>
                        @error('email') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="role" class="{{ $label }}">Role</label>
                        <div class="relative">
                            <select id="role" name="role" class="{{ $field }} h-10 appearance-none pr-10">
                                @foreach ($roles as $v => $t)
                                    <option value="{{ $v }}" @selected(old('role', $dosen['role']) === $v)>{{ $t }}</option>
                                @endforeach
                            </select>
                            {!! $chev !!}
                        </div>
                        @error('role') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-4 md:flex-row md:items-start">
                    {{-- KIRI: Password baru --}}
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="password" class="{{ $label }}">Password baru<span class="text-[#A8A8A8]"> (opsional)</span></label>
                        <div class="relative">
                            <input id="password" name="password" type="password" autocomplete="new-password" placeholder="kosongkan jika tidak diubah" class="{{ $field }} h-[36px] pr-10">
                            <button type="button" id="toggle-password" aria-label="Tampilkan atau sembunyikan password" class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-[#A8A8A8] transition-colors hover:text-[#2E2E2E]">
                                <svg id="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6" /></svg>
                                <svg id="icon-eye-off" class="hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.585 10.587a2 2 0 0 0 2.829 2.828" /><path d="M16.681 16.673a8.717 8.717 0 0 1 -4.681 1.327c-3.6 0 -6.6 -2 -9 -6c1.272 -2.12 2.712 -3.678 4.32 -4.674m2.86 -1.146a9.055 9.055 0 0 1 1.82 -.18c3.6 0 6.6 2 9 6c-.666 1.11 -1.379 2.067 -2.138 2.87" /><path d="M3 3l18 18" /></svg>
                            </button>
                        </div>
                        <p class="{{ $hint }}">Password lama tidak ditampilkan. Isi hanya jika ingin menggantinya.</p>
                        @error('password') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    {{-- KANAN: Foto profil --}}
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <span class="{{ $label }}">Foto profil<span class="text-[#A8A8A8]"> (opsional)</span></span>

                        <div class="flex items-center gap-4">
                            <div class="relative size-[96px] shrink-0">
                                <div class="flex size-full items-center justify-center overflow-hidden rounded-full bg-[#E4C9AE] text-4xl font-semibold text-[#7A4A1E]">
                                    <img id="foto-preview" alt="Foto profil" src="{{ $fotoLama }}"
                                        class="{{ $fotoLama ? '' : 'hidden' }} size-full object-cover">
                                    <span id="foto-placeholder" class="{{ $fotoLama ? 'hidden' : '' }}">{{ $inisial }}</span>
                                </div>

                                <button type="button" onclick="document.getElementById('foto').click()" title="Ganti foto" aria-label="Ganti foto profil"
                                    class="absolute bottom-0 right-0 flex size-8 items-center justify-center rounded-full border-2 border-white bg-[#2277FF] text-white shadow hover:bg-[#1A63D8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2277FF]/40">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L18.5 9.5a2.828 2.828 0 1 0 -4 -4L4 16v4" /><path d="M13.5 6.5l4 4" /></svg>
                                </button>
                            </div>

                            <p id="foto-info" class="{{ $hint }}">
                                {{ $fotoLama ? 'Foto saat ini. Klik pensil untuk mengganti.' : 'Belum ada foto. Klik pensil untuk memilih. JPG, PNG, atau WebP, maksimal 2 MB.' }}
                            </p>
                        </div>

                        <input id="foto" name="foto" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only">
                        @error('foto') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-4 md:flex-row md:items-start">
                {{-- Foto publik (opsional): tampil di halaman depan (landing page), terpisah dari foto profil akun --}}
                <div class="flex min-w-0 flex-1 flex-col gap-2">
                    <span class="{{ $label }}">Foto publik<span class="text-[#A8A8A8]"> (opsional, untuk halaman depan)</span></span>

                    <div class="flex items-center gap-4">
                        <div class="relative h-[128px] w-[96px] shrink-0">
                            <div class="flex size-full items-center justify-center overflow-hidden rounded-xl bg-[#E5E7EB] text-[#9CA3AF]">
                                <img id="foto-publik-preview" alt="Foto publik" src="{{ $fotoPublikLama }}" class="{{ $fotoPublikLama ? '' : 'hidden' }} size-full object-cover">
                                <svg id="foto-publik-placeholder" class="h-[86%] w-full {{ $fotoPublikLama ? 'hidden' : '' }}" viewBox="0 0 120 150" fill="currentColor" aria-hidden="true">
                                    <circle cx="60" cy="42" r="27" />
                                    <path d="M10 150C10 112 32 88 60 88C88 88 110 112 110 150Z" />
                                </svg>
                            </div>

                            <button type="button" onclick="document.getElementById('foto_publik').click()" title="Pilih foto publik" aria-label="Pilih foto publik"
                                class="absolute bottom-0 right-0 flex size-8 items-center justify-center rounded-full border-2 border-white bg-[#2277FF] text-white shadow hover:bg-[#1A63D8]">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L18.5 9.5a2.828 2.828 0 1 0 -4 -4L4 16v4" /><path d="M13.5 6.5l4 4" /></svg>
                            </button>
                        </div>

                        <p id="foto-publik-info" class="{{ $hint }}">
                            {{ $fotoPublikLama ? 'Foto saat ini. Klik pensil untuk mengganti.' : 'Belum ada foto publik, halaman depan menampilkan siluet. Klik pensil untuk memilih. JPG, PNG, atau WebP, maksimal 2 MB.' }}
                        </p>
                    </div>

                    <input id="foto_publik" name="foto_publik" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    @error('foto_publik') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                    <div class="hidden flex-1 md:block"></div>
                </div>
            </section>

            {{-- ============ 3. Pangkat dan golongan ============ --}}
            <section class="flex flex-col gap-6 rounded-md border border-black/[0.06] bg-white px-4 pb-6 pt-4">
                <div class="flex items-center gap-[11px]">
                    <span class="flex size-6 items-center justify-center rounded-full bg-[#2277FF] text-sm font-semibold text-white">3</span>
                    <h2 class="text-sm font-semibold tracking-[-0.16px] text-[#0A0A0A]">Pangkat dan golongan</h2>
                </div>

                <div class="flex flex-col gap-2">
                    <p class="text-base leading-[22px] tracking-[-0.18px]">
                        <span class="font-semibold">Tambah riwayat pangkat baru</span>
                        <span class="font-medium text-[#A8A8A8]">(opsional)</span>
                    </p>
                    <p class="text-base font-medium leading-[22px] tracking-[-0.18px] text-[#A8A8A8]">
                        Isi hanya jika dosen naik pangkat atau golongan. Riwayat lama tetap tersimpan, dan baris terbaru menjadi pangkat saat ini.
                    </p>
                </div>

                <div class="flex flex-col gap-4 md:flex-row md:items-start">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="pangkat" class="{{ $label }}">Pangkat</label>
                        <div class="relative">
                            <select id="pangkat" name="pangkat" class="{{ $field }} h-10 appearance-none pr-10">
                                <option value="">Pilih pangkat</option>
                                @foreach ($jabatan as $o)
                                    <option value="{{ $o }}" @selected(old('pangkat', $dosen['pangkat']) === $o)>{{ $o }}</option>
                                @endforeach
                            </select>
                            {!! $chev !!}
                        </div>
                        @error('pangkat') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="golongan" class="{{ $label }}">Golongan</label>
                        <div class="relative">
                            <select id="golongan" name="golongan" class="{{ $field }} h-10 appearance-none pr-10">
                                <option value="">Pilih golongan</option>
                                @foreach ($golongan as $o)
                                    <option value="{{ $o }}" @selected(old('golongan', $dosen['golongan']) === $o)>{{ $o }}</option>
                                @endforeach
                            </select>
                            {!! $chev !!}
                        </div>
                        @error('golongan') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-4 md:flex-row md:items-start">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="nomor_sk" class="{{ $label }}">Nomor SK</label>
                        <input id="nomor_sk" name="nomor_sk" value="{{ old('nomor_sk', $dosen['nomor_sk']) }}" placeholder="Nomor SK kenaikan pangkat" class="{{ $field }} h-[36px]">
                        @error('nomor_sk') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <label for="tanggal_sk" class="{{ $label }}">Tanggal SK</label>
                        <div class="relative">
                            <input id="tanggal_sk" name="tanggal_sk" type="date" value="{{ old('tanggal_sk', $dosen['tanggal_sk']) }}" class="{{ $field }} h-[36px] pr-10 [&::-webkit-calendar-picker-indicator]:opacity-0">
                            <button type="button" aria-label="Pilih tanggal" onclick="const i = document.getElementById('tanggal_sk'); try { i.showPicker(); } catch (e) { i.focus(); }" class="absolute right-3 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-[#A8A8A8] hover:text-[#2277FF]"><svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-12z" /><path d="M16 3v4" /><path d="M8 3v4" /><path d="M4 11h16" /><path d="M11 15h1" /><path d="M12 15v3" /></svg></button>
                        </div>
                        @error('tanggal_sk') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>
        </div>

        {{-- Tombol --}}
        <div class="flex w-full flex-wrap items-center justify-end gap-4">
            <a href="{{ route('admin.dosen.show', $dosen['id']) }}" class="rounded-md bg-[#FF3F3F] px-4 py-2 text-lg font-medium tracking-[-0.18px] text-[#FEFEFE] shadow-[0_1px_2px_rgba(0,0,0,0.12)]">Batal</a>
            <button type="submit" class="rounded-md bg-[#2277FF] px-4 py-2 text-lg font-medium tracking-[-0.18px] text-[#FEFEFE] shadow-[0_1px_2px_rgba(0,0,0,0.12)]">Simpan Perubahan</button>
        </div>
    </form>
</main>
@endsection

@push('scripts')
<script>
    (function () {
        var input = document.getElementById('foto');
        var img = document.getElementById('foto-preview');
        var ph = document.getElementById('foto-placeholder');
        var info = document.getElementById('foto-info');
        var inputPassword = document.getElementById('password');
        var togglePassword = document.getElementById('toggle-password');
        var iconEye = document.getElementById('icon-eye');
        var iconEyeOff = document.getElementById('icon-eye-off');

        if (!input) return;

        input.addEventListener('change', function () {
            var f = input.files && input.files[0];
            if (!f) return;
            if (f.size > 2 * 1024 * 1024) {
                info.textContent = 'Ukuran foto melebihi 2 MB. Pilih foto lain.';
                info.classList.add('text-[#E11D2E]');
                input.value = '';
                return;
            }
            info.classList.remove('text-[#E11D2E]');
            info.textContent = f.name;
            img.src = URL.createObjectURL(f);
            img.classList.remove('hidden');
            ph.classList.add('hidden');
        });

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

<script>
    // Pratinjau foto publik (terpisah dari foto profil)
    (function () {
        var input = document.getElementById('foto_publik');
        if (!input) return;
        var img = document.getElementById('foto-publik-preview');
        var ph = document.getElementById('foto-publik-placeholder');
        var info = document.getElementById('foto-publik-info');

        input.addEventListener('change', function () {
            var f = input.files && input.files[0];
            if (!f) return;
            if (f.size > 2 * 1024 * 1024) {
                info.textContent = 'Ukuran foto melebihi 2 MB. Pilih foto lain.';
                info.classList.add('text-[#E11D2E]');
                input.value = '';
                return;
            }
            info.classList.remove('text-[#E11D2E]');
            info.textContent = f.name;
            img.src = URL.createObjectURL(f);
            img.classList.remove('hidden');
            ph.classList.add('hidden');
        });
    })();
</script>
@endpush