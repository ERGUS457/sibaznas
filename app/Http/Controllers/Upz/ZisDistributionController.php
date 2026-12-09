<?php

namespace App\Http\Controllers\Upz;

use App\Http\Controllers\Controller;
use App\Models\Upz\Mustahiq;
use App\Models\Upz\UpzProfile;
use App\Models\Upz\ZisDistribution;
use App\Services\Upz\ZisDistributionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZisDistributionController extends Controller
{
    protected ZisDistributionService $service;

    public function __construct(ZisDistributionService $service)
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

    public function index(Request $request)
    {
        $upz   = $this->getUpz();
        $query = ZisDistribution::where('upz_profile_id', $upz->id)
            ->with(['mustahiq', 'upzProfile'])
            ->latest('distribution_date');

        if ($request->filled('asnaf_category')) {
            $query->where('asnaf_category', $request->asnaf_category);
        }

        $distributions    = $query->paginate(15)->withQueryString();
        $totalDistributed = ZisDistribution::where('upz_profile_id', $upz->id)->sum('amount');

        return view('upz.distributions.index', compact('distributions', 'totalDistributed'));
    }

    public function create()
    {
        $upz       = $this->getUpz();
        $mustahiqs = Mustahiq::where('upz_profile_id', $upz->id)
            ->active()
            ->orderBy('name')
            ->get();

        return view('upz.distributions.create', compact('upz', 'mustahiqs'));
    }

    public function store(Request $request)
    {
        $upz = $this->getUpz();

        if ($request->has('amount')) {
            $request->merge(['amount' => str_replace(',', '', (string) $request->input('amount'))]);
        }

        $validated = $request->validate([
            'mustahiq_id'            => ['nullable', Rule::exists('mustahiqs', 'id')->where('upz_profile_id', $upz->id)],
            'distribution_date'      => 'required|date',
            'fund_type'              => 'required|in:zakat_maal,zakat_fitrah,infak_terikat,infak_tidak_terikat,infak_sedekah,dskl,fidyah_kafarat',
            'asnaf_category'         => 'required|in:fakir,miskin,amil,mualaf,riqab,gharimin,fisabilillah,ibnu_sabil',
            'program_name'           => 'required|string|max:255',
            'distribution_type'      => 'required|in:konsumtif,produktif',
            'amount'                 => 'required|numeric|min:1',
            'description'            => 'nullable|string',
            'recipient_identity_name'=> 'nullable|string',
        ]);

        $validated['upz_profile_id'] = $upz->id;

        $distribution = $this->service->recordDistribution($validated, auth()->user());

        return redirect()->route('distributions.index')
            ->with('success', "Penyaluran No. {$distribution->distribution_number} berhasil dicatat dan diposting ke jurnal.");
    }
}
