<?php

namespace App\Http\Controllers\Nakliyeci;

use App\Http\Controllers\Controller;
use App\Models\Ihale;
use App\Models\Teklif;
use App\Services\AdminNotifier;
use App\Services\TeklifService;
use Illuminate\Http\Request;

class IhaleController extends Controller
{
    public function index(Request $request)
    {
        $company = $request->user()->company;
        if (! $company) {
            return redirect()->route('nakliyeci.company.create')->with('error', 'Önce firma bilgilerinizi girin.');
        }
        $ihaleler = Ihale::where('status', 'published')->withCount('teklifler')->latest()->paginate(15);
        return view('nakliyeci.ihaleler.index', compact('company', 'ihaleler'));
    }

    public function show(Request $request, Ihale $ihale)
    {
        $company = $request->user()->company;
        if (! $company || ! $company->isApproved()) {
            return redirect()->route('nakliyeci.dashboard')->with('error', 'Firmanız onaylı değil.');
        }
        $benimTeklif = $ihale->teklifler()->where('company_id', $company->id)->first();
        // Yayından kalkan ihaleyi yalnızca teklif vermiş firma görebilir
        if (! $ihale->isPublished() && ! $benimTeklif) {
            abort(404);
        }
        $ihale->load(['photos', 'user']);
        $nakliyeciVerdiMi = $benimTeklif !== null;
        return view('nakliyeci.ihaleler.show', compact('ihale', 'company', 'nakliyeciVerdiMi', 'benimTeklif'));
    }

    public function storeTeklif(Request $request)
    {
        $teklif = TeklifService::place($request);

        return redirect()->route('nakliyeci.ihaleler.show', $teklif->ihale)->with('success', 'Teklifiniz gönderildi.');
    }

    /** Nakliyeci kendi teklifini güncelleme talebi gönderir; admin onayından sonra uygulanır. */
    public function requestTeklifUpdate(Request $request, Ihale $ihale, Teklif $teklif)
    {
        if ($ihale->status !== 'published') {
            abort(404);
        }
        $company = $request->user()->company;
        if (! $company || $teklif->company_id !== $company->id || $teklif->ihale_id !== $ihale->id) {
            abort(403);
        }
        if ($teklif->status !== 'pending') {
            return back()->with('error', 'Sadece beklemedeki teklifler güncellenebilir.');
        }
        $request->validate([
            'amount' => TeklifService::AMOUNT_RULES,
            'message' => 'nullable|string|max:500',
        ]);
        $teklif->update([
            'pending_amount' => $request->amount,
            'pending_message' => $request->message,
        ]);
        AdminNotifier::notify('teklif_update_request', "{$company->name} teklif güncelleme talebi gönderdi: {$ihale->from_city} → {$ihale->to_city} - " . number_format((float) $request->amount, 0, ',', '.') . ' ₺ (onay bekliyor)', 'Teklif güncelleme talebi', ['url' => route('admin.teklifler.edit', $teklif)]);
        $backUrl = $request->input('from_public') ? route('ihaleler.show', $ihale) : route('nakliyeci.ihaleler.show', $ihale);
        return redirect($backUrl)->with('success', 'Güncelleme talebiniz alındı. Admin onayından sonra yansıyacaktır.');
    }
}
