@props(['title', 'description' => null])
<x-layouts.public :title="$title" :description="$description">
    <article class="mx-auto max-w-3xl px-4 py-12">
        <h1 class="display text-4xl leading-[1.05] text-ink md:text-5xl">{{ $title }}</h1>
        <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: {{ \Illuminate\Support\Carbon::parse('2026-12-10')->translatedFormat('j F Y') }}</p>
        <div class="mt-8 space-y-4 leading-relaxed text-slate-700 [&_h2]:mt-8 [&_h2]:text-xl [&_h2]:font-extrabold [&_h2]:text-ink [&_ul]:list-disc [&_ul]:pl-6">
            {{ $slot }}
        </div>
    </article>
</x-layouts.public>
