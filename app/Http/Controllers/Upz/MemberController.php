<?php

namespace App\Http\Controllers\Upz;

use App\Http\Controllers\Controller;
use App\Models\Upz\Member;
use App\Models\Upz\UpzProfile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MemberController extends Controller
{
    public function __construct()
    {
        $this->ensureMembersTableExists();
    }

    /**
     * Tabel members dibuat otomatis bila migrasi belum dijalankan di
     * database production (mis. Vercel tanpa akses terminal), supaya
     * halaman Kelola Anggota tidak error 500. Definisi tabel sama
     * persis dengan migration create_members_table.
     */
    protected function ensureMembersTableExists(): void
    {
        if (Schema::hasTable('members')) {
            return;
        }

        try {
            Schema::create('members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('upz_profile_id')->constrained('upz_profiles')->cascadeOnDelete();
                $table->string('name');
                $table->string('position');
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['upz_profile_id', 'position']);
            });
        } catch (\Throwable $e) {
            // Request lain mungkin sudah membuat tabelnya lebih dulu.
            if (! Schema::hasTable('members')) {
                throw $e;
            }
        }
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

    protected function findMember(UpzProfile $upz, Member $member): Member
    {
        abort_unless($member->upz_profile_id === $upz->id, 404);
        return $member;
    }

    protected function validationRules(): array
    {
        return [
            'name'       => 'required|string|max:255',
            'position'   => 'required|string|max:255',
            'phone'      => 'nullable|string|max:255',
            'email'      => 'nullable|email|max:255',
            'address'    => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'notes'      => 'nullable|string',
            'is_active'  => 'nullable|boolean',
        ];
    }

    public function index(Request $request)
    {
        $upz   = $this->getUpz();
        $query = Member::where('upz_profile_id', $upz->id)
            ->orderBy('position')
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $today = now()->toDateString();
        if ($request->filled('status')) {
            if ($request->status === 'aktif') {
                $query->active()
                    ->where(function ($q) use ($today) {
                        $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
                    });
            } elseif ($request->status === 'selesai') {
                $query->active()
                    ->whereNotNull('end_date')
                    ->where('end_date', '<', $today);
            } elseif ($request->status === 'nonaktif') {
                $query->whereRaw('"is_active" = FALSE');
            }
        }

        $members = $query->paginate(15)->withQueryString();

        return view('upz.members.index', compact('members'));
    }

    public function create()
    {
        $upz = $this->getUpz();

        return view('upz.members.create', [
            'upz' => $upz,
            'member' => new Member,
        ]);
    }

    public function store(Request $request)
    {
        $upz = $this->getUpz();

        $validated = $request->validate($this->validationRules());
        $validated['upz_profile_id'] = $upz->id;
        $validated['is_active'] = $request->boolean('is_active');

        $member = Member::create($validated);

        return redirect()->route('members.index')
            ->with('success', "Anggota '{$member->name}' berhasil ditambahkan.");
    }

    public function edit(Member $member)
    {
        $upz = $this->getUpz();
        $member = $this->findMember($upz, $member);

        return view('upz.members.edit', compact('upz', 'member'));
    }

    public function update(Request $request, Member $member)
    {
        $upz = $this->getUpz();
        $member = $this->findMember($upz, $member);

        $validated = $request->validate($this->validationRules());
        $validated['is_active'] = $request->boolean('is_active');

        $member->update($validated);

        return redirect()->route('members.index')
            ->with('success', "Data anggota '{$member->name}' berhasil diperbarui.");
    }

    public function destroy(Member $member)
    {
        $upz = $this->getUpz();
        $member = $this->findMember($upz, $member);

        $name = $member->name;
        $member->delete();

        return redirect()->route('members.index')
            ->with('success', "Anggota '{$name}' berhasil dihapus.");
    }
}
