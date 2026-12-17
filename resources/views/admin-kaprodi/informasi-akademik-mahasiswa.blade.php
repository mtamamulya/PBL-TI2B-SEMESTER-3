<div class="flex w-full flex-col gap-3">
    <div class="text-base font-medium text-[#2E2E2E]">Informasi akademik</div>
    <div class="flex flex-col gap-6 rounded-lg bg-[rgba(34,119,255,0.06)] p-5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
        @foreach ($academic as [$k, $v])
            <div class="flex min-w-0 max-w-full flex-col gap-1.5">
                <div class="text-base font-medium text-[#A8A8A8]">{{ $k }}</div>
                <div class="text-base font-semibold text-[#2E2E2E] [overflow-wrap:anywhere]">{{ $v }}</div>
            </div>
        @endforeach
    </div>
</div>
