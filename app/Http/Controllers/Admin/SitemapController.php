<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SiteHaritasi;
use Illuminate\View\View;

class SitemapController extends Controller
{
    /** Arama motorlarına giden adreslerin özeti. Sayılar sitemap.xml ile aynı listeden gelir. */
    public function index(): View
    {
        $g = array_map('count', SiteHaritasi::adresler());

        return view('admin.sitemap.index', [
            'sitemapUrl' => route('sitemap'),
            'toplam' => array_sum($g),
            'sayilar' => ['Sabit sayfa' => $g['sayfa'], 'Yayındaki ihale' => $g['ihale'], 'Onaylı firma' => $g['firma'], 'Blog yazısı ve kategori' => $g['blog']],
        ]);
    }
}
