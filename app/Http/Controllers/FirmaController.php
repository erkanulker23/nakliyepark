<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Support\Facades\Cookie;

class FirmaController extends Controller
{
    public function index()
    {
        // Onaylı ve engelli olmayan tüm firmalar; paketli olanlar önce sıralanır
        $baseQuery = Company::whereNotNull('approved_at')->whereNull('blocked_at');

        $query = (clone $baseQuery)->with('user')->withCount('reviews')->withAvg('reviews', 'rating');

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

        // Paketli firmalar hep üstte. Kendi içlerindeki sıra her gün değişir ama gün içinde sabittir;
        // böylece sayfalar arasında aynı firma iki kez çıkmaz, hiçbiri de atlanmaz.
        $gun = now()->dayOfYear * 37 + 11;
        $firmalar = $query
            ->orderByRaw("CASE WHEN package IS NOT NULL AND package != '' THEN 0 ELSE 1 END")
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
                $company->increment('view_count');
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

    /** Haritadaki nakliyeciler: sadece map_visible=true; canlı konum 2 saatten eskiyse il merkezi kullanılır */
    public function map()
    {
        $cityCoords = config('turkey_city_coordinates', []);
        $baseQuery = Company::whereNotNull('approved_at')->whereNull('blocked_at')->where('map_visible', true);

        $cityFilter = request('city', '');
        if ($cityFilter !== '') {
            $baseQuery->where('city', 'like', '%' . $cityFilter . '%');
        }

        $all = $baseQuery->orderBy('name')
            ->get(['id', 'slug', 'name', 'logo', 'logo_approved_at', 'city', 'district', 'live_latitude', 'live_longitude', 'live_location_updated_at']);

        $twoHoursAgo = now()->subHours(2);
        $withCoords = [];
        foreach ($all as $c) {
            $lat = null;
            $lng = null;
            $liveRecent = $c->live_location_updated_at && $c->live_location_updated_at >= $twoHoursAgo;
            if ($liveRecent && $c->live_latitude !== null && $c->live_longitude !== null) {
                $lat = (float) $c->live_latitude;
                $lng = (float) $c->live_longitude;
            } elseif (! empty(trim((string) $c->city))) {
                $cityKey = trim($c->city);
                if (isset($cityCoords[$cityKey])) {
                    [$baseLat, $baseLng] = $cityCoords[$cityKey];
                    $lat = $baseLat + (mt_rand(-200, 200) / 10000.0);
                    $lng = $baseLng + (mt_rand(-200, 200) / 10000.0);
                }
            }
            if ($lat !== null && $lng !== null) {
                $withCoords[] = (object) [
                    'model' => $c,
                    'lat' => $lat,
                    'lng' => $lng,
                ];
            }
        }

        $firmalar = collect($withCoords)->map(fn ($e) => $e->model)->values();
        $cities = $all->pluck('city')->filter()->unique()->sort()->values();

        $companiesJson = collect($withCoords)->map(fn ($e) => [
            'id' => $e->model->id,
            'name' => $e->model->name,
            'city' => $e->model->city,
            'district' => $e->model->district,
            'lat' => $e->lat,
            'lng' => $e->lng,
            'url' => route('firmalar.show', $e->model),
        ])->values();

        return view('firmalar.map', [
            'firmalar' => $firmalar,
            'cities' => $cities,
            'companiesJson' => $companiesJson,
            'filters' => ['city' => $cityFilter],
        ]);
    }
}
