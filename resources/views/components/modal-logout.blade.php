@props(['peran'])

<div x-show="openLogoutModal" x-cloak x-transition.opacity
     x-on:keydown.escape.window="openLogoutModal = false"
     class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
     x-on:click.self="openLogoutModal = false">
    <div role="alertdialog" aria-modal="true" aria-labelledby="judul-logout-header" aria-describedby="pesan-logout-header"
         class="max-h-full w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start gap-3.5">
            <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-red-100 text-[#EF4444]">
                <svg aria-hidden="true" class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
            </div>
            <div class="flex flex-col gap-1">
                <h3 id="judul-logout-header" class="text-base font-bold text-[#111827] sm:text-lg">Keluar dari aplikasi?</h3>
                <p id="pesan-logout-header" class="text-xs leading-relaxed text-[#6B7280]">
                    Apakah Anda yakin ingin keluar dari akun ini? Anda perlu masuk kembali untuk mengakses halaman {{ $peran }}.
                </p>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-2 border-t border-[#F3F4F6] pt-4">
            <button type="button" x-ref="batalLogout" x-on:click="openLogoutModal = false"
                    class="cursor-pointer rounded-xl border border-[#E5E7EB] bg-white px-4 py-2 text-xs font-semibold text-[#4B5563] transition hover:bg-gray-50">
                Batal
            </button>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit"
                        class="cursor-pointer rounded-xl bg-[#EF4444] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-red-600">
                    Ya, Keluar
                </button>
            </form>
        </div>
    </div>
</div>
