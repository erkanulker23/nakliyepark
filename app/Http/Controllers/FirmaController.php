<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\TurkiyeKonum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class FirmaController extends Controller
{
    public function index()
    {
        // Onaylı ve engelli olmayan tüm firmalar; paketli olanlar önce sıralanır
        $baseQuery = Company::whereNotNull('approved_at')->whereNull('blocked_at');

        $query = (clone $baseQuery)->with(['user', 'approvedVehicleImages'])->withCount('reviews')->withAvg('reviews', 'rating');

        if ($q = request('q')) {
            $q = trim($q);
            $query->where(function ($qry) use ($q) {
                $qry->where('name', 'like', '%'.$q.'%')
                    ->orWhere('city', 'like', '%'.$q.'%')
                    ->orWhere('district', 'like', '%'.$q.'%')
                    ->orWhere('description', 'like', '%'.$q.'%');
            });
        }

        if (request()->filled('city')) {
            $query->where('city', 'like', '%' . request('city') . '%');
        }

        if (request()->filled('service')) {
            $service = request('service');
            $query->whereJsonContains('services', $service);
        }

        // Üstte Kurumsal, sonra Profesyonel, sonra Başlangıç paketi. Kendi içlerindeki sıra her gün değişir ama gün içinde sabittir;
        // böylece sayfalar arasında aynı firma iki kez çıkmaz, hiçbiri de atlanmaz.
        $gun = now()->dayOfYear * 37 + 11;
        $firmalar = $query
            ->orderByRaw("CASE package WHEN 'kurumsal' THEN 0 WHEN 'profesyonel' THEN 1 WHEN 'baslangic' THEN 2 ELSE CASE WHEN package IS NULL OR package = '' THEN 4 ELSE 3 END END")
            ->orderByRaw('(companies.id * ?) % 997', [$gun])
            ->orderBy('companies.id')
            ->paginate(12)
            ->withQueryString();

        $cities = (clone $baseQuery)->distinct()->pluck('city')->filter()->sort()->values();
        $serviceLabels = Company::serviceLabels();
        $filters = request()->only(['q', 'city', 'service']);

        return view('firmalar.index', compact('firmalar', 'cities', 'serviceLabels', 'filters'));
    }

    public function show(Company $companyForShow)
    {
        $company = $companyForShow;

        // Sadece onaylı ve engelli olmayan firmalar public sayfada görünsün
        if ($company->approved_at === null || $company->blocked_at !== null) {
            abort(404);
        }

        // Görüntülenme: aynı ziyaretçi (tarayıcı) bu firmayı daha önce görmediyse say (cookie ile 1 yıl)
        $cookieName = 'np_fv_' . $company->id;
        if (! request()->cookie($cookieName)) {
            try {
                $company::withoutTimestamps(fn () => $company->increment('view_count'));
            } catch (\Throwable $e) {
                // view_count kolonu eksikse veya DB hatası olursa sayfa yine açılsın
            }
            Cookie::queue($cookieName, '1', 60 * 24 * 365); // 1 yıl
        }

        $company->load('user', 'reviews.user', 'contracts', 'approvedVehicleImages', 'documents');
        $reviews = $company->reviews ?? collect();
        $reviewAvg = round($reviews->avg('rating') ?? 0, 1);
        $reviewCount = $reviews->count();
        $completedJobsCount = $company->teklifler()->where('status', 'accepted')->count();
        $totalTeklifCount = $company->teklifler()->count();
        $acceptanceRate = $totalTeklifCount > 0 ? round(($completedJobsCount / $totalTeklifCount) * 100) : 0;
        return view('firmalar.show', compact('company', 'reviewAvg', 'reviewCount', 'completedJobsCount', 'totalTeklifCount', 'acceptanceRate'));
    }

    /**
     * Haritadaki nakliyeciler: adresi seçilen il/ilçede olan bütün onaylı firmalar.
     * Canlı konum yalnızca firma açtıysa ve son 2 saat içindeyse kullanılır; öbür firmalar ilçe merkezinde gösterilir.
     */
    public function map(Request $request)
    {
        $sade = [TurkiyeKonum::class, 'sade'];
        $il = TurkiyeKonum::ilAdi($request->string('city')->toString());
        $ilce = $il ? trim($request->string('district')->toString()) : '';

        $hepsi = Company::whereNotNull('approved_at')->whereNull('blocked_at')
            ->where(fn ($q) => $q->where(fn ($s) => $s->whereNotNull('city')->where('city', '!=', ''))->orWhere('map_visible', true))
            ->withCount('reviews')->withAvg('reviews', 'rating')->orderBy('name')
            ->get(['id', 'slug', 'name', 'logo', 'logo_approved_at', 'city', 'district', 'package', 'map_visible', 'live_latitude', 'live_longitude', 'live_location_updated_at']);

        $firmalar = $il ? $hepsi->filter(fn ($c) => $sade($c->city) === $sade($il)) : $hepsi;
        $ilceBos = false;
        if ($ilce !== '') {
            $ilcedekiler = $firmalar->filter(fn ($c) => $sade($c->district) === $sade($ilce));
            $ilceBos = $ilcedekiler->isEmpty() && $firmalar->isNotEmpty(); // İlçede yoksa ildeki firmaları göster
            $firmalar = $ilceBos ? $firmalar : $ilcedekiler;
        }

        $sonSinir = now()->subHours(2);
        $firmalar = $firmalar->map(function ($c) use ($sonSinir) {
            $canli = $c->map_visible && $c->live_latitude !== null && $c->live_longitude !== null
                && $c->live_location_updated_at && $c->live_location_updated_at >= $sonSinir;
            $konum = $canli ? [(float) $c->live_latitude, (float) $c->live_longitude] : TurkiyeKonum::koordinat($c->city, $c->district);
            if (! $konum) {
                return null;
            }
            if (! $canli) {
                // Aynı ilçedeki firmalar üst üste binmesin; yer her açılışta aynı kalır
                $aci = deg2rad($c->id * 137.508);
                $uzak = 0.006 + 0.0022 * ($c->id % 7);
                $konum = [$konum[0] + $uzak * sin($aci), $konum[1] + $uzak * 1.3 * cos($aci)];
            }
            $c->setAttribute('harita', ['lat' => round($konum[0], 5), 'lng' => round($konum[1], 5), 'canli' => $canli]);

            return $c;
        })->filter()->sortBy([fn ($a, $b) => Company::packageOrderWeight($b->package) <=> Company::packageOrderWeight($a->package), ['name', 'asc']])->values();

        return view('firmalar.map', [
            'firmalar' => $firmalar,
            'il' => $il,
            'ilce' => $ilce,
            'ilceBos' => $ilceBos,
            'ilSayilari' => $hepsi->map(fn ($c) => TurkiyeKonum::ilAdi($c->city))->filter()->countBy()->sortDesc()->take(10),
            'noktalar' => $firmalar->map(fn ($c) => $c->harita + [
                'name' => $c->name,
                'yer' => implode(', ', array_filter([$c->district, $c->city])),
                'duzey' => $c->paketDuzeyi(),
                'url' => route('firmalar.show', $c),
                'teklif' => route('ihale.create', ['for_company' => $c->id]),
            ]),
        ]);
    }
}
