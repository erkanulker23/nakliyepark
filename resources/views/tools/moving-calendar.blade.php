@extends('layouts.app')

@section('title', $metaTitle ?? 'Taşınma Takvimi - NakliyePark')
@section('meta_description', $metaDescription ?? 'Taşınma tarihinize göre planlayıcı. Hangi işlemler ne zaman yapılmalı?')

@section('content')
<section class="bg-emerald-600 text-white overflow-hidden">
    <div class="np-wide pt-6 pb-14 sm:pb-20">
        <div class="np-onblue">@include('tools.partials.nav')</div>
        <div class="mt-10 grid lg:grid-cols-[minmax(0,1fr)_auto] gap-10 items-end">
            <div>
                <h1 class="np-display np-rise">Hangi gün ne yapmalı?</h1>
                <p class="mt-4 text-lg text-emerald-100 np-rise" style="--n:1">Taşınma gününüzü seçin, dört haftalık planınız hazırlansın.</p>
                <div class="mt-8 max-w-md rounded-3xl bg-white text-zinc-900 p-3 np-rise" style="--n:2">
                    <label for="move-date" class="block px-3 pt-1 text-sm text-zinc-600">Taşınma günü</label>
                    <input type="date" id="move-date" class="w-full min-h-[52px] px-3 bg-transparent text-xl font-semibold rounded-2xl focus:outline-none focus:bg-emerald-50 [color-scheme:light]">
                </div>
            </div>
            <div class="np-count" id="geri-sayim" aria-live="polite"><b id="gun-sayi">28</b><span id="gun-yazi">günlük plan</span></div>
        </div>
    </div>
</section>
<div class="np-wide py-14 sm:py-20" id="takvim">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-10">
        <h2 class="np-h2" id="takvim-baslik">Taşınmaya kadar yapılacaklar</h2>
        <button type="button" id="ics" class="btn-primary min-h-[52px] px-6 text-base" hidden>Telefonumun takvimine ekle</button>
    </div>
    <ol class="np-tl">
        @foreach($phases as $phase => $tasks)
            <li data-offset="{{ $phaseOffsets[$phase] ?? 0 }}" data-phase="{{ $phase }}">
                <div class="np-tl__date" aria-hidden="true"><small data-ay></small><b data-gun>{{ $loop->iteration }}</b><small data-hafta></small></div>
                <div class="np-tl__card">
                    <h3 class="text-2xl font-semibold tracking-[-0.025em]">{{ $phase }}</h3>
                    <p class="text-zinc-600 dark:text-zinc-400 min-h-6" data-tarih></p>
                    <ul class="mt-4 grid sm:grid-cols-2 gap-2.5">
                        @foreach($tasks as $task)<li><label class="np-check"><input type="checkbox" data-is="{{ $loop->parent->index }}-{{ $loop->index }}"><i aria-hidden="true"></i><span>{{ $task }}</span></label></li>@endforeach
                    </ul>
                </div>
            </li>
        @endforeach
    </ol>
    <div class="mt-14 rounded-[2rem] bg-kraft-100 dark:bg-zinc-900 p-7 sm:p-10 flex flex-wrap items-center justify-between gap-6">
        <div><h2 class="np-h2">İlk iş: firmaları yarıştırın</h2><p class="mt-2 text-lg text-zinc-700 dark:text-zinc-300">Gününüz belliyse ihale açın, teklifler gelsin.</p></div>
        <a href="{{ route('ihale.create') }}" class="btn-primary min-h-[56px] px-8 text-lg">İhale başlat</a>
    </div>
    @if(!empty($toolContent))@include('tools.partials.extras', ['baslik' => 'Taşınma takvimi nasıl kullanılır?', 'varsayilan' => ''])@endif
</div>

@push('scripts')
<script>
(function() {
    const input = document.getElementById('move-date');
    const rows = [...document.querySelectorAll('.np-tl > li')];
    const checks = [...document.querySelectorAll('[data-is]')];
    const KEY = 'np-takvim';
    let saved = {};
    try { saved = JSON.parse(localStorage.getItem(KEY)) || {}; } catch (e) {}
    const keep = () => { try { localStorage.setItem(KEY, JSON.stringify({ gun: input.value, isler: checks.filter((c) => c.checked).map((c) => c.dataset.is) })); } catch (e) {} };
    const tr = (d, o) => d.toLocaleDateString('tr-TR', o);
    const dayOf = (row) => { const d = new Date(input.value + 'T12:00'); d.setDate(d.getDate() + Number(row.dataset.offset)); return d; };
    const stamp = (d) => d.getFullYear() + String(d.getMonth() + 1).padStart(2, '0') + String(d.getDate()).padStart(2, '0');

    function draw() {
        const ok = input.value && !isNaN(new Date(input.value + 'T12:00'));
        document.getElementById('ics').hidden = !ok;
        document.getElementById('takvim').classList.toggle('is-ready', !!ok);
        if (!ok) return;
        const today = new Date(); today.setHours(12, 0, 0, 0);
        const left = Math.round((new Date(input.value + 'T12:00') - today) / 864e5);
        document.getElementById('gun-sayi').textContent = Math.abs(left);
        document.getElementById('gun-yazi').textContent = left > 0 ? 'gün kaldı' : left === 0 ? 'Bugün taşınıyorsunuz' : 'gün önce taşındınız';
        let now = null;
        rows.forEach((row, i) => {
            const d = dayOf(row);
            row.querySelector('[data-ay]').textContent = tr(d, { month: 'short' });
            row.querySelector('[data-gun]').textContent = d.getDate();
            row.querySelector('[data-hafta]').textContent = tr(d, { weekday: 'short' });
            row.querySelector('[data-tarih]').textContent = tr(d, { day: 'numeric', month: 'long', weekday: 'long' });
            row.classList.remove('is-now', 'is-flip'); void row.offsetWidth; row.style.setProperty('--n', i); row.classList.add('is-flip');
            row.classList.toggle('is-past', d < today);
            if (!now && d >= today) now = row;
        });
        if (now) now.classList.add('is-now');
    }
    input.addEventListener('change', () => { draw(); keep(); });
    checks.forEach((c) => c.addEventListener('change', keep));
    document.getElementById('ics').addEventListener('click', () => {
        const now = new Date().toISOString().replace(/[-:]/g, '').slice(0, 15) + 'Z';
        const events = rows.map((row, i) => { const d = dayOf(row); const e = new Date(d); e.setDate(e.getDate() + 1); return ['BEGIN:VEVENT', 'UID:np-' + stamp(d) + '-' + i + '@nakliyepark.com', 'DTSTAMP:' + now, 'DTSTART;VALUE=DATE:' + stamp(d), 'DTEND;VALUE=DATE:' + stamp(e), 'SUMMARY:Taşınma: ' + row.dataset.phase, 'DESCRIPTION:' + [...row.querySelectorAll('.np-check span')].map((s) => '- ' + s.textContent.replace(/([,;\\])/g, '\\$1')).join('\\n'), 'END:VEVENT'].join('\r\n'); });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//NakliyePark//TR', ...events, 'END:VCALENDAR'].join('\r\n')], { type: 'text/calendar;charset=utf-8' }));
        a.download = 'tasinma-takvimi.ics';
        a.click();
        URL.revokeObjectURL(a.href);
    });
    if (saved.gun) input.value = saved.gun;
    (saved.isler || []).forEach((id) => { const c = checks.find((x) => x.dataset.is === id); if (c) c.checked = true; });
    draw();
})();
</script>
@endpush
@endsection
