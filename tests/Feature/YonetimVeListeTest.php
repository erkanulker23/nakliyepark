<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Ihale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YonetimVeListeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    }

    private function firma(array $ek = []): Company
    {
        $u = User::factory()->create(['role' => 'nakliyeci', 'email_verified_at' => now()]);

        return Company::create($ek + ['user_id' => $u->id, 'name' => 'Firma '.$u->id, 'city' => 'İstanbul', 'district' => 'Tuzla', 'approved_at' => now()->subYear()]);
    }

    public function test_firma_kaydi_giris_epostasini_ve_onay_tarihini_bozmaz(): void
    {
        $f = $this->firma();
        $giris = $f->user->email;
        $onay = $f->approved_at->toDateTimeString();
        $veri = ['name' => $f->name, 'email' => 'baska@firma.test', 'approved' => 1, 'city' => 'İstanbul'];
        $this->actingAs($this->admin())->put(route('admin.companies.update', $f), $veri)->assertSessionHasNoErrors();
        $this->assertSame($giris, $f->user->fresh()->email);
        $this->assertSame($onay, $f->fresh()->approved_at->toDateTimeString());
        $this->actingAs($this->admin())->put(route('admin.companies.update', $f->fresh()), $veri + ['sync_login_email' => 1]);
        $this->assertSame('baska@firma.test', $f->user->fresh()->email);
    }

    public function test_yonetim_listeleri_eski_kayitlari_gizlemez(): void
    {
        $i = Ihale::create(['from_city' => 'Kars', 'to_city' => 'Muğla', 'status' => 'published', 'volume_m3' => 10]);
        Ihale::where('id', $i->id)->update(['created_at' => now()->subMonths(5)]);
        $this->actingAs($this->admin())->get(route('admin.ihaleler.index'))->assertOk()->assertSee('Kars');
        foreach (['dashboard', 'users.index', 'companies.index', 'teklifler.index', 'sitemap.index'] as $r) {
            $this->get(route('admin.'.$r))->assertOk();
        }
    }

    public function test_haritada_adresi_o_bolgede_olan_firmalar_gorunur(): void
    {
        $this->firma(['name' => 'Tuzla Nakliyat']);
        $this->firma(['name' => 'Kadıköy Nakliyat', 'city' => 'istanbul', 'district' => 'Kadıköy']);
        $this->firma(['name' => 'Ankara Nakliyat', 'city' => 'Ankara', 'district' => 'Çankaya']);
        $this->firma(['name' => 'Onaysız Nakliyat', 'approved_at' => null]);
        $this->get(route('firmalar.map'))->assertOk()->assertSee('Tuzla Nakliyat')->assertSee('Ankara Nakliyat')->assertDontSee('Onaysız');
        $this->get(route('firmalar.map', ['city' => 'İstanbul']))->assertSee('Kadıköy Nakliyat')->assertDontSee('Ankara Nakliyat');
        $this->get(route('firmalar.map', ['city' => 'İstanbul', 'district' => 'Tuzla']))->assertSee('Tuzla Nakliyat')->assertDontSee('Kadıköy Nakliyat');
        $this->get(route('firmalar.map', ['city' => 'İstanbul', 'district' => 'Şile']))->assertSee('kayıtlı firma yok')->assertSee('Tuzla Nakliyat');
    }

    public function test_paketler_ayri_gorunur_ve_sirali_gelir(): void
    {
        $this->firma(['name' => 'Bas Firma', 'package' => 'baslangic']);
        $this->firma(['name' => 'Kur Firma', 'package' => 'kurumsal']);
        $this->firma(['name' => 'Pro Firma', 'package' => 'profesyonel']);
        $this->get(route('firmalar.index'))->assertOk()
            ->assertSeeInOrder(['np-golds--kurumsal', 'Kur Firma', 'np-golds--profesyonel', 'Pro Firma', 'np-golds--baslangic', 'Bas Firma'], false);
    }

    public function test_il_ilce_mahalle_site_icinden_gelir(): void
    {
        $this->assertCount(81, $this->getJson('/api/turkey/provinces')->assertOk()->json('data'));
        $ilceler = collect($this->getJson('/api/turkey/districts?province_id=34')->assertOk()->json('data'));
        $this->assertCount(39, $ilceler);
        $this->assertNotEmpty($ilceler->firstWhere('name', 'Tuzla')['neighborhoods']);
    }

    public function test_arama_motoru_dosyalari(): void
    {
        $f = $this->firma();
        $engelli = $this->firma(['blocked_at' => now()]);
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('firmalar.show', $f))->assertDontSee(route('firmalar.show', $engelli));
        $this->get('/llms.txt')->assertOk()->assertSee('# NakliyePark', false);
        $this->assertStringContainsString('Sitemap: https://nakliyepark.com/sitemap.xml', file_get_contents(public_path('robots.txt')));
        $this->get('/login')->assertSee('noindex', false);
    }
}
