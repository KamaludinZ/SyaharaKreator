<x-legal-page title="Kontak" description="Hubungi tim SYAHARA KREATOR.">
    <p>Punya pertanyaan, koreksi informasi produk, atau tawaran kerja sama? Silakan hubungi kami.</p>
    @php($email = \App\Models\SiteSetting::get('contact_email', config('syahara.contact_email')))
    @if ($email)
        <p>Email: <a class="text-navy underline" href="mailto:{{ $email }}">{{ $email }}</a></p>
    @else
        <p class="text-slate-500">Alamat email kontak akan segera tersedia.</p>
    @endif
    <p>Jika Anda menemukan informasi yang keliru atau tautan yang tidak berfungsi, mohon sertakan alamat halaman yang dimaksud agar kami dapat memperbaikinya.</p>
</x-legal-page>
