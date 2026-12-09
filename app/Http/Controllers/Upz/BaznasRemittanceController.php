<?php

namespace App\Http\Controllers\Upz;

use App\Http\Controllers\Controller;
use App\Models\Upz\BaznasRemittance;
use App\Models\Upz\UpzProfile;
use App\Models\Upz\ZisCollection;
use App\Services\Upz\BaznasRemittanceService;
use Illuminate\Http\Request;

class BaznasRemittanceController extends Controller
{
    protected BaznasRemittanceService $service;

    public function __construct(BaznasRemittanceService $service)
    {
        $this->service = $service;
    }

    protected function getUpz(): UpzProfile
    {
        $user = auth()->user();
        if ($user->upzProfile) {
            return $user->upzProfile;
        }
        abort_unless($user->isSuperAdmin(), 403, 'Akun Anda belum terhubung dengan profil organisasi/UPZ.');
        return UpzProfile::firstOrFail();
    }

    public function index()
    {
        $upz         = $this->getUpz();
        $remittances = BaznasRemittance::where('upz_profile_id', $upz->id)
            ->with(['upzProfile', 'submittedBy'])
            ->latest('remittance_date')
            ->paginate(15);

        $totalRemitted = BaznasRemittance::where('upz_profile_id', $upz->id)
            ->whereIn('status', ['submitted', 'verified_by_baznas'])
            ->sum('amount_remitted');

        return view('upz.remittances.index', compact('remittances', 'totalRemitted'));
    }

    public function create()
    {
        $upz                  = $this->getUpz();
        $totalCollected       = ZisCollection::where('upz_profile_id', $upz->id)->sum('amount');
        $totalAmil            = ZisCollection::where('upz_profile_id', $upz->id)->sum('amil_amount');
        $totalAlreadyRemitted = BaznasRemittance::where('upz_profile_id', $upz->id)->sum('amount_remitted');
        $suggestedRemittance  = max(0, ($totalCollected - $totalAmil) - $totalAlreadyRemitted);

        return view('upz.remittances.create', compact('upz', 'totalCollected', 'totalAmil', 'suggestedRemittance'));
    }

    public function store(Request $request)
    {
        $upz = $this->getUpz();

        foreach (['amount_remitted', 'total_collected', 'amil_retained'] as $field) {
            if ($request->filled($field)) {
                $request->merge([$field => str_replace(',', '', (string) $request->input($field))]);
            }
        }

        $validated = $request->validate([
            'remittance_date'              => 'required|date',
            'period_month'                 => 'required|integer|between:1,12',
            'period_year'                  => 'required|integer|min:2020',
            'amount_remitted'              => 'required|numeric|min:1',
            'total_collected'              => 'nullable|numeric',
            'amil_retained'                => 'nullable|numeric',
            'target_baznas_bank'           => 'required|string',
            'target_baznas_account_number' => 'required|string',
            'notes'                        => 'nullable|string',
        ]);

        $validated['upz_profile_id'] = $upz->id;

        $remittance = $this->service->recordRemittance($validated, auth()->user());

        return redirect()->route('remittances.index')
            ->with('success', "Setoran ke BAZNAS No. {$remittance->remittance_number} berhasil direkam.");
    }
}
