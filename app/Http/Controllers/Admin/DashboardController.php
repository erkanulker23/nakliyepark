<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Company;
use App\Models\Dispute;
use App\Models\Ihale;
use App\Models\SiteContactMessage;
use App\Models\Teklif;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        // Yönetici kararı bekleyen işler: tek listede, en eskisi üstte. Sayı gerçek toplamdır, listede ilk 12'si görünür.
        $kaynak = [
            [Ihale::where('status', 'pending')->oldest(), fn ($i) => $this->task('İhale onayı', trim($i->from_city.' → '.$i->to_city, ' →'), route('admin.ihaleler.show', $i), $i->created_at)],
            [Company::with('user')->whereNull('approved_at')->whereNull('blocked_at')->oldest(), fn ($c) => $this->task('Yeni firma', $c->name, route('admin.companies.edit', $c), $c->created_at)],
            [Company::whereNotNull('pending_changes_at')->oldest('pending_changes_at'), fn ($c) => $this->task('Firma değişikliği', $c->name, route('admin.companies.edit', $c), $c->pending_changes_at)],
            [Teklif::with('company')->whereNotNull('pending_amount')->oldest('updated_at'), fn ($t) => $this->task('Teklif değişikliği', ($t->company?->name ?? 'Firma').', '.number_format((float) $t->pending_amount, 0, ',', '.').' ₺', route('admin.teklifler.edit', $t), $t->updated_at)],
            [Dispute::with('ihale')->whereIn('status', ['open', 'admin_review'])->oldest(), fn ($d) => $this->task('Uyuşmazlık', $d->ihale ? $d->ihale->from_city.' → '.$d->ihale->to_city : '#'.$d->id, route('admin.disputes.show', $d), $d->created_at)],
            [Company::whereHas('vehicleImages', fn ($q) => $q->whereNull('approved_at')), fn ($c) => $this->task('Galeri görseli', $c->name, route('admin.companies.edit', $c), $c->updated_at)],
            [SiteContactMessage::whereNull('read_at')->oldest(), fn ($m) => $this->task('İletişim mesajı', $m->name.($m->subject ? ', '.$m->subject : ''), route('admin.site-contact-messages.show', $m), $m->created_at)],
        ];
        $todo = collect();
        $todoSayisi = 0;
        foreach ($kaynak as [$sorgu, $cevir]) {
            $todoSayisi += (clone $sorgu)->count();
            $todo = $todo->concat($sorgu->take(12)->get()->map($cevir));
        }
        $todo = $todo->sortBy('at')->values();

        $hafta = now()->subDays(7);
        $counts = [
            ['Açık ihale', Ihale::where('status', 'published')->count(), route('admin.ihaleler.index', ['status' => 'published'])],
            ['Son 7 günde gelen teklif', Teklif::where('created_at', '>=', $hafta->copy()->startOfDay())->count(), route('admin.teklifler.index', ['date_from' => $hafta->toDateString()])],
            ['Onaylı firma', Company::whereNotNull('approved_at')->count(), route('admin.companies.index', ['approved' => 1])],
            ['Son 7 günde yeni üye', User::where('created_at', '>=', $hafta)->count(), route('admin.users.index', ['days' => 7])],
        ];

        return view('admin.dashboard', [
            'todo' => $todo,
            'todoSayisi' => $todoSayisi,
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
