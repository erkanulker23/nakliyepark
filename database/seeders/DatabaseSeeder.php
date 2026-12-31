<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(RoomTemplateSeeder::class);

        // Süper admin: proje kurulumunda otomatik oluşturulur (.env: SUPER_ADMIN_PASSWORD)
        // Şifre tanımlı değilse rastgele üretilir; "şifremi unuttum" ile belirlenir
        $superAdminPassword = env('SUPER_ADMIN_PASSWORD') ?: \Illuminate\Support\Str::password(32);
        User::firstOrCreate(
            ['email' => 'erkanulker0@gmail.com'],
            [
                'name' => 'Erkan Ülker',
                'role' => 'admin',
                'password' => bcrypt($superAdminPassword),
                'email_verified_at' => now(),
            ]
        );
        User::where('email', 'erkanulker0@gmail.com')->update(['role' => 'admin']);

        // Demo hesapları ve verileri canlıya asla yüklenmez
        if (app()->environment('production')) {
            $this->call(FaqSeeder::class);

            return;
        }

        if (User::where('email', 'admin@nakliyepark.test')->doesntExist()) {
            User::factory()->create([
                'name' => 'Admin',
                'email' => 'admin@nakliyepark.test',
                'role' => 'admin',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]);
        }

        $this->call(DemoSeeder::class);
        $this->call(BlogPostSeeder::class);
        $this->call(NakliyatFirmalariSeeder::class);
        $this->call(FaqSeeder::class);
        $this->call(DemoIhaleSeeder::class);
        $this->call(DemoFullSeeder::class);
        $this->call(PazaryeriSeeder::class);
        $this->call(ReviewSeeder::class);
        $this->call(DefterReklamiSeeder::class);
        $this->call(DefterYanitiSeeder::class);
        $this->call(SponsorSeeder::class);
        $this->call(DemoMesajSeeder::class);
    }
}
