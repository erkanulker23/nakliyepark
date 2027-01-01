{{-- İl / ilçe / mahalle seçimi. Tek yerden çalışır: resources/js/yer.js
     @include('partials.yer-alani', ['on' => 'from_', 'il' => $x->from_city, 'ilce' => ..., 'mahalle' => ..., 'seviye' => 3]) --}}
@php
    $on = $on ?? '';
    $seviye = $seviye ?? 3;
    $alanlar = ['il' => [$on.'city', 'İl', $il ?? ''], 'ilce' => [$on.'district', 'İlçe', $ilce ?? ''], 'mahalle' => [$on.'neighborhood', 'Mahalle', $mahalle ?? '']];
    $zorunlu = $zorunlu ?? true;
@endphp
<div data-yer class="{{ $sinif ?? 'grid grid-cols-1 sm:grid-cols-3 gap-4' }}">
    @foreach(array_slice($alanlar, 0, $seviye, true) as $tur => [$ad, $etiket, $deger])
        <div class="admin-form-group">
            <label class="admin-label" for="yer-{{ $ad }}">{{ $tur === 'il' && isset($baslik) ? $baslik : $etiket }}{{ $tur === 'il' && $zorunlu ? ' *' : '' }}</label>
            <select name="{{ $ad }}" id="yer-{{ $ad }}" data-yer-{{ $tur }} data-secili="{{ old($ad, $deger) }}" class="admin-input" @required($tur === 'il' && $zorunlu)>
                <option value="">{{ $tur === 'il' ? 'İl seçin' : ($tur === 'ilce' ? 'Önce il seçin' : 'Önce ilçe seçin') }}</option>
                @if($tur === 'il')
                    @foreach(array_keys(config('turkey_city_coordinates', [])) as $ad81)<option value="{{ $ad81 }}" @selected(old($ad, $deger) === $ad81)>{{ $ad81 }}</option>@endforeach
                @endif
                @if(old($ad, $deger) !== '' && old($ad, $deger) !== null && ($tur !== 'il' || ! array_key_exists(old($ad, $deger), config('turkey_city_coordinates', []))))<option value="{{ old($ad, $deger) }}" selected>{{ old($ad, $deger) }}</option>@endif
            </select>
            @error($ad)<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
        </div>
    @endforeach
</div>
