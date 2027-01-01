<?php

namespace App\Services;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Company;
use App\Models\Ihale;
use App\Models\Setting;

/** Arama motorlarına verilen sayfaların tek listesi. sitemap.xml, llms.txt ve yönetim paneli buradan okur. */
class SiteHaritasi
{
    /** @return array<int, array{0:string, 1:string, 2:string}> [rota, ad, açıklama] — yalnızca açık sayfalar */
    public static function sayfalar(): array
    {
        $acik = fn (string $s): bool => Setting::get("show_{$s}_page", '1') === '1';

        return array_values(array_filter([
            ['home', 'Ana sayfa', 'Taşınma ihalesi başlatma ve sitenin özeti'],
            ['ihale.create', 'İhale başlat', 'Üye olmadan taşınma talebi açma formu'],
            ['ihaleler.index', 'Açık ihaleler', 'Teklif bekleyen taşınma talepleri'],
            $acik('firmalar') ? ['firmalar.index', 'Nakliye firmaları', 'Onaylı firmalar, yorumları ve hizmetleri'] : null,
            $acik('firmalar') ? ['firmalar.map', 'Firma haritası', 'İl ve ilçeye göre nakliye firmaları'] : null,
            $acik('firmalar') ? ['tools.company-lookup', 'Firma sorgulama', 'Telefon veya e-postadan firmanın onaylı olup olmadığı'] : null,
            $acik('defter') ? ['defter.index', 'Nakliyat defteri', 'Firmaların yük ve boş dönüş ilanları'] : null,
            $acik('pazaryeri') ? ['pazaryeri.index', 'Pazaryeri', 'Satılık ve kiralık nakliye araçları'] : null,
            ['tools.price-estimator', 'Tahmini fiyat hesaplama', 'Ev büyüklüğü, mesafe ve kata göre yaklaşık nakliye fiyatı'],
            ['tools.volume', 'Hacim hesaplama', 'Eşyaların toplam metreküpü ve uygun araç'],
            ['tools.distance', 'Mesafe hesaplama', 'İki adres arası karayolu mesafesi ve süresi'],
            ['tools.checklist', 'Taşınma kontrol listesi', 'Taşınmadan önce yapılacaklar'],
            ['tools.moving-calendar', 'Taşınma takvimi', 'Taşınma tarihine göre iş planı'],
            $acik('blog') ? ['blog.index', 'Taşınma rehberi', 'Nakliyat ve taşınma üzerine yazılar'] : null,
            ['faq.index', 'Sık sorulan sorular', 'Taşınanlar ve nakliyeciler için yanıtlar'],
            ['contact.index', 'İletişim', 'NakliyePark iletişim bilgileri'],
            ['kvkk.aydinlatma', 'KVKK aydınlatma metni', 'Kişisel verilerin işlenmesi'],
            ['legal.mesafeli-satis', 'Mesafeli satış sözleşmesi', 'Ücretli üyelik sözleşmesi'],
            ['legal.on-bilgilendirme', 'Ön bilgilendirme formu', 'Satın alma öncesi bilgilendirme'],
            ['legal.iade-kosullari', 'İade ve cayma koşulları', 'Ücretli üyelikte iade'],
        ]));
    }

    /** @return array<string, array<int, array{loc:string, lastmod:?string, image?:string}>> gruplanmış adresler */
    public static function adresler(): array
    {
        $acik = fn (string $s): bool => Setting::get("show_{$s}_page", '1') === '1';
        $g = ['sayfa' => array_map(fn ($s) => ['loc' => route($s[0]), 'lastmod' => null], self::sayfalar()), 'ihale' => [], 'firma' => [], 'blog' => []];

        $g['ihale'] = Ihale::where('status', 'published')->latest('updated_at')->limit(5000)->get(['id', 'slug', 'updated_at'])
            ->map(fn ($i) => ['loc' => route('ihaleler.show', $i), 'lastmod' => $i->updated_at?->toW3cString()])->all();

        if ($acik('firmalar')) {
            $g['firma'] = Company::whereNotNull('approved_at')->whereNull('blocked_at')->whereNotNull('slug')->where('slug', '!=', '')
                ->latest('updated_at')->limit(5000)->get(['id', 'slug', 'updated_at', 'logo', 'logo_approved_at'])
                ->map(fn ($c) => ['loc' => route('firmalar.show', $c), 'lastmod' => $c->updated_at?->toW3cString()] + ($c->logo && $c->logo_approved_at ? ['image' => asset('storage/'.$c->logo)] : []))->all();
        }
        if ($acik('blog')) {
            $kategoriler = BlogCategory::whereHas('posts', fn ($q) => $q->published())->get(['id', 'slug'])
                ->map(fn ($k) => ['loc' => route('blog.index', ['category' => $k->slug]), 'lastmod' => null])->all();
            $g['blog'] = array_merge($kategoriler, BlogPost::published()->latest('published_at')->limit(5000)->get(['slug', 'updated_at', 'image'])
                ->map(fn ($p) => ['loc' => route('blog.show', $p->slug), 'lastmod' => $p->updated_at?->toW3cString()] + ($p->image ? ['image' => str_starts_with($p->image, 'http') ? $p->image : asset('storage/'.$p->image)] : []))->all());
        }

        return $g;
    }
}
