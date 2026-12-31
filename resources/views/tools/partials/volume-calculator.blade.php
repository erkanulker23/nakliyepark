@php
    $volumeRooms = $volumeRooms ?? config('volume_calculator.rooms');
@endphp
<div class="np-calc" id="volume-calculator">
    <div class="np-calc__form !gap-6">
        <div class="flex gap-2 overflow-x-auto scrollbar-hide py-1" role="tablist" aria-label="Odalar">
            @foreach($volumeRooms as $roomKey => $room)
                <button type="button" class="vol-tab np-pick is-big" data-room="{{ $roomKey }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="panel-{{ $roomKey }}" id="tab-{{ $roomKey }}"><span>{{ $room['label'] }}<b class="vol-roomcount" hidden></b></span></button>
            @endforeach
        </div>
        @foreach($volumeRooms as $roomKey => $room)
            <div class="vol-panel grid grid-cols-2 sm:grid-cols-3 2xl:grid-cols-4 gap-3 {{ $loop->first ? '' : 'hidden' }}" id="panel-{{ $roomKey }}" role="tabpanel" aria-labelledby="tab-{{ $roomKey }}">
                @foreach($room['items'] as $item)
                    <div class="vol-item-card np-volitem" data-id="{{ $roomKey }}__{{ $item['id'] }}">
                        <button type="button" class="vol-btn-plus np-volitem__add">@include('partials.art', ['name' => $item['icon'], 'class' => 'w-11'])<span class="font-medium leading-snug">{{ $item['name'] }}</span><span class="sr-only">ekle</span></button>
                        <div class="np-volitem__n"><button type="button" class="vol-btn-minus" aria-label="{{ $item['name'] }} azalt">−</button><span class="vol-item-count tabular-nums" aria-live="polite">0</span></div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
    <aside class="np-calc__out">
        <p class="text-emerald-200">Toplam hacim</p>
        <p class="np-price"><span id="vol-total">0</span> m³</p>
        <p class="mt-1 text-emerald-200"><span id="vol-total-count">0</span> eşya, <span id="vol-range">0 – 0</span> m³ arası</p>
        <div class="np-load" id="vol-load" aria-hidden="true"><i></i>@include('partials.art', ['name' => 'kamyon-bos', 'class' => 'w-full'])</div>
        <p class="text-2xl font-semibold tracking-tight" id="vol-vehicle" aria-live="polite">Eşya ekleyin, kasa dolsun</p>
        <p class="mt-1 text-emerald-200 min-h-6" id="vol-fill"></p>
        <a href="{{ route('ihale.create') }}" class="btn-touch mt-6 w-full bg-white text-zinc-900 hover:bg-emerald-50 min-h-[56px] text-base">Bu eşyalar için teklif al</a>
        <button type="button" id="vol-reset" class="mt-2 w-full min-h-[48px] text-emerald-200 hover:text-white cursor-pointer">Baştan başla</button>
    </aside>
</div>

@push('scripts')
<script>
(function() {
    const rooms = @json($volumeRooms);
    const widget = document.getElementById('volume-calculator');
    const $ = (id) => document.getElementById(id);
    // En küçükten büyüğe; en az birine sığmıyorsa birden çok tır önerilir
    const vehicles = [['Panelvan', 12], ['Kamyonet', 18], ['Kamyon', 50], ['Tır', 90]];
    const KEY = 'np-hacim';
    let state = {};
    try { state = JSON.parse(localStorage.getItem(KEY)) || {}; } catch (e) {}
    const nf = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 1 });

    function render() {
        let count = 0, min = 0, max = 0;
        const perRoom = {};
        widget.querySelectorAll('.vol-item-card').forEach((card) => {
            const n = state[card.dataset.id] || 0;
            const cut = card.dataset.id.indexOf('__');
            const room = card.dataset.id.slice(0, cut);
            const item = rooms[room].items.find((i) => i.id === card.dataset.id.slice(cut + 2));
            count += n; min += n * item.min_m3; max += n * item.max_m3;
            perRoom[room] = (perRoom[room] || 0) + n;
            card.classList.toggle('is-on', n > 0);
            card.querySelector('.vol-item-count').textContent = n;
        });
        widget.querySelectorAll('.vol-tab').forEach((t) => { const b = t.querySelector('.vol-roomcount'); b.textContent = perRoom[t.dataset.room] || ''; b.hidden = !perRoom[t.dataset.room]; });
        const total = (min + max) / 2;
        $('vol-total').textContent = nf(total);
        $('vol-total-count').textContent = count;
        $('vol-range').textContent = nf(min) + ' – ' + nf(max);
        const fit = vehicles.find((v) => total <= v[1]);
        const trucks = fit ? 1 : Math.ceil(total / 90);
        const [name, size] = fit || vehicles[3];
        const fill = Math.min(100, Math.round((total / (size * trucks)) * 100));
        $('vol-load').style.setProperty('--oran', fill / 100);
        $('vol-vehicle').textContent = count ? (trucks > 1 ? trucks + ' tır gerekir' : name + ' yeter') : 'Eşya ekleyin, kasa dolsun';
        $('vol-fill').textContent = count ? 'Kasa yaklaşık %' + fill + ' dolu (' + size + ' m³)' : '';
        try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {}
    }
    widget.addEventListener('click', (e) => {
        const tab = e.target.closest('.vol-tab');
        if (tab) {
            widget.querySelectorAll('.vol-tab').forEach((t) => t.setAttribute('aria-selected', t === tab));
            widget.querySelectorAll('.vol-panel').forEach((p) => p.classList.toggle('hidden', p.id !== 'panel-' + tab.dataset.room));
            return;
        }
        const card = e.target.closest('.vol-item-card');
        if (!card) return;
        const id = card.dataset.id;
        if (e.target.closest('.vol-btn-plus')) state[id] = Math.min(99, (state[id] || 0) + 1);
        else if (e.target.closest('.vol-btn-minus')) state[id] = Math.max(0, (state[id] || 0) - 1);
        else return;
        render();
    });
    $('vol-reset').addEventListener('click', () => { state = {}; render(); });
    render();
})();
</script>
@endpush
