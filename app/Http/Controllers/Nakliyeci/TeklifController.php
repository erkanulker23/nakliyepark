<?php

namespace App\Http\Controllers\Nakliyeci;

use App\Http\Controllers\Controller;
use App\Services\TeklifService;
use Illuminate\Http\Request;

class TeklifController extends Controller
{
    public function index(Request $request)
    {
        $company = $request->user()->company;
        if (! $company) {
            return redirect()->route('nakliyeci.company.create')->with('error', 'Önce firma bilgilerinizi girin.');
        }
        $teklifler = $company->teklifler()->with('ihale.user')->latest()->paginate(20);
        return view('nakliyeci.teklifler.index', compact('company', 'teklifler'));
    }

    public function store(Request $request)
    {
        TeklifService::place($request);

        return back()->with('success', 'Teklifiniz gönderildi.');
    }
}
