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
}
