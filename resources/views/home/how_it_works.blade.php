<section class="bg-emerald-50 dark:bg-zinc-900/60">
    <div class="np-wide np-section">
        <h2 class="np-h1">Üç adımda taşınma</h2>
        <ol class="np-steps mt-12 grid lg:grid-cols-3 gap-6 lg:gap-8">
            <li class="np-step">
                <div class="np-step__scene"><div class="np-mini">
                    @foreach([['Kadıköy, İstanbul', false], ['Çankaya, Ankara', true]] as [$yer, $son])<p class="np-mini__stop {{ $son ? 'is-end' : '' }}">{{ $yer }}</p>@endforeach
                    <p class="np-mini__row"><span>2+1 ev</span><span>14 Mart</span></p>
                </div></div>
                <h3><span>1</span> İhale başlatın</h3>
                <p>Adres, tarih ve eşya bilgisini girin. Üye olmanız gerekmez.</p>
            </li>
            <li class="np-step">
                <div class="np-step__scene"><div class="np-mini">
                    @foreach([['A firması', '41.000 ₺'], ['B firması', '37.500 ₺'], ['C firması', '34.000 ₺']] as $i => [$f, $t])<p class="np-mini__bid" style="--n:{{ $i }}"><span>{{ $f }}</span><b>{{ $t }}</b></p>@endforeach
                </div></div>
                <h3><span>2</span> Teklifleri alın</h3>
                <p>İhaleniz onaylanınca nakliye firmaları fiyat verir. Teklif tutarlarını yalnızca siz görürsünüz.</p>
            </li>
            <li class="np-step">
                <div class="np-step__scene">@include('partials.art', ['name' => 'shield', 'class' => 'w-28'])</div>
                <h3><span>3</span> Firmanızı seçin</h3>
                <p>Teklifi kabul edin. Açık adresiniz ve telefonunuz yalnızca seçtiğiniz firmaya açılır.</p>
            </li>
        </ol>
        <p class="mt-6 text-sm text-zinc-500 dark:text-zinc-400">Görsellerdeki firma ve fiyatlar örnektir.</p>
    </div>
</section>
