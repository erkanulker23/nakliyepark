@extends('layouts.app')

@section('title', $metaTitle ?? 'Taşınma Takvimi - NakliyePark')
@section('meta_description', $metaDescription ?? 'Taşınma tarihinize göre planlayıcı. Hangi işlemler ne zaman yapılmalı?')

@section('content')
<div class="np-wide pt-6 pb-20">
    @include('tools.partials.nav')
    <h1 class="np-h1 mt-8">Taşınma takviminiz</h1>
    <p class="np-lead mt-3 max-w-2xl">Taşınma gününüzü seçin. Hangi işi hangi gün yapacağınızı takvimde görün, bitirdikçe işaretleyin.</p>

    <div class="np-tk mt-8" id="takvim">
        <section class="np-tk__sol" aria-label="Takvim">
            <div class="np-tk__tarih">
                <label for="move-date">Taşınma günü</label>
                <input type="date" id="move-date">
                <p id="kalan" aria-live="polite"></p>
            </div>
            <div class="np-tk__aylar" id="aylar"></div>
            <p class="np-tk__acik"><span><i class="is-is"></i>Yapılacak iş var</span><span><i class="is-gun"></i>Taşınma günü</span></p>
            <button type="button" id="ics" class="np-tk__indir">Telefonumun takvimine ekle</button>
        </section>
        <section class="np-tk__sag" aria-labelledby="isler-baslik">
            <div class="np-tk__ilerleme">
                <h2 id="isler-baslik">Yapılacaklar</h2><p><b id="biten" class="tabular-nums">0</b> / {{ collect($phases)->flatten()->count() }} bitti</p>
                <div role="presentation"><i id="cubuk"></i></div>
            </div>
            @foreach($phases as $phase => $tasks)
                <details class="np-tk__adim" name="takvim" data-offset="{{ $phaseOffsets[$phase] ?? 0 }}" data-phase="{{ $phase }}" @if($loop->first) open @endif>
                    <summary><span class="np-tk__gun"><b data-gun>{{ $loop->iteration }}</b><small data-ay></small></span><span class="min-w-0 flex-1"><strong>{{ $phase }}</strong><small data-tarih></small></span><span class="np-tk__sayi" data-sayi>0/{{ count($tasks) }}</span></summary>
                    <ul>@foreach($tasks as $task)<li><label class="np-check"><input type="checkbox" data-is="{{ $loop->parent->index }}-{{ $loop->index }}"><i aria-hidden="true"></i><span>{{ $task }}</span></label></li>@endforeach</ul>
                </details>
            @endforeach
            <div class="np-tk__cagri"><p><b>İlk iş firmayı bulmak.</b> İhale açın, teklifler gelsin.</p><a href="{{ route('ihale.create') }}" class="btn-primary min-h-[48px] px-6">İhale başlat</a></div>
        </section>
    </div>
    @if(!empty($toolContent))@include('tools.partials.extras', ['baslik' => 'Taşınma takvimi nasıl kullanılır?', 'varsayilan' => ''])@endif
</div>

@push('scripts')
<script>
(function() {
    const $ = (id) => document.getElementById(id);
    const input = $('move-date');
    const adimlar = [...document.querySelectorAll('.np-tk__adim')];
    const isler = [...document.querySelectorAll('[data-is]')];
    const KEY = 'np-takvim';
    let kayit = {};
    try { kayit = JSON.parse(localStorage.getItem(KEY)) || {}; } catch (e) {}
    let secildi = !!kayit.gun;
    const sakla = () => { try { localStorage.setItem(KEY, JSON.stringify({ gun: secildi ? input.value : '', isler: isler.filter((c) => c.checked).map((c) => c.dataset.is) })); } catch (e) {} };
    const tr = (d, o) => d.toLocaleDateString('tr-TR', o);
    const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const gunu = (n) => { const d = new Date(input.value + 'T12:00'); d.setDate(d.getDate() + n); return d; };
    const bugun = new Date(); bugun.setHours(12, 0, 0, 0);

    function ayCiz(yil, ay, isaret) {
        const kutu = document.createElement('div');
        kutu.className = 'np-tk__ay';
        const ad = document.createElement('h3');
        ad.textContent = tr(new Date(yil, ay, 1), { month: 'long', year: 'numeric' });
        const izgara = document.createElement('div');
        izgara.className = 'np-tk__izgara';
        ['Pt', 'Sa', 'Ça', 'Pe', 'Cu', 'Ct', 'Pz'].forEach((g) => { const s = document.createElement('span'); s.textContent = g; s.className = 'is-baslik'; izgara.append(s); });
        const bos = (new Date(yil, ay, 1).getDay() + 6) % 7;
        for (let i = 0; i < bos; i++) izgara.append(document.createElement('span'));
        const son = new Date(yil, ay + 1, 0).getDate();
        for (let g = 1; g <= son; g++) {
            const d = new Date(yil, ay, g, 12);
            const adim = isaret.get(iso(d));
            const h = document.createElement(adim ? 'button' : 'span');
            h.textContent = g;
            if (iso(d) === iso(bugun)) h.classList.add('is-bugun');
            if (d < bugun && !adim) h.classList.add('is-gecti');
            if (adim) {
                h.type = 'button';
                h.classList.add(adim.dataset.offset === '0' ? 'is-gun' : 'is-is');
                h.setAttribute('aria-label', tr(d, { day: 'numeric', month: 'long' }) + ': ' + adim.dataset.phase);
                h.addEventListener('click', () => { adim.open = true; adim.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); });
                adim._hucre = h;
            }
            izgara.append(h);
        }
        kutu.append(ad, izgara);
        return kutu;
    }
    function say() {
        let n = 0;
        adimlar.forEach((a) => {
            const c = [...a.querySelectorAll('[data-is]')];
            const b = c.filter((x) => x.checked).length;
            n += b;
            a.querySelector('[data-sayi]').textContent = b === c.length ? 'Bitti' : b + '/' + c.length;
            a.classList.toggle('is-bitti', b === c.length);
            a._hucre?.classList.toggle('is-bitti', b === c.length);
        });
        $('biten').textContent = n;
        $('cubuk').style.width = (100 * n / isler.length) + '%';
    }
    function ciz(acilis) {
        if (!input.value || isNaN(new Date(input.value + 'T12:00'))) return;
        const isaret = new Map();
        adimlar.forEach((a) => {
            const d = gunu(+a.dataset.offset);
            isaret.set(iso(d), a);
            a.querySelector('[data-gun]').textContent = d.getDate();
            a.querySelector('[data-ay]').textContent = tr(d, { month: 'short' });
            a.querySelector('[data-tarih]').textContent = tr(d, { day: 'numeric', month: 'long', weekday: 'long' });
        });
        const ilk = gunu(-28), son = gunu(0);
        const aylar = [];
        for (let y = ilk.getFullYear(), m = ilk.getMonth(); y < son.getFullYear() || (y === son.getFullYear() && m <= son.getMonth()); m === 11 ? (m = 0, y++) : m++) aylar.push(ayCiz(y, m, isaret));
        $('aylar').replaceChildren(...aylar);
        const kalan = Math.round((son - bugun) / 864e5);
        $('kalan').textContent = !secildi ? 'Örnek tarih. Kendi gününüzü seçin.' : kalan > 0 ? kalan + ' gün kaldı' : kalan === 0 ? 'Bugün taşınıyorsunuz' : 'Bu tarih geçti';
        if (acilis) (adimlar.find((a) => gunu(+a.dataset.offset) >= bugun && [...a.querySelectorAll('[data-is]')].some((c) => !c.checked)) || adimlar[0]).open = true;
        say();
    }
    input.addEventListener('change', () => { secildi = true; ciz(true); sakla(); });
    isler.forEach((c) => c.addEventListener('change', () => { say(); sakla(); }));
    $('ics').addEventListener('click', () => {
        const damga = (d) => iso(d).replaceAll('-', '');
        const simdi = new Date().toISOString().replace(/[-:]/g, '').slice(0, 15) + 'Z';
        const olay = adimlar.map((a, i) => { const d = gunu(+a.dataset.offset); const e = gunu(+a.dataset.offset + 1); return ['BEGIN:VEVENT', 'UID:np-' + damga(d) + '-' + i + '@nakliyepark.com', 'DTSTAMP:' + simdi, 'DTSTART;VALUE=DATE:' + damga(d), 'DTEND;VALUE=DATE:' + damga(e), 'SUMMARY:Taşınma: ' + a.dataset.phase, 'DESCRIPTION:' + [...a.querySelectorAll('.np-check span')].map((s) => '- ' + s.textContent.replace(/([,;\\])/g, '\\$1')).join('\\n'), 'END:VEVENT'].join('\r\n'); });
        const l = document.createElement('a');
        l.href = URL.createObjectURL(new Blob([['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//NakliyePark//TR', ...olay, 'END:VCALENDAR'].join('\r\n')], { type: 'text/calendar;charset=utf-8' }));
        l.download = 'tasinma-takvimi.ics';
        l.click();
        URL.revokeObjectURL(l.href);
    });
    const ornek = new Date(bugun); ornek.setDate(ornek.getDate() + 30);
    input.value = kayit.gun || iso(ornek);
    (kayit.isler || []).forEach((id) => { const c = isler.find((x) => x.dataset.is === id); if (c) c.checked = true; });
    ciz(true);
})();
</script>
@endpush
@endsection
