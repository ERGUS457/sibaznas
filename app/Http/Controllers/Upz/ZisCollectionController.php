<?php

namespace App\Http\Controllers\Upz;

use App\Http\Controllers\Controller;
use App\Models\Upz\Muzakki;
use App\Models\Upz\UpzProfile;
use App\Models\Upz\ZisCollection;
use App\Services\Upz\ZisCollectionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZisCollectionController extends Controller
{
    protected ZisCollectionService $service;

    public function __construct(ZisCollectionService $service)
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
        $query = ZisCollection::where('upz_profile_id', $upz->id)
            ->with(['muzakki', 'upzProfile'])
            ->latest('transaction_date');

        if ($request->filled('fund_type')) {
            $query->where('fund_type', $request->fund_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('bsz_number', 'ilike', "%{$search}%")
                  ->orWhereHas('muzakki', function ($mq) use ($search) {
                      $mq->where('name', 'ilike', "%{$search}%")
                         ->orWhere('npwz', 'ilike', "%{$search}%");
                  });
            });
        }

        $collections = $query->paginate(15)->withQueryString();
        $totalAmount = ZisCollection::where('upz_profile_id', $upz->id)->sum('amount');
        $totalAmil   = ZisCollection::where('upz_profile_id', $upz->id)->sum('amil_amount');

        return view('upz.collections.index', compact('collections', 'totalAmount', 'totalAmil'));
    }

    public function create()
    {
        $upz      = $this->getUpz();
        $muzakkis = Muzakki::where('upz_profile_id', $upz->id)->active()->orderBy('name')->get();

        return view('upz.collections.create', compact('upz', 'muzakkis'));
    }

    public function store(Request $request)
    {
        $upz = $this->getUpz();

        if ($request->has('amount')) {
            $request->merge(['amount' => str_replace(',', '', (string) $request->input('amount'))]);
        }

        $validated = $request->validate([
            'muzakki_id'       => ['required', Rule::exists('muzakkis', 'id')->where('upz_profile_id', $upz->id)],
            'transaction_date' => 'required|date',
            'fund_type'        => 'required|in:zakat_maal,zakat_fitrah,infak_terikat,infak_tidak_terikat,dskl,fidyah_kafarat',
            'fund_subtype'     => 'nullable|string|max:100',
            'payment_method'   => 'required|in:kas,kas_tunai,transfer_bank,qris,potong_gaji,natura_beras',
            'amount'           => 'required|numeric|min:1',
            'amil_percentage'  => 'nullable|numeric|min:0|max:12.50', // service forces 0 untuk infak/dskl/fidyah; zakat wajib (fallback default UPZ jika kosong)
            'description'      => 'nullable|string',
            'reference_number' => 'nullable|string',
        ]);

        $validated['upz_profile_id'] = $upz->id;

        $collection = $this->service->recordCollection($validated, auth()->user());

        return redirect()->route('collections.show', $collection->id)
            ->with('success', "Penerimaan ZIS No. {$collection->bsz_number} berhasil dicatat dan dijurnal.");
    }

    public function show(ZisCollection $collection)
    {
        abort_unless($collection->upz_profile_id === $this->getUpz()->id || auth()->user()->isSuperAdmin(), 403);
        $collection->load(['muzakki', 'upzProfile']);

        return view('upz.collections.show', compact('collection'));
    }

    public function printBsz(ZisCollection $collection)
    {
        abort_unless($collection->upz_profile_id === $this->getUpz()->id || auth()->user()->isSuperAdmin(), 403);
        $collection->load(['muzakki', 'upzProfile']);

        return view('upz.collections.print-bsz', compact('collection'));
    }
}
