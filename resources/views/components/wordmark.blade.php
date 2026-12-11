@props(['dark' => false, 'tagline' => 'Panduan belanja yang jujur'])
<span {{ $attributes->merge(['class' => 'flex items-center gap-2.5']) }}>
    <x-logo-mark />
    <span class="leading-none">
        <span @class(['display block text-[18px] uppercase', 'text-white' => $dark, 'text-ink' => ! $dark])>Syahara <span class="text-brand-orange">Kreator</span></span>
        @if ($tagline)
            <span @class(['mt-1 block text-[10px] font-semibold tracking-[0.16em] uppercase', 'text-slate-400' => $dark, 'text-slate-500' => ! $dark])>{{ $tagline }}</span>
        @endif
    </span>
</span>
