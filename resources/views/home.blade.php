@extends('layouts.app')

@section('title', 'NakliyePark - Evden Eve Nakliyat İhalesi, Ücretsiz Teklif Al')
@section('meta_description', 'Taşınma ihalenizi üye olmadan ücretsiz başlatın, onaylı nakliye firmalarından fiyat teklifi alın, karşılaştırıp seçin. Evden eve, şehirler arası ve ofis taşıma.')

@section('content')
@include('home.hero')
@include('home.services')
@include('home.ads', ['konum' => 'ust'])
@foreach($homeSectionOrder as $sectionKey)
    @if(($homeSections[$sectionKey] ?? false) && isset($sectionViewMap[$sectionKey]))
        @includeIf('home.'.$sectionViewMap[$sectionKey])
    @endif
@endforeach
@include('home.ads', ['konum' => 'alt'])
@include('home.tools')
@include('home.faq')
@include('home.cta')
@endsection
