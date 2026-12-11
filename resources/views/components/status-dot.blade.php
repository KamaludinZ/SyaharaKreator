@props(['status'])
@php
    [$cls, $label] = match ($status) {
        'ok' => ['bg-brand-green', 'Normal'],
        'warn' => ['bg-sun', 'Perhatian'],
        'fail' => ['bg-red-600', 'Bermasalah'],
        default => ['bg-slate-300', 'Info'],
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-xs font-bold']) }}>
    <span class="h-2.5 w-2.5 rounded-full border border-ink/30 {{ $cls }}" aria-hidden="true"></span>{{ $label }}
</span>
