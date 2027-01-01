{{-- Deftere yaz kutusu. Herkese görünür; gönderme hakkı hesaba göre değişir. --}}
@php
    $u = auth()->user();
    $yonetici = $u?->isAdmin();
    $firma = $u?->isNakliyeci() ? $u->company : null;
    $yazabilir = $yonetici || $firma?->isApproved();
    $iller = array_keys(config('turkey_city_coordinates', []));
@endphp
<section class="np-yaz" id="yaz" aria-labelledby="yaz-baslik">
    <div class="np-yaz__bas">
        @if($firma)@include('firmalar.partials.logo', ['firma' => $firma, 'boy' => 'w-12 h-12 text-lg', 'enfazla' => 1.5])@else @include('partials.mark', ['class' => 'w-12 h-12'])@endif
        <div><h2 id="yaz-baslik">Deftere yaz</h2><p>Yükünüzü ya da boş dönüşünüzü yazın, öbür firmalar görsün.</p></div>
    </div>
    @if($yazabilir)
        <form method="POST" action="{{ $yonetici ? route('admin.yuk-ilanlari.store') : route('nakliyeci.ledger.store') }}">
            @csrf
            <input type="hidden" name="redirect_to" value="defter">
            @if($yonetici)
                <input type="hidden" name="status" value="active">
                <label class="np-yaz__alan"><span>Hangi firma adına</span><select name="company_id" required><option value="">Firma seçin</option>@foreach(\App\Models\Company::approved()->orderBy('name')->get(['id', 'name']) as $c)<option value="{{ $c->id }}" @selected((int) old('company_id') === $c->id)>{{ $c->name }}</option>@endforeach</select></label>
            @endif
            <div class="np-yaz__sira">
                @foreach(['from_city' => 'Nereden', 'to_city' => 'Nereye'] as $ad => $etiket)
                    <label class="np-yaz__alan"><span>{{ $etiket }}</span><select name="{{ $ad }}" required><option value="">İl seçin</option>@foreach($iller as $il)<option value="{{ $il }}" @selected(old($ad) === $il)>{{ $il }}</option>@endforeach</select></label>
                @endforeach
                <label class="np-yaz__alan"><span>Tarih (isteğe bağlı)</span><input type="date" name="load_date" value="{{ old('load_date') }}" min="{{ now()->toDateString() }}"></label>
            </div>
            <label class="np-yaz__alan"><span>Ne yazmak istersiniz?</span><textarea name="description" rows="3" maxlength="2000" required placeholder="Örneğin: 10 teker boş dönüyor, 40 m³ yer var.">{{ old('description') }}</textarea></label>
            @if($errors->any())<p class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $errors->first() }}</p>@endif
            <button type="submit" class="np-yaz__gonder">Deftere yaz</button>
        </form>
    @elseif($u?->isNakliyeci())
        <div class="np-yaz__not"><p>{{ $firma ? 'Firmanız onaylanınca buradan yazabilirsiniz.' : 'Yazmak için önce firma bilgilerinizi ekleyin.' }}</p><a href="{{ $firma ? route('nakliyeci.company.edit') : route('nakliyeci.company.create') }}" class="np-yaz__gonder">{{ $firma ? 'Firma bilgilerim' : 'Firmamı ekle' }}</a></div>
    @elseif($u)
        <div class="np-yaz__not"><p>Deftere nakliye firmaları yazar. Siz taşınacaksanız ihale başlatın, firmalar size fiyat versin.</p><a href="{{ route('ihale.create') }}" class="np-yaz__gonder">İhale başlat</a></div>
    @else
        <div class="np-yaz__not"><p>Yazmak için nakliyeci hesabınızla giriş yapın. Hesabınız yoksa ücretsiz açın.</p><span><a href="{{ route('defter.index', ['yaz' => 1]) }}" rel="nofollow" class="np-yaz__gonder">Giriş yap ve yaz</a><a href="{{ route('register', ['role' => 'nakliyeci']) }}" class="np-link">Firma kaydı aç</a></span></div>
    @endif
</section>
