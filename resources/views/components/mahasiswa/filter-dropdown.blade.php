@props([
    'id' => null,
    'label' => 'Pilih opsi',
    'placeholder' => 'Pilih...',
    'options' => [],
    'name' => null,
    'value' => '',
    'model' => null,
    'submit' => false,
    'disabledExpression' => null,
    'changeExpression' => null,
    'controlClass' => '',
])

@php
    $options = collect($options)->all();
    $isList = array_is_list($options);
    $choices = collect($options)
        ->map(fn ($text, $key) => [
            'value' => (string) ($isList ? $text : $key),
            'label' => (string) $text,
        ])
        ->values()
        ->all();
    $target = $model ?: 'value';
    $selection = $model ? "{$model} = option.value" : 'value = option.value';
    $clickAction = $selection.'; open = false';
    if ($changeExpression) {
        $clickAction .= "; {$changeExpression}";
    }
    if ($submit) {
        $clickAction .= '; $nextTick(() => $el.closest(\'form\').requestSubmit())';
    }
    $menuId = $id ?: 'filter-dropdown-'.\Illuminate\Support\Str::random(8);
@endphp

<div {{ $attributes->merge(['class' => 'mahasiswa-filter-dropdown relative w-full']) }}
     x-data="{ open: false, value: @js((string) $value), options: @js($choices) }"
     x-on:click.outside="open = false"
     x-on:keydown.escape.stop="open = false; $refs.trigger.focus()">
    @if ($name)
        <input type="hidden" name="{{ $name }}" x-model="{{ $target }}"
               @if ($disabledExpression) :disabled="{{ $disabledExpression }}" @endif>
    @endif
    <button id="{{ $menuId }}-trigger" type="button" x-ref="trigger"
            x-on:click="open = !open"
            aria-label="{{ $label }}"
            aria-controls="{{ $menuId }}"
            :aria-expanded="open"
            @if ($disabledExpression) :disabled="{{ $disabledExpression }}" @endif
            class="mahasiswa-filter-trigger flex h-11 min-h-[42px] w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3 text-left text-sm text-gray-800 outline-none transition focus:border-brand {{ $controlClass }}">
        <span class="min-w-0 flex-1 truncate"
              x-text="options.find(option => option.value === String({{ $target }}))?.label ?? @js($placeholder)"></span>
        <svg class="size-4 shrink-0 text-gray-400 transition-transform" :class="{ 'rotate-180': open }"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 9l6 6l6-6"/>
        </svg>
    </button>
    <div id="{{ $menuId }}" x-cloak x-show="open" x-transition
         role="group" aria-label="Pilihan {{ strtolower($label) }}"
         class="mahasiswa-filter-menu absolute left-0 right-0 top-full z-40 mt-1 max-h-40 overflow-y-auto rounded-lg border border-gray-200 bg-white p-1 shadow-lg">
        <template x-for="option in options" :key="option.value">
            <button type="button"
                    class="flex min-h-9 w-full items-center rounded-md px-2.5 py-2 text-left text-sm text-gray-700 transition hover:bg-blue-50 focus:bg-blue-50 focus:outline-none"
                    :class="{ 'bg-blue-50 font-medium text-brand': String({{ $target }}) === option.value }"
                    x-on:click="{{ $clickAction }}"
                    x-text="option.label"></button>
        </template>
    </div>
</div>
