@props(['status'])

@php
    $indicator = match ($status) {
        'Aktif' => ['dot' => 'bg-[#10B981] group-hover:bg-[#34D399]', 'text' => 'text-[#047857]'],
        'Cuti' => ['dot' => 'bg-[#F59E0B]', 'text' => 'text-[#B45309]'],
        'Drop Out', 'Meninggal Dunia' => ['dot' => 'bg-[#EF4444]', 'text' => 'text-[#B91C1C]'],
        'Lulus', 'Skripsi/TA' => ['dot' => 'bg-[#3B82F6]', 'text' => 'text-[#1D4ED8]'],
        default => ['dot' => 'bg-[#9CA3AF]', 'text' => 'text-[#6B7280]'],
    };
@endphp

<span class="flex items-center gap-1.5">
    <span class="size-2 rounded-full {{ $indicator['dot'] }}"></span>
    Status Akademik: <strong class="{{ $indicator['text'] }} group-hover:text-white">{{ $status }}</strong>
</span>
