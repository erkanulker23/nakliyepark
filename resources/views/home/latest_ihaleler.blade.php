@if($sonIhaleler->isNotEmpty())
<section class="np-wide np-section">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="np-h1">Teklif bekleyen ihaleler</h2>
        <a href="{{ route('ihaleler.index') }}" class="btn-secondary min-h-[48px]">Tüm ihaleler</a>
    </div>
    <div class="mt-10 grid md:grid-cols-2 xl:grid-cols-3 gap-5" data-stagger>
        @foreach($sonIhaleler->take(6) as $ihale)@include('ihaleler.partials.card', ['ihale' => $ihale])@endforeach
    </div>
</section>
@endif
