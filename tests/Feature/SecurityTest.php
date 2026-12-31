<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Company;
use App\Models\Ihale;
use App\Models\PaymentRequest;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Teklif;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function musteri(string $name = 'Ayşe Yılmaz'): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'musteri', 'phone' => '05321112233', 'email_verified_at' => now()]);
    }

    private function firma(string $name = 'Firma A', ?string $package = 'baslangic'): Company
    {
        $user = User::factory()->create(['role' => 'nakliyeci', 'email_verified_at' => now()]);

        return Company::create(['user_id' => $user->id, 'name' => $name, 'approved_at' => now(), 'package' => $package]);
    }

    private function ihale(User $owner, string $status = 'published'): Ihale
    {
        return Ihale::create([
            'user_id' => $owner->id, 'service_type' => 'evden_eve_nakliyat', 'from_city' => 'İstanbul', 'to_city' => 'Ankara',
            'from_address' => 'Gizli Sokak No 5', 'to_address' => 'Saklı Cadde No 9', 'volume_m3' => 30, 'status' => $status,
        ]);
    }

    private function teklif(Ihale $ihale, Company $company, string $status = 'pending'): Teklif
    {
        return Teklif::create(['ihale_id' => $ihale->id, 'company_id' => $company->id, 'amount' => 20000, 'status' => $status]);
    }

    public function test_public_page_hides_full_name_and_address(): void
    {
        $ihale = $this->ihale($this->musteri());
        $this->get(route('ihaleler.show', $ihale))->assertOk()
            ->assertSee('Ayşe Y.')->assertDontSee('Ayşe Yılmaz')
            ->assertDontSee('Gizli Sokak')->assertDontSee('Saklı Cadde')->assertDontSee('5321112233');
    }

    public function test_contact_details_open_only_to_winning_company(): void
    {
        $ihale = $this->ihale($owner = $this->musteri());
        [$a, $b, $c] = [$this->firma('A'), $this->firma('B'), $this->firma('C')];
        $win = $this->teklif($ihale, $a);
        $this->teklif($ihale, $b);

        $this->actingAs($a->user)->get(route('nakliyeci.ihaleler.show', $ihale))->assertOk()->assertDontSee('Gizli Sokak');
        $this->actingAs($owner)->post(route('musteri.ihaleler.accept-teklif', [$ihale, $win]))->assertSessionHas('success');

        $this->actingAs($a->user->fresh())->get(route('nakliyeci.ihaleler.show', $ihale))->assertOk()->assertSee('Gizli Sokak')->assertSee('Ayşe Yılmaz');
        $this->actingAs($b->user->fresh())->get(route('nakliyeci.ihaleler.show', $ihale))->assertOk()->assertDontSee('Gizli Sokak')->assertDontSee('Ayşe Yılmaz');
        $this->actingAs($c->user->fresh())->get(route('nakliyeci.ihaleler.show', $ihale))->assertNotFound();
    }

    public function test_bid_rules(): void
    {
        $ihale = $this->ihale($this->musteri());
        $firma = $this->firma();
        $url = route('nakliyeci.ihaleler.teklif.store');
        $this->actingAs($firma->user);
        $this->post($url, ['ihale_id' => $ihale->id, 'amount' => 0])->assertSessionHasErrors('amount');
        $this->post($url, ['ihale_id' => $ihale->id, 'amount' => 15000])->assertSessionHas('success');
        $this->post($url, ['ihale_id' => $ihale->id, 'amount' => 14000])->assertSessionHas('error');
        $this->post(route('nakliyeci.teklif.store'), ['ihale_id' => $ihale->id, 'amount' => 14000])->assertSessionHas('error');
        $this->assertSame(1, Teklif::count());

        $kapali = $this->ihale($this->musteri(), 'closed');
        $this->post($url, ['ihale_id' => $kapali->id, 'amount' => 15000])->assertSessionHas('error');

        $paketsiz = $this->firma('Paketsiz', null);
        $this->actingAs($paketsiz->user)->post($url, ['ihale_id' => $ihale->id, 'amount' => 15000])->assertSessionHas('error');
        $this->assertSame(1, Teklif::count());
    }

    public function test_second_accept_is_refused_and_undo_restores_only_auto_rejected(): void
    {
        $ihale = $this->ihale($owner = $this->musteri());
        $t1 = $this->teklif($ihale, $this->firma('A'));
        $t2 = $this->teklif($ihale, $this->firma('B'));
        $t3 = $this->teklif($ihale, $this->firma('C'), 'rejected');
        $this->actingAs($owner);
        $this->post(route('musteri.ihaleler.accept-teklif', [$ihale, $t1]))->assertSessionHas('success');
        $this->post(route('musteri.ihaleler.accept-teklif', [$ihale, $t2]))->assertSessionHas('error');
        $this->assertSame('rejected', $t2->fresh()->status);
        $this->post(route('musteri.ihaleler.undo-accept', [$ihale, $t1]))->assertSessionHas('success');
        $this->assertSame(['pending', 'pending', 'rejected'], [$t1->fresh()->status, $t2->fresh()->status, $t3->fresh()->status]);
    }

    public function test_customer_cannot_touch_someone_elses_tender(): void
    {
        $ihale = $this->ihale($this->musteri());
        $t = $this->teklif($ihale, $this->firma());
        $this->actingAs($this->musteri('Başka Biri'));
        $this->get(route('musteri.ihaleler.show', $ihale))->assertForbidden();
        $this->post(route('musteri.ihaleler.accept-teklif', [$ihale, $t]))->assertForbidden();
    }

    public function test_company_documents_are_private(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$a, $b] = [$this->firma('A'), $this->firma('B')];
        $this->actingAs($a->user)->post(route('nakliyeci.evraklar.store'), [
            'type' => 'vergi_levhasi', 'file' => UploadedFile::fake()->create('v.pdf', 20, 'application/pdf'),
        ])->assertSessionHas('success');
        $doc = $a->documents()->first();
        Storage::disk('public')->assertMissing($doc->file_path);
        $this->get(route('evrak.show', $doc))->assertOk();
        $this->actingAs($b->user)->get(route('evrak.show', $doc))->assertForbidden();
        auth()->logout();
        $this->get(route('evrak.show', $doc))->assertRedirect(route('login'));
        $this->get(route('firmalar.show', $a))->assertOk()->assertSee('Vergi levhası')->assertDontSee($doc->file_path);
    }

    public function test_harden_command_moves_documents_and_encrypts_secrets(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $a = $this->firma();
        Storage::disk('public')->put('company-documents/1/x.pdf', 'icerik');
        $a->documents()->create(['type' => 'k1', 'title' => 'K1', 'file_path' => 'company-documents/1/x.pdf', 'sort_order' => 1]);
        DB::table('settings')->insert(['key' => 'mail_password', 'value' => 'duz-metin', 'group' => 'mail']);
        $this->artisan('app:harden')->assertSuccessful();
        $this->artisan('app:harden')->assertSuccessful();
        Storage::disk('public')->assertMissing('company-documents/1/x.pdf');
        Storage::disk('local')->assertExists('company-documents/1/x.pdf');
        $this->assertStringStartsWith('enc:', DB::table('settings')->where('key', 'mail_password')->value('value'));
        $this->assertSame('duz-metin', Setting::get('mail_password'));
    }

    public function test_login_and_reset_do_not_reveal_accounts(): void
    {
        $user = $this->musteri();
        $msg = function (string $url, string $email) {
            $this->post($url, ['email' => $email, 'password' => 'yanlis-sifre']);

            return session('errors')->first('email');
        };
        foreach ([route('login'), route('admin.login.submit')] as $url) {
            $this->assertSame($msg($url, 'yok@example.com'), $msg($url, $user->email));
        }
        $status = function (string $email) {
            $this->post(route('password.email'), ['email' => $email]);

            return session('status');
        };
        $this->assertSame($status('yok@example.com'), $status($user->email));
    }

    public function test_login_is_limited_per_account(): void
    {
        $user = $this->musteri();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'x']);
        }
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_payment_callback_works_without_login_and_result_is_private(): void
    {
        [$a, $b] = [$this->firma('A'), $this->firma('B')];
        $this->post('/nakliyeci/odeme/callback')->assertRedirect(route('nakliyeci.odeme.sonuc'));
        PaymentRequest::create(['company_id' => $a->id, 'type' => 'paket', 'amount' => 100, 'currency' => 'TRY', 'conversation_id' => 'c1', 'package_id' => 'baslangic', 'status' => 'completed']);
        $this->actingAs($a->user)->get(route('nakliyeci.odeme.sonuc', ['odeme' => 'c1']))->assertSessionHas('success');
        $this->flushSession();
        $this->actingAs($b->user)->get(route('nakliyeci.odeme.sonuc', ['odeme' => 'c1']))->assertSessionHas('error');
    }

    public function test_only_one_review_per_tender(): void
    {
        $ihale = $this->ihale($owner = $this->musteri(), 'closed');
        $firma = $this->firma();
        $this->teklif($ihale, $firma, 'accepted');
        $data = ['ihale_id' => $ihale->id, 'company_id' => $firma->id, 'rating' => 5];
        $this->actingAs($owner);
        $this->post(route('review.store'), $data);
        $this->post(route('review.store'), $data);
        $this->assertSame(1, Review::count());
    }

    public function test_scheduled_blog_post_is_hidden_until_its_time(): void
    {
        BlogPost::create(['title' => 'Gelecek yazı', 'slug' => 'gelecek', 'content' => '<p>x</p>', 'published_at' => now()->addWeek()]);
        $this->get(route('blog.show', 'gelecek'))->assertNotFound();
        $this->get(route('blog.index'))->assertDontSee('Gelecek yazı');
        $this->get(route('home'))->assertDontSee('Gelecek yazı');
        $this->travel(8)->days();
        $this->get(route('blog.show', 'gelecek'))->assertOk();
    }

    public function test_security_headers(): void
    {
        $r = $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString("frame-ancestors 'self'", $r->headers->get('Content-Security-Policy'));
        $this->get(route('tools.volume.embed'))->assertOk()->assertHeaderMissing('X-Frame-Options');
    }

    public function test_last_admin_cannot_lose_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('admin.users.update', $admin), ['name' => 'A', 'email' => $admin->email, 'role' => 'musteri'])->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);
    }
}
