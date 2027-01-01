@extends('layouts.embed')
@section('title', 'Tahmini fiyat')

@section('content')
<div class="max-w-6xl mx-auto">
    @include('tools.partials.price-estimator-widget', ['config' => $config, 'showEmbedLink' => true, 'priceHistoryLast10' => $priceHistoryLast10 ?? collect()])
</div>
@endsection
