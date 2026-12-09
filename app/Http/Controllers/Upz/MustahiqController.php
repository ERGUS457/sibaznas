<?php

namespace App\Http\Controllers\Upz;

use App\Http\Controllers\Controller;
use App\Models\Upz\Mustahiq;
use App\Models\Upz\UpzProfile;
use Illuminate\Http\Request;

class MustahiqController extends Controller
{
    protected function getUpz(): UpzProfile
    {
        $user = auth()->user();
        return $user->upzProfile ?? UpzProfile::firstOrFail();
    }

    public function index(Request $request)
    {
        $upz   = $this->getUpz();
        $query = Mustahiq::where('upz_profile_id', $upz->id)
            ->withCount('distributions')
            ->latest();

        if ($request->filled('asnaf')) {
            $query->where('asnaf_category', $request->asnaf);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('nik', 'ilike', "%{$search}%");
            });
        }

        $mustahiqs = $query->paginate(15)->withQueryString();

        return view('upz.mustahiqs.index', compact('mustahiqs'));
    }

    public function create()
    {
        $upz = $this->getUpz();

        return view('upz.mustahiqs.create', compact('upz'));
    }

    public function store(Request $request)
    {
        $upz = $this->getUpz();

        $validated = $request->validate([
            'nik'                      => 'nullable|string|max:20',
            'name'                     => 'required|string|max:255',
            'asnaf_category'           => 'required|string',
            'gender'                   => 'nullable|in:L,P',
            'phone'                    => 'nullable|string',
            'address'                  => 'nullable|string',
            'city'                     => 'nullable|string',
            'family_dependents_count'  => 'nullable|integer|min:0',
            'monthly_income'           => 'nullable|numeric|min:0',
            'eligibility_notes'        => 'nullable|string',
            'survey_date'              => 'nullable|date',
            'surveyor_name'            => 'nullable|string',
        ]);

        $validated['upz_profile_id'] = $upz->id;

        $mustahiq = Mustahiq::create($validated);

        return redirect()->route('mustahiqs.index')
            ->with('success', "Mustahiq '{$mustahiq->name}' (Asnaf {$mustahiq->asnaf_label}) berhasil didaftarkan.");
    }
}
