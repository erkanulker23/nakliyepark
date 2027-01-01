<?php

namespace App\Services;

/** İl ve ilçe adından yaklaşık konum bulur. Veri site içinde durur, dışarıya istek atılmaz. */
class TurkiyeKonum
{
    /** @var array<string, array{0:int, 1:string}>|null sade ad => [plaka, il adı] */
    private static ?array $iller = null;

    /** @var array<int, array<string, array{0:float, 1:float}>> */
    private static array $ilceler = [];

    public static function sade(?string $s): string
    {
        $s = str_replace(['İ', 'I'], ['i', 'ı'], trim((string) $s));
        $s = strtr(mb_strtolower($s), ['ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u']);

        return preg_replace('/[^a-z0-9]/', '', $s) ?? '';
    }

    /** "istanbul", "İSTANBUL " gibi yazımları tek ada çevirir; il değilse null. */
    public static function ilAdi(?string $metin): ?string
    {
        return self::iller()[self::sade($metin)][1] ?? null;
    }

    /** @return array{0:float, 1:float}|null ilçe bilinmiyorsa il merkezi */
    public static function koordinat(?string $il, ?string $ilce = null): ?array
    {
        $kayit = self::iller()[self::sade($il)] ?? null;
        if (! $kayit) {
            return null;
        }
        [$plaka, $ad] = $kayit;
        if (trim((string) $ilce) !== '') {
            if (! isset(self::$ilceler[$plaka])) {
                $k = self::oku('ilce-koordinat.json');
                self::$ilceler[$plaka] = [];
                foreach (self::oku($plaka.'.json') as $d) {
                    if (isset($k[$d['id']])) {
                        self::$ilceler[$plaka][self::sade($d['ad'])] = $k[$d['id']];
                    }
                }
            }
            if ($v = self::$ilceler[$plaka][self::sade($ilce)] ?? null) {
                return $v;
            }
        }

        return config('turkey_city_coordinates')[$ad] ?? null;
    }

    private static function iller(): array
    {
        return self::$iller ??= collect(self::oku('iller.json'))->mapWithKeys(fn ($i) => [self::sade($i[1]) => [(int) $i[0], $i[1]]])->all();
    }

    private static function oku(string $dosya): array
    {
        return json_decode((string) @file_get_contents(resource_path('data/turkiye/'.$dosya)), true) ?: [];
    }
}
