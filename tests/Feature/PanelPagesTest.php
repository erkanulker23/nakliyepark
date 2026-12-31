<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Paneldeki her sayfa hatasız açılmalı. Yeni sayfa eklenince kendiliğinden kapsama girer. */
class PanelPagesTest extends TestCase
{
    use RefreshDatabase;

    private function visit(User $user, string $prefix): array
    {
        $this->actingAs($user);
        $bad = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || ! str_starts_with($route->uri(), $prefix)) {
                continue;
            }
            $uri = '/'.$route->uri();
            if (str_contains($uri, '{')) {
                $models = [
                    'user' => \App\Models\User::class, 'company' => \App\Models\Company::class, 'ihale' => \App\Models\Ihale::class, 'teklif' => \App\Models\Teklif::class,
                    'review' => \App\Models\Review::class, 'dispute' => \App\Models\Dispute::class, 'blog' => \App\Models\BlogPost::class, 'blog_category' => \App\Models\BlogCategory::class,
                    'faq' => \App\Models\Faq::class, 'sponsor' => \App\Models\Sponsor::class, 'yuk_ilanlari' => \App\Models\YukIlani::class, 'reklam_alanlari' => \App\Models\AdZone::class,
                    'siteContactMessage' => \App\Models\SiteContactMessage::class, 'pazaryeri' => \App\Models\PazaryeriListing::class,
                ];
                $uri = preg_replace_callback('/\{(\w+)\??\}/', function ($m) use ($models, $user) {
                    $q = isset($models[$m[1]]) ? $models[$m[1]]::query() : null;
                    if ($q && $user->isNakliyeci() && $m[1] === 'pazaryeri') {
                        $q->where('company_id', $user->company?->id);
                    }
                    if ($q && $user->isMusteri() && $m[1] === 'ihale') {
                        $q->where('user_id', $user->id);
                    }

                    return ($x = $q?->first()) ? $x->getRouteKey() : '{yok}';
                }, $uri);
                if (str_contains($uri, '{yok}')) {
                    continue;
                }
            }
            $t = microtime(true);
            $r = $this->get($uri);
            if (microtime(true) - $t > 3) {
                $bad[] = 'YAVAŞ '.$uri;
            }
            if ($r->status() >= 400) {
                $bad[] = $r->status().' '.$uri.' '.\Illuminate\Support\Str::limit((string) $r->exception?->getMessage(), 160);
            }
        }

        return $bad;
    }

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        foreach (['RoomTemplateSeeder', 'DemoSeeder', 'BlogPostSeeder', 'FaqSeeder', 'PazaryeriSeeder', 'DefterReklamiSeeder', 'SponsorSeeder'] as $s) {
            $this->seed('Database\\Seeders\\'.$s);
        }
        $ihale = \App\Models\Ihale::whereNotNull('user_id')->first();
        $firma = \App\Models\Company::first();
        \App\Models\Review::create(['user_id' => $ihale->user_id, 'company_id' => $firma->id, 'ihale_id' => $ihale->id, 'rating' => 5, 'comment' => 'İyi']);
        \App\Models\Dispute::create(['ihale_id' => $ihale->id, 'company_id' => $firma->id, 'opened_by_user_id' => $ihale->user_id, 'opened_by_type' => 'musteri', 'reason' => 'diger', 'status' => 'open']);
    }

    public function test_admin_pages(): void
    {
        $this->assertSame([], $this->visit(User::factory()->create(['role' => 'admin']), 'admin'));
    }

    public function test_nakliyeci_pages(): void
    {
        $this->assertSame([], $this->visit(User::whereHas('company', fn ($q) => $q->whereNotNull('approved_at'))->first(), 'nakliyeci'));
    }

    public function test_musteri_pages(): void
    {
        $user = User::whereHas('ihaleler')->where('role', 'musteri')->first();
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->assertSame([], $this->visit($user, 'musteri'));
    }

    public function test_panels_open_with_empty_data(): void
    {
        foreach (['reviews', 'teklifler', 'ihaleler', 'blog_posts', 'yuk_ilanlari', 'pazaryeri_listings', 'sponsors', 'faqs', 'ad_zones'] as $t) {
            \Illuminate\Support\Facades\DB::table($t)->delete();
        }
        $this->assertSame([], $this->visit(User::factory()->create(['role' => 'admin']), 'admin'));
    }
}
