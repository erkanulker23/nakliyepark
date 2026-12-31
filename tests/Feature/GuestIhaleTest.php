<?php

namespace Tests\Feature;

use App\Models\Ihale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestIhaleTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $extra = []): array
    {
        return $extra + [
            'service_type' => 'evden_eve_nakliyat', 'room_type' => '3+1',
            'from_city' => 'İstanbul', 'from_district' => 'Kadıköy', 'from_floor' => '2', 'from_elevator' => 'var',
            'to_city' => 'Ankara', 'to_district' => 'Çankaya', 'to_floor' => '1', 'to_elevator' => 'yok',
            'date_preference' => 'fiyat_bakiyorum',
            'guest_contact_name' => 'Deneme Kişi', 'guest_contact_email' => 'deneme@example.com', 'guest_contact_phone' => '+90 532 111 22 33',
            'kvkk_consent' => '1',
        ];
    }

    public function test_uyesiz_ihale_kaydedilir(): void
    {
        $this->post(route('ihale.store'), $this->form())->assertRedirect(route('home'))->assertSessionHas('success');
        $this->assertDatabaseHas('ihaleler', ['from_city' => 'İstanbul', 'to_city' => 'Ankara', 'user_id' => null]);
        $this->assertNotSame('published', Ihale::first()->status);
    }

    public function test_hatali_gonderimde_cevaplar_kaybolmaz(): void
    {
        $this->post(route('ihale.store'), $this->form(['guest_contact_phone' => '123']))->assertRedirect(route('ihale.create'));
        $this->get(route('ihale.create'))->assertOk()->assertSee('u00c7ankaya', false)->assertSee('+90 555 555 55 55 formatında');
    }
}
