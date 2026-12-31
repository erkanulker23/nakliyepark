<?php

namespace App\Http\Controllers\Nakliyeci;

use App\Http\Controllers\Controller;
use App\Models\CompanyDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EvraklarController extends Controller
{
    public const TYPES = [
        'k1' => 'K1 belgesi',
        'marka_tescil' => 'Marka tescil belgesi',
        'ode' => 'ODE belgesi',
        'psikoteknik' => 'Psikoteknik belgesi',
        'faaliyet' => 'Faaliyet belgesi',
        'vergi_levhasi' => 'Vergi levhası',
        'ticaret_odasi' => 'Ticaret odası',
    ];

    public function index(Request $request)
    {
        $company = $request->user()->company;
        if (! $company) {
            return redirect()->route('nakliyeci.company.create')->with('error', 'Önce firma bilgilerinizi girin.');
        }
        $documents = $company->documents()->orderBy('sort_order')->get();
        return view('nakliyeci.evraklar.index', compact('company', 'documents'));
    }

    public function create(Request $request)
    {
        $company = $request->user()->company;
        if (! $company) {
            return redirect()->route('nakliyeci.company.create')->with('error', 'Önce firma bilgilerinizi girin.');
        }
        return view('nakliyeci.evraklar.create', compact('company'));
    }

    public function store(Request $request)
    {
        $company = $request->user()->company;
        if (! $company) {
            return redirect()->route('nakliyeci.company.create')->with('error', 'Önce firma bilgilerinizi girin.');
        }
        $request->validate([
            'type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'title' => 'nullable|string|max:255',
            'file' => 'required|file|mimes:pdf,jpeg,png,jpg|max:10240',
            'expires_at' => 'nullable|date',
        ]);
        $path = $request->file('file')->store('company-documents/' . $company->id, CompanyDocument::DISK);
        $maxOrder = $company->documents()->max('sort_order') ?? 0;
        $company->documents()->create([
            'type' => $request->type,
            'title' => $request->title ?: self::TYPES[$request->type],
            'file_path' => $path,
            'expires_at' => $request->expires_at,
            'sort_order' => $maxOrder + 1,
        ]);
        return redirect()->route('nakliyeci.evraklar.index')->with('success', 'Evrak yüklendi.');
    }

    /** Evrakı yalnızca sahibi olan firma ve admin açabilir. */
    public function download(CompanyDocument $document)
    {
        abort_unless($document->company, 404);
        $this->authorize('view', $document->company);
        $disk = $document->currentDisk();
        abort_unless($disk, 404);

        return Storage::disk($disk)->response($document->file_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $company = $request->user()->company;
        if (! $company) {
            abort(403);
        }
        $document = $company->documents()->findOrFail($id);
        $document->deleteFile();
        $document->delete();
        return redirect()->route('nakliyeci.evraklar.index')->with('success', 'Evrak silindi.');
    }
}
