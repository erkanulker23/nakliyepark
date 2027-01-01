<?php

namespace App\Support;

/** Blog yazısını sayfaya hazırlar: başlıklara bağlantı adı verir, içindekiler listesini çıkarır. */
class YaziDuzeni
{
    /** @return array{html:string, basliklar:array<int, array{id:string, ad:string}>} */
    public static function hazirla(string $html): array
    {
        $basliklar = [];
        // Sayfanın tek h1'i yazının başlığıdır; içerikteki h1'ler h2 olur
        $html = preg_replace('#<(/?)h1(\b[^>]*)>#i', '<$1h2$2>', $html) ?? $html;
        $html = preg_replace_callback('#<h2(\b[^>]*)>(.*?)</h2>#is', function ($m) use (&$basliklar) {
            $ad = trim(html_entity_decode(strip_tags($m[2])));
            if ($ad === '') {
                return '';
            }
            $id = preg_match('#\bid="([^"]+)"#', $m[1], $v) ? $v[1] : 'bolum-'.(count($basliklar) + 1);
            $basliklar[] = ['id' => $id, 'ad' => $ad];

            return '<h2 id="'.e($id).'"'.preg_replace('#\s*id="[^"]*"#', '', $m[1]).'>'.$m[2].'</h2>';
        }, $html) ?? $html;
        $html = preg_replace('#<img (?![^>]*\bloading=)#i', '<img loading="lazy" decoding="async" ', $html) ?? $html;

        return ['html' => $html, 'basliklar' => $basliklar];
    }

    /** Parçayı ortadaki bir başlığın önüne, başlık yoksa ortadaki paragrafın arkasına koyar. */
    public static function ortayaEkle(string $html, string $parca): string
    {
        $h2 = preg_match_all('#<h2\b#i', $html, $m, PREG_OFFSET_CAPTURE);
        if ($h2 >= 3) {
            $yer = $m[0][intdiv($h2, 2)][1];
        } else {
            $p = preg_match_all('#</p>#i', $html, $m, PREG_OFFSET_CAPTURE);
            if ($p < 4) {
                return $html;
            }
            $yer = $m[0][intdiv($p, 2) - 1][1] + 4;
        }

        return substr($html, 0, $yer).$parca.substr($html, $yer);
    }
}
