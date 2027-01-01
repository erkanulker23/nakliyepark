@php
    $tiles = [
        ['evden_eve_nakliyat', 'Evden eve nakliyat', 'Eviniz komple taşınsın. Paketleme, montaj ve sigortayı tekliflerde karşılaştırın.', 'imza', 'np-tile--big'],
        ['sehirlerarasi_nakliyat', 'Şehirler arası', 'Uzun yol taşımaları, 81 il.', 'truck', 'np-tile--wide ton-mavi'],
        ['parca_esya_tasimaciligi', 'Parça eşya', 'Bir koltuk ya da birkaç koli.', 'sofa', 'ton-turuncu'],
        ['ofis_tasima', 'Ofis taşıma', 'İşiniz aksamadan.', 'office', 'ton-mor'],
        ['esya_depolama', 'Eşya depolama', 'Kısa veya uzun süreli.', 'storage', 'ton-yesil'],
        ['uluslararasi_nakliyat', 'Uluslararası', 'Yurt dışına ve yurt dışından.', 'globe', 'ton-mavi'],
    ];
@endphp
<section class="np-wide np-section">
    <h2 class="np-h1 max-w-3xl">Ne taşınacaksa ona uygun firmalar yarışır</h2>
    <div class="np-tiles mt-10 sm:mt-14" data-stagger>
        @foreach($tiles as [$key, $title, $text, $art, $size])
            <a href="{{ route('ihale.create', ['hizmet' => $key]) }}" class="np-tile {{ $size }}">
                <span class="np-tile__text"><span class="np-tile__title">{{ $title }}</span><span class="np-tile__desc">{{ $text }}</span></span>
                @if($art === 'imza')@include('partials.imza', ['class' => 'np-imza--kutu'])@else @include('partials.art', ['name' => $art, 'class' => 'np-tile__art'])@endif
            </a>
        @endforeach
    </div>
</section>
