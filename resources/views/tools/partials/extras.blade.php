{{-- Açıklama metni (yönetim panelinden) ve isteğe bağlı siteye ekleme kodu --}}
<div class="mt-16 max-w-3xl">
    <h2 class="np-h2">{{ $baslik }}</h2>
    <div class="blog-article-content mt-5">@if(!empty($toolContent)){!! $toolContent !!}@else{!! $varsayilan !!}@endif</div>
    @if(!empty($embedUrl))
        <details class="np-faq mt-8 np-rows !border-b"><summary class="text-lg">Bu aracı kendi sitenize ekleyin</summary>
            <div class="pb-6"><p class="text-zinc-600 dark:text-zinc-400">Aşağıdaki kodu sitenize yapıştırın. Genişlik ve yüksekliği değiştirebilirsiniz.</p>
            <code class="mt-3 block rounded-2xl bg-zinc-900 text-emerald-200 p-4 text-sm break-all">&lt;iframe src="{{ $embedUrl }}" width="100%" height="{{ $embedH ?? 680 }}" frameborder="0" title="{{ $baslik }} - NakliyePark"&gt;&lt;/iframe&gt;</code></div>
        </details>
    @endif
</div>
