@props(['items' => []])

<nav aria-label="Breadcrumb" {{ $attributes->class('text-sm font-medium leading-5 tracking-[-0.15px] text-[#A8A8A8] sm:text-base sm:leading-6 lg:text-xl lg:leading-[30px] xl:text-2xl') }}>
    <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1 sm:gap-x-2">
        @foreach ($items as $item)
            @php
                $label = $item[0];
                $routeName = $item[1] ?? null;
                $routeParams = $item[2] ?? [];
                $last = $loop->last;
            @endphp
            <li class="flex items-center gap-x-1.5 sm:gap-x-2">
                @if (! $last && $routeName && Route::has($routeName))
                    <a href="{{ route($routeName, $routeParams) }}"
                       class="transition hover:text-[#2563EB] hover:underline">
                        {{ $label }}
                    </a>
                @else
                    <span @if ($last) aria-current="page" class="font-medium text-[#2563EB]" @endif>{{ $label }}</span>
                @endif
                @unless ($last)
                    <span aria-hidden="true">/</span>
                @endunless
            </li>
        @endforeach
    </ol>
</nav>
