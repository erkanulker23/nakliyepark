<section class="relative bg-emerald-600 text-white overflow-hidden">
    <div class="np-wide relative z-10 py-16 sm:py-28">
        <h2 class="np-display max-w-4xl">Ne kadar tutacağını firmalardan öğrenin</h2>
        <div class="mt-9 flex flex-wrap gap-3">
            <a href="{{ route('ihale.create') }}" class="btn-touch bg-white text-zinc-900 hover:bg-emerald-50 min-h-[56px] px-8 text-lg w-full sm:w-auto">İhale başlat, ücretsiz</a>
            <a href="{{ route('tools.price-estimator') }}" class="btn-touch bg-emerald-700 text-white hover:bg-emerald-800 min-h-[56px] px-8 text-lg w-full sm:w-auto">Tahmini fiyat hesapla</a>
        </div>
    </div>
    @include('partials.imza', ['class' => 'np-imza--sag'])
</section>
