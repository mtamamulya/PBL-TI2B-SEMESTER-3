@if (!empty($sorot))
    @php($pilihan = collect($rows)->firstWhere('id', $sorot))
    <style>
        #tabel.dataTable > tbody > tr[aria-current="true"] > td {
            background: #eaf2ff;
            color: #123e83;
        }
        #tabel.dataTable > tbody > tr[aria-current="true"] > td:first-child {
            box-shadow: inset 4px 0 #2277ff;
            font-weight: 600;
        }
    </style>
    <div id="sorot-pengajuan" role="status"
         class="flex scroll-mt-24 flex-wrap items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        @if ($pilihan)
            <p class="min-w-0 break-words">Dipilih dari dashboard &middot; <strong>{{ $pilihan['nama'] }}</strong> &mdash; {{ $pilihan['pengaju'] }}</p>
        @else
            <p>Pengajuan yang dipilih sudah tidak tersedia di daftar ini.</p>
        @endif
        <a href="{{ url()->current() }}" class="font-medium text-blue-700 underline">Hapus sorotan</a>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('sorot-pengajuan').scrollIntoView({ block: 'start' });
        });
    </script>
@endif
