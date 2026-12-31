<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyPageTest extends TestCase
{
    use RefreshDatabase;

    private function firma(array $extra = []): Company
    {
        $user = User::create(['name' => 'Firma Sahibi', 'email' => uniqid().'@example.com', 'password' => 'x', 'role' => 'nakliyeci']);

        return Company::create($extra + ['user_id' => $user->id, 'name' => 'Örnek Nakliyat', 'approved_at' => now()]);
    }

    public function test_bos_ve_dolu_firma_sayfasi_acilir(): void
    {
        $this->get(route('firmalar.show', $this->firma()))->assertOk()->assertDontSee('np-goldbtn', false);
        $gold = $this->firma(['name' => 'Altın Nakliyat', 'package' => 'kurumsal', 'phone' => '05321112233', 'whatsapp' => '5321112233', 'services' => ['ofis_tasima', 'yok'], 'tax_number' => '1234567890', 'google_rating' => 4.6]);
        $this->get(route('firmalar.show', $gold))->assertOk()->assertSee('np-goldbtn', false)->assertSee('for_company='.$gold->id, false)->assertSee('Ofis taşımacılığı');
    }

    public function test_yorum_yazarinin_soyadi_gizlenir(): void
    {
        $firma = $this->firma();
        $musteri = User::create(['name' => 'Ayşe Yılmazer', 'email' => 'a@example.com', 'password' => 'x', 'role' => 'musteri']);
        Review::create(['user_id' => $musteri->id, 'company_id' => $firma->id, 'rating' => 5, 'comment' => 'Çok iyi']);
        $this->get(route('firmalar.show', $firma))->assertOk()->assertSee('Ayşe Y.')->assertDontSee('Yılmazer');
    }

    public function test_onaysiz_firma_gorunmez(): void
    {
        $this->get(route('firmalar.show', $this->firma(['approved_at' => null])))->assertNotFound();
    }
}
