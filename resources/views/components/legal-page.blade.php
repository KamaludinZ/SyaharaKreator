@props(['title', 'description' => null])
<x-layouts.public :title="$title" :description="$description">
    <article class="mx-auto max-w-3xl px-4 py-12">
        <h1 class="text-3xl font-extrabold text-navy">{{ $title }}</h1>
        <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: {{ \Illuminate\Support\Carbon::parse('2026-12-10')->translatedFormat('j F Y') }}</p>
        <div class="mt-8 space-y-4 leading-relaxed text-slate-700 [&_h2]:mt-8 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-navy [&_ul]:list-disc [&_ul]:pl-6">
            {{ $slot }}
        </div>
    </article>
</x-layouts.public>
