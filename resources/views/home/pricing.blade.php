@if(count($paketler) > 0)
<section class="bg-emerald-950 text-white overflow-hidden" id="nakliyeci-paketleri">
    <div class="np-wide np-section">
        <div class="grid lg:grid-cols-[minmax(0,1fr)_auto] gap-8 items-end">
            <div>
                <h2 class="np-display !text-[2.25rem] sm:!text-[3.5rem]">Nakliyeciyseniz boş dönmeyin</h2>
                <p class="mt-5 max-w-xl text-lg text-emerald-100">Açık ihalelere teklif verin, işi siz seçin. Paketinizi alın, bugün başlayın.</p>
            </div>
            @include('partials.art', ['name' => 'kamyon', 'class' => 'hidden lg:block w-[26rem] -mb-6'])
        </div>
        <div class="mt-12 grid md:grid-cols-3 gap-5" data-stagger>
            @foreach($paketler as $paket)
                @php $one = ! empty($paket['popular']); @endphp
                <div class="np-lift rounded-3xl p-7 sm:p-8 flex flex-col {{ $one ? 'bg-white text-zinc-900' : 'bg-emerald-900 text-white' }}">
                    <div class="flex items-center justify-between gap-3 min-h-8">
                        <h3 class="text-xl font-semibold">{{ $paket['name'] }}</h3>
                        @if($one)<span class="rounded-full bg-kraft-200 text-kraft-900 px-3 py-1 text-sm font-medium">En çok seçilen</span>@endif
                    </div>
                    <p class="mt-5 text-5xl font-semibold tracking-[-0.03em] tabular-nums">{{ number_format($paket['price'], 0, ',', '.') }} ₺</p>
                    <p class="{{ $one ? 'text-zinc-500' : 'text-emerald-200' }}">aylık</p>
                    <ul class="mt-7 space-y-3 flex-1">
                        @foreach(array_slice($paket['features'] ?? [], 0, 4) as $feature)
                            <li class="flex gap-3"><svg class="w-5 h-5 mt-0.5 shrink-0 {{ $one ? 'text-emerald-600' : 'text-kraft-400' }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ auth()->user()?->isNakliyeci() ? route('nakliyeci.paketler.index') : route('register') }}" class="btn-touch mt-9 w-full min-h-[52px] text-base {{ $one ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-white/10 text-white hover:bg-white/20' }}">{{ auth()->user()?->isNakliyeci() ? 'Paketi incele' : 'Firma olarak kaydol' }}</a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
