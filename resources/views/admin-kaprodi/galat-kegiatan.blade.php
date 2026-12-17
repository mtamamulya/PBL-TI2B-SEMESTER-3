@if (!empty($apiError) || session('error') || !empty($pesanTambahan))
    <div role="alert" x-data class="mt-4 flex flex-col gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0 space-y-1 break-words">
            @if (session('error'))
                <p>{{ session('error') }}</p>
            @endif
            @if (!empty($pesanTambahan))
                <p>{{ $pesanTambahan }}</p>
            @endif
            @if (!empty($apiError))
                <p>{{ $daftar }} gagal dimuat. Silakan coba lagi.</p>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-2">
            @if (!empty($apiError))
                <a href="{{ request()->fullUrlWithoutQuery(['status']) }}" class="rounded-md border border-red-300 bg-white px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">Muat Ulang</a>
            @endif
            <button type="button" x-on:click="$root.remove()" aria-label="Tutup pesan galat" class="cursor-pointer px-1 font-bold text-red-700 hover:opacity-75">&times;</button>
        </div>
    </div>
@endif
