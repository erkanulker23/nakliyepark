<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Firmaların yüklediği logoların çoğunda geniş boş kenarlar var; logo küçücük görünüyor.
 * Boş kenarı kesip ayrı bir kopya saklar, özgün dosyaya dokunmaz.
 */
class LogoKirpici
{
    private const KLASOR = 'logo-kirpik';

    /** @return array{url:string, oran:float, zemin:string} oran: genişlik / yükseklik */
    public static function bilgi(string $yol): array
    {
        $anahtar = 'logo-kirpik:v2:'.md5($yol);
        $b = Cache::remember($anahtar, now()->addDays(30), fn () => self::hazirla($yol));
        if ($b[0] !== $yol && ! Storage::disk('public')->exists($b[0])) {
            Cache::forget($anahtar); // Kırpılmış kopya silinmiş: özgün logoyu göster, sonraki açılışta yeniden üret
            $b = [$yol, 1.0, '#ffffff'];
        }

        return ['url' => asset('storage/'.$b[0]), 'oran' => $b[1], 'zemin' => $b[2]];
    }

    /** @return array{0:string,1:float,2:string} */
    private static function hazirla(string $yol): array
    {
        $ozgun = [$yol, 1.0, '#ffffff'];
        try {
            $disk = Storage::disk('public');
            $tam = $disk->path($yol);
            $bilgi = is_file($tam) ? @getimagesize($tam) : false;
            if (! $bilgi || ! extension_loaded('gd') || $bilgi[0] * $bilgi[1] > 16_000_000) {
                return $ozgun;
            }
            $ozgun[1] = $bilgi[0] / max(1, $bilgi[1]);
            $ham = @imagecreatefromstring((string) file_get_contents($tam));
            if (! $ham) {
                return $ozgun;
            }

            // Saydam alanlar beyaz sayılır; büyük dosya 800 piksele iner
            $k = min(1, 800 / max($bilgi[0], $bilgi[1]));
            [$w, $h] = [max(1, (int) round($bilgi[0] * $k)), max(1, (int) round($bilgi[1] * $k))];
            $im = imagecreatetruecolor($w, $h);
            imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
            imagecopyresampled($im, $ham, 0, 0, 0, 0, $w, $h, $bilgi[0], $bilgi[1]);

            $zemin = imagecolorat($im, 0, 0);
            $uzak = fn (int $c): bool => max(abs(($c >> 16 & 255) - ($zemin >> 16 & 255)), abs(($c >> 8 & 255) - ($zemin >> 8 & 255)), abs(($c & 255) - ($zemin & 255))) > 26;
            foreach ([[$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]] as [$x, $y]) {
                if ($uzak(imagecolorat($im, $x, $y))) {
                    return $ozgun; // Kenarı tek renk değil: fotoğraf gibi, olduğu gibi kalsın
                }
            }

            [$sol, $ust, $sag, $alt] = [$w, $h, -1, -1];
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    if ($uzak(imagecolorat($im, $x, $y))) {
                        $sol = min($sol, $x);
                        $sag = max($sag, $x);
                        $ust = min($ust, $y);
                        $alt = max($alt, $y);
                    }
                }
            }
            $renk = sprintf('#%06x', $zemin & 0xFFFFFF);
            if ($sag - $sol < 12 || $alt - $ust < 12) {
                return $ozgun;
            }
            [$kw, $kh] = [$sag - $sol + 1, $alt - $ust + 1];
            if ($kw > $w * 0.94 && $kh > $h * 0.94) {
                return [$yol, $w / $h, $renk];
            }
            $kirpik = imagecrop($im, ['x' => $sol, 'y' => $ust, 'width' => $kw, 'height' => $kh]);
            ob_start();
            imagepng($kirpik, null, 7);
            $hedef = self::KLASOR.'/'.md5($yol).'.png';
            $disk->put($hedef, (string) ob_get_clean());

            return [$hedef, $kw / $kh, $renk];
        } catch (\Throwable $e) {
            report($e);

            return $ozgun;
        }
    }
}
