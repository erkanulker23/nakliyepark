<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_halka_acik_sayfalar_bos_veritabaniyla_da_acilir(): void
    {
        foreach (['/', '/ihaleler', '/ihale/olustur', '/nakliye-firmalari', '/defter', '/pazaryeri', '/blog', '/iletisim', '/sss', '/register', '/login', '/firma-sorgula', '/firma-sorgula?phone=05321112233', '/araclar/tahmini-fiyat', '/araclar/tahmini-fiyat/embed', '/araclar/hacim', '/araclar/mesafe', '/araclar/tasinma-takvimi', '/araclar/tasinma-kontrol-listesi'] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
    }

    public function test_nakliyeci_sifre_tekrari_olmadan_kaydolur(): void
    {
        $this->post(route('register'), ['name' => 'Ali Veli', 'email' => 'ali@example.com', 'password' => 'Sifre1234', 'role' => 'nakliyeci', 'company_name' => 'Ali Nakliyat'])->assertRedirect();
        $this->assertSame('nakliyeci', User::where('email', 'ali@example.com')->value('role'));
        $this->post('/logout');
        $this->post(route('register'), ['name' => 'Ayşe', 'email' => 'ayse@example.com', 'password' => 'Sifre1234', 'password_confirmation' => 'baska', 'role' => 'musteri'])->assertSessionHasErrors('password');
    }

    public function test_fiyat_gecmisine_html_yazilamaz(): void
    {
        $veri = ['km' => 100, 'price' => 1000, 'service_type' => 'evden_eve_nakliyat'];
        $this->postJson(route('api.tools.price-history.store'), $veri + ['room' => '<img src=x onerror=alert(1)>'])->assertStatus(422);
        $this->postJson(route('api.tools.price-history.store'), $veri + ['room' => '3+1'])->assertOk();
    }

    public function test_son_hesaplamalarda_yarim_ve_tekrar_kayit_gorunmez(): void
    {
        foreach ([['Dazkırı', 'Hamamözü'], ['Dazkırı', 'Hamamözü'], ['İlçe seçin', 'Yükleniyor...'], ['Konya', 'Bursa']] as [$a, $b]) {
            \App\Models\PriceEstimatorCalculation::create(['from_label' => $a, 'to_label' => $b, 'km' => 10, 'price' => 100, 'room_label' => '1+1']);
            \App\Models\DistanceCalculation::create(['from_label' => $a, 'to_label' => $b, 'km' => 10]);
        }
        $this->assertCount(2, \App\Models\PriceEstimatorCalculation::lastTen());
        $this->assertCount(2, \App\Models\DistanceCalculation::lastTen());
        $this->get('/araclar/tahmini-fiyat')->assertOk()->assertDontSee('Yükleniyor... →', false);
    }

    public function test_iletisim_whatsapp_ulke_koduyla_acilir(): void
    {
        view()->share('contact_whatsapp', '0532 111 22 33');
        $this->get('/iletisim')->assertOk()->assertSee('https://wa.me/905321112233', false);
    }
}
