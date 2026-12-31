<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Company;
use App\Models\CompanyVehicleImage;
use App\Models\Dispute;
use App\Models\Ihale;
use App\Models\Teklif;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        // Yönetici kararı bekleyen işler: tek listede, en eskisi üstte
        $todo = collect()
            ->concat(Ihale::where('status', 'pending')->oldest()->take(10)->get()->map(fn ($i) => $this->task('İhale onayı', trim($i->from_city.' → '.$i->to_city, ' →'), route('admin.ihaleler.show', $i), $i->created_at)))
            ->concat(Company::whereNull('approved_at')->whereNull('blocked_at')->oldest()->take(10)->get()->map(fn ($c) => $this->task('Yeni firma', $c->name, route('admin.companies.edit', $c), $c->created_at)))
            ->concat(Company::whereNotNull('pending_changes_at')->oldest('pending_changes_at')->take(10)->get()->map(fn ($c) => $this->task('Firma değişikliği', $c->name, route('admin.companies.edit', $c), $c->pending_changes_at)))
            ->concat(Teklif::with('company')->whereNotNull('pending_amount')->oldest('updated_at')->take(10)->get()->map(fn ($t) => $this->task('Teklif değişikliği', ($t->company?->name ?? 'Firma').', '.number_format((float) $t->pending_amount, 0, ',', '.').' ₺', route('admin.teklifler.edit', $t), $t->updated_at)))
            ->concat(Dispute::with('ihale')->whereIn('status', ['open', 'admin_review'])->oldest()->take(10)->get()->map(fn ($d) => $this->task('Uyuşmazlık', $d->ihale ? $d->ihale->from_city.' → '.$d->ihale->to_city : '#'.$d->id, route('admin.disputes.show', $d), $d->created_at)))
            ->concat(Company::whereHas('vehicleImages', fn ($q) => $q->whereNull('approved_at'))->take(10)->get()->map(fn ($c) => $this->task('Galeri görseli', $c->name, route('admin.companies.edit', $c), $c->updated_at)))
            ->sortBy('at')->values();

        $counts = [
            ['Açık ihale', Ihale::where('status', 'published')->count(), route('admin.ihaleler.index', ['status' => 'published'])],
            ['Bu hafta gelen teklif', Teklif::where('created_at', '>=', now()->subDays(7))->count(), route('admin.teklifler.index')],
            ['Onaylı firma', Company::whereNotNull('approved_at')->count(), route('admin.companies.index')],
            ['Bu hafta yeni üye', User::where('created_at', '>=', now()->subDays(7))->count(), route('admin.users.index')],
        ];

        return view('admin.dashboard', [
            'todo' => $todo,
            'counts' => $counts,
            'health' => $this->health(),
            'recentIhaleler' => Ihale::withCount('teklifler')->latest()->take(6)->get(),
            'recentUsers' => User::latest()->take(6)->get(),
            'nextPost' => BlogPost::where('published_at', '>', now())->orderBy('published_at')->first(),
            'topPosts' => BlogPost::published()->orderByDesc('view_count')->take(5)->get(['id', 'title', 'slug', 'view_count']),
        ]);
    }

    private function task(string $type, string $title, string $url, $at): array
    {
        return compact('type', 'title', 'url', 'at');
    }

    /** Sessizce bozulan işleri yöneticiye gösterir (kuyruk durursa e-postalar gitmez). */
    private function health(): array
    {
        $issues = [];
        if (config('queue.default') === 'database' && Schema::hasTable('jobs')) {
            $waiting = DB::table('jobs')->where('available_at', '<', now()->subMinutes(10)->timestamp)->count();
            if ($waiting > 0) {
                $issues[] = "{$waiting} e-posta/bildirim 10 dakikadan uzun süredir gönderilmeyi bekliyor. Sunucuda kuyruk çalışanı (queue worker) kapalı olabilir.";
            }
        }
        if (Schema::hasTable('failed_jobs') && ($failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDays(7))->count()) > 0) {
            $issues[] = "Son 7 günde {$failed} bildirim gönderilemedi. Ayarlar > Mail gönderimi bölümünden test e-postası gönderin.";
        }
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        if ($free && $total && $free / $total < 0.1) {
            $issues[] = 'Sunucu diskinde yer azaldı: '.number_format($free / 1073741824, 1, ',', '.').' GB boş.';
        }

        return $issues;
    }
}
