@props(['items' => []])

<nav aria-label="Breadcrumb" {{ $attributes->class('text-xl font-medium leading-[30px] tracking-[-0.15px] text-[#A8A8A8] sm:text-2xl') }}>
    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
        @foreach ($items as $item)
            @php
                $label = $item[0];
                $routeName = $item[1] ?? null;
                $routeParams = $item[2] ?? [];
                $last = $loop->last;
            @endphp
            <li class="flex items-center gap-x-2">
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
