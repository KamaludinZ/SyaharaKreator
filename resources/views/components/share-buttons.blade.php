@props(['url', 'title', 'heading' => 'Bagikan'])
@php
    // Tautan dengan penanda UTM agar terlihat di Google Analytics dari mana pembaca datang.
    $u = fn (string $source) => $url.(str_contains($url, '?') ? '&' : '?').'utm_source='.$source.'&utm_medium=social&utm_campaign=bagikan';
    $networks = [
        ['WhatsApp', 'https://wa.me/?text='.rawurlencode($title."\n".$u('whatsapp')), 'bg-[#25D366] text-ink'],
        ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($u('facebook')), 'bg-[#1877F2] text-white'],
        ['X', 'https://x.com/intent/post?text='.rawurlencode($title).'&url='.rawurlencode($u('x')), 'bg-ink text-white'],
        ['Telegram', 'https://t.me/share/url?url='.rawurlencode($u('telegram')).'&text='.rawurlencode($title), 'bg-[#229ED9] text-white'],
    ];
@endphp
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}
    x-data="{ copied: false, canShare: typeof navigator !== 'undefined' && !! navigator.share }">
    <span class="mr-1 text-sm font-bold text-ink">{{ $heading }}:</span>
    <button type="button" x-show="canShare" x-cloak
        @click="navigator.share({ title: @js($title), url: @js($u('native')) }).catch(() => {})"
        class="rounded-full border-2 border-ink bg-sun px-3 py-1 text-xs font-bold text-ink shadow-[2px_2px_0_var(--color-ink)] hover:-translate-y-px">
        Bagikan…
    </button>
    @foreach ($networks as [$name, $href, $cls])
        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer nofollow"
            class="rounded-full border-2 border-ink px-3 py-1 text-xs font-bold shadow-[2px_2px_0_var(--color-ink)] transition hover:-translate-y-px {{ $cls }}"
            aria-label="Bagikan ke {{ $name }}">{{ $name }}</a>
    @endforeach
    <button type="button"
        @click="navigator.clipboard.writeText(@js($u('salin'))).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
        class="rounded-full border-2 border-ink bg-white px-3 py-1 text-xs font-bold text-ink shadow-[2px_2px_0_var(--color-ink)] hover:-translate-y-px">
        <span x-show="! copied">Salin tautan</span><span x-show="copied" x-cloak>✓ Tersalin</span>
    </button>
</div>
