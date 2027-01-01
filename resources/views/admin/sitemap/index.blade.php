@extends('layouts.admin')

@section('title', 'Arama motorları')
@section('page_heading', 'Arama motorları')
@section('page_subtitle', "Google'a bildirilen sayfalar")

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    @foreach(['Toplam adres' => $toplam] + $sayilar as $ad => $sayi)
        <div class="admin-card p-5"><span class="block text-3xl font-semibold tabular-nums tracking-tight">{{ number_format($sayi, 0, ',', '.') }}</span><span class="block mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $ad }}</span></div>
    @endforeach
</div>
<section class="admin-card p-5 sm:p-6">
    <h2 class="text-lg font-semibold">Dosyalar</h2>
    <p class="mt-1 text-slate-600 dark:text-slate-400">Yeni ihale, firma ve yazılar bu dosyalara kendiliğinden eklenir.</p>
    <div class="mt-3 np-rows">
        @foreach([['sitemap.xml', $sitemapUrl, 'Google, Yandex ve Bing için sayfa listesi'], ['robots.txt', url('/robots.txt'), 'Arama motorlarının girmeyeceği bölümler'], ['llms.txt', route('llms'), 'Yapay zekâ asistanları için site özeti']] as [$ad, $url, $not])
            <div class="np-row flex flex-wrap items-center gap-3 py-3"><span class="flex-1 min-w-[14rem]"><b class="font-semibold">{{ $ad }}</b><span class="block text-sm text-slate-500 dark:text-slate-400">{{ $not }}</span></span><button type="button" class="admin-btn-secondary" onclick="navigator.clipboard.writeText('{{ $url }}');this.textContent='Kopyalandı'">Adresi kopyala</button><a href="{{ $url }}" target="_blank" rel="noopener" class="admin-btn-secondary">Aç</a></div>
        @endforeach
    </div>
</section>
<section class="admin-card p-5 sm:p-6 mt-6">
    <h2 class="text-lg font-semibold">Google'a bildirmek için</h2>
    <ol class="mt-2 list-decimal pl-5 space-y-1 text-slate-600 dark:text-slate-400"><li><a class="font-medium text-emerald-700 dark:text-emerald-300 hover:underline" href="https://search.google.com/search-console" target="_blank" rel="noopener">Search Console</a> sayfasını açın, nakliyepark.com'u seçin.</li><li>Soldan "Site haritaları" bölümüne girin.</li><li>Kutuya sitemap.xml yazıp gönderin.</li></ol>
</section>
@endsection
