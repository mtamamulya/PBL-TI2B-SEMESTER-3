@props(['nama', 'url' => null])

@if (filled($url))
    <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="Lihat {{ $nama }}"
       class="inline-flex rounded-md bg-[#CDDEF9] p-1.5 text-[#2277FF] hover:brightness-95">
@else
    <button type="button" disabled title="Tautan dokumen tidak tersedia"
            aria-label="Tautan dokumen {{ $nama }} tidak tersedia"
            class="inline-flex cursor-not-allowed rounded-md bg-gray-100 p-1.5 text-gray-400">
@endif
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6" /></svg>
@if (filled($url))
    </a>
@else
    </button>
@endif
