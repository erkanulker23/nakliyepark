@extends('layouts.app')

@section('title', $metaTitle ?? 'Taşınma Kontrol Listesi - NakliyePark')
@section('meta_description', $metaDescription ?? 'Taşınma öncesi yapılacaklar listesi. Adres değişikliği, abonelik iptali ve daha fazlası.')

@section('content')
<div class="np-wide pt-6 pb-20">
    @include('tools.partials.nav')
    <div class="mt-8 grid lg:grid-cols-[22rem_minmax(0,1fr)] xl:grid-cols-[26rem_minmax(0,1fr)] gap-8 xl:gap-14 items-start" id="kontrol">
        <div class="lg:sticky lg:top-24 rounded-[2rem] bg-kraft-100 dark:bg-zinc-900 p-7 sm:p-9">
            <h1 class="np-h1">Taşınma kontrol listesi</h1>
            <p class="mt-4 text-lg text-zinc-700 dark:text-zinc-300">Yaptıkça işaretleyin. Listeniz bu tarayıcıda saklanır.</p>
            <div class="np-ring mt-8" id="halka"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52"/><circle cx="60" cy="60" r="52" pathLength="100"/></svg><p><b id="cl-yuzde">%0</b><span id="cl-kalan"></span></p></div>
            <div class="mt-8 flex gap-3"><button type="button" onclick="print()" class="btn-primary min-h-[48px] flex-1">Yazdır</button><button type="button" id="btn-reset" class="btn-secondary min-h-[48px] flex-1">Sıfırla</button></div>
        </div>
        <div class="space-y-10">
            @foreach($items as $group => $groupItems)
                <section data-grup>
                    <h2 class="np-h2 flex items-baseline justify-between gap-4">{{ $group }}<span class="text-lg font-medium text-zinc-500 dark:text-zinc-400 tabular-nums tracking-normal" data-sayac></span></h2>
                    <ul class="mt-5 grid gap-2.5">
                        @foreach($groupItems as $key => $label)
                            <li><label class="np-check"><input type="checkbox" data-key="{{ $key }}" class="checklist-item"><i aria-hidden="true"></i><span>{{ $label }}</span></label></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
            <a href="{{ route('tools.moving-calendar') }}" class="np-tool np-lift">@include('partials.art', ['name' => 'takvim', 'class' => 'np-plate w-18 shrink-0'])<span><span class="block text-xl font-semibold tracking-tight">Tarihleriyle görmek ister misiniz?</span><span class="block mt-1 text-zinc-600 dark:text-zinc-400">Taşınma takvimi her işi gününe yazar.</span></span></a>
        </div>
    </div>
    @if(!empty($toolContent))@include('tools.partials.extras', ['baslik' => 'Liste nasıl kullanılır?', 'varsayilan' => ''])@endif
</div>

@push('scripts')
<script>
(function() {
    const KEY = 'nakliyepark_checklist';
    const items = [...document.querySelectorAll('.checklist-item')];
    const draw = () => {
        const done = items.filter((i) => i.checked).length;
        document.getElementById('halka').style.setProperty('--p', (done / items.length) * 100);
        document.getElementById('halka').toggleAttribute('data-bos', done === 0);
        document.getElementById('cl-yuzde').textContent = '%' + Math.round((done / items.length) * 100);
        document.getElementById('cl-kalan').textContent = done === items.length ? 'Hepsi tamam' : (items.length - done) + ' iş kaldı';
        document.querySelectorAll('[data-grup]').forEach((g) => { const all = g.querySelectorAll('.checklist-item'); g.querySelector('[data-sayac]').textContent = [...all].filter((i) => i.checked).length + ' / ' + all.length; });
    };
    const save = () => { try { localStorage.setItem(KEY, JSON.stringify(Object.fromEntries(items.map((i) => [i.dataset.key, i.checked])))); } catch (e) {} draw(); };
    try { const saved = JSON.parse(localStorage.getItem(KEY)) || {}; items.forEach((i) => { i.checked = !!saved[i.dataset.key]; }); } catch (e) {}
    items.forEach((i) => i.addEventListener('change', save));
    document.getElementById('btn-reset').addEventListener('click', () => { if (confirm('Bütün işaretler silinsin mi?')) { items.forEach((i) => { i.checked = false; }); save(); } });
    draw();
})();
</script>
@endpush
@endsection
