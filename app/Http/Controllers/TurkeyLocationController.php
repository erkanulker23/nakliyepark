<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * İl, ilçe ve mahalle listeleri. Veri sitenin içindedir (resources/data/turkiye), dış servise bağlı değildir.
 * Kaynak: turkey-neighbourhoods (MIT). Güncellemek için dosyaları yenilemek yeterlidir.
 */
class TurkeyLocationController extends Controller
{
    public function provinces(): JsonResponse
    {
        $konum = config('turkey_city_coordinates', []);
        $iller = json_decode(file_get_contents(resource_path('data/turkiye/iller.json')), true);

        return $this->yanit(array_map(fn ($il) => [
            'id' => $il[0],
            'name' => $il[1],
            'latitude' => $konum[$il[1]][0] ?? null,
            'longitude' => $konum[$il[1]][1] ?? null,
        ], $iller));
    }

    public function districts(Request $request): JsonResponse
    {
        $il = $request->integer('province_id');
        if ($il < 1 || $il > 81) {
            return response()->json(['data' => [], 'error' => 'Geçerli il seçin.']);
        }
        $ilceler = json_decode(file_get_contents(resource_path("data/turkiye/{$il}.json")), true);

        return $this->yanit(array_map(fn ($ilce) => [
            'id' => $ilce['id'],
            'name' => $ilce['ad'],
            'neighborhoods' => array_map(fn ($ad, $i) => ['id' => $ilce['id'] * 1000 + $i, 'name' => $ad], $ilce['m'], array_keys($ilce['m'])),
        ], $ilceler));
    }

    private function yanit(array $data): JsonResponse
    {
        return response()->json(['data' => $data])->header('Cache-Control', 'public, max-age=86400');
    }
}
