@props([
    'title',
    'value',
    'description' => null,
    'tone' => 'indigo',
])

@php
    $tones = [
        'indigo' => 'bg-indigo-500',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        'slate' => 'bg-slate-400',
    ];
    $toneClass = $tones[$tone] ?? $tones['indigo'];
@endphp

<section {{ $attributes->merge(['class' => 'rounded-xl border border-gray-200 bg-white p-5 shadow-sm']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-medium text-gray-500">{{ $title }}</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-gray-900">{{ $value }}</p>
            @if($description)
                <p class="mt-1 text-xs text-gray-500">{{ $description }}</p>
            @endif
        </div>
        <span aria-hidden="true" class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $toneClass }}"></span>
    </div>
</section>
