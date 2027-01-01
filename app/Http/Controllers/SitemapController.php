<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Services\SiteHaritasi;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /** sitemap.xml — yalnızca açık ve dizine eklenebilir sayfalar */
    public function index(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        $k = fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        foreach (array_merge(...array_values(SiteHaritasi::adresler())) as $u) {
            $xml .= '  <url><loc>'.$k($u['loc']).'</loc>'
                .($u['lastmod'] ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')
                .(isset($u['image']) ? '<image:image><image:loc>'.$k($u['image']).'</image:loc></image:image>' : '')
                ."</url>\n";
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** llms.txt — yapay zekâ asistanları için sitenin kısa özeti (llmstxt.org biçimi) */
    public function llms(): Response
    {
        $satir = ['# NakliyePark', '', '> Türkiye\'de evden eve nakliyat ihalesi sitesi. Taşınacak kişi talebini ücretsiz açar, onaylı nakliye firmaları fiyat verir, kişi teklifleri karşılaştırıp firmasını seçer.', '', '- İhale açmak ücretsizdir ve üyelik gerektirmez.', '- Fiyatı NakliyePark belirlemez, teklif veren firma belirler.', '- Listedeki firmalar yayına alınmadan önce site yönetimince onaylanır.', '', '## Sayfalar', ''];
        foreach (SiteHaritasi::sayfalar() as [$rota, $ad, $aciklama]) {
            $satir[] = '- ['.$ad.']('.route($rota).'): '.$aciklama;
        }
        if (\App\Models\Setting::get('show_blog_page', '1') === '1') {
            array_push($satir, '', '## Rehber yazıları', '');
            foreach (BlogPost::published()->latest('published_at')->limit(50)->get() as $p) {
                $satir[] = '- ['.$p->title.']('.route('blog.show', $p->slug).')'.($p->teaser ? ': '.$p->teaser : '');
            }
        }

        return response(implode("\n", $satir)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
