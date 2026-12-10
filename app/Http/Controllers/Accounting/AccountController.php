<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Daftar akun (Chart of Accounts) beserta jumlah pemakaiannya di jurnal.
     */
    public function index(Request $request): View
    {
        $query = Account::query()
            ->withCount('journalItems')
            ->orderBy('code');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term) {
                $sub->where('code', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category') && in_array($request->input('category'), Account::CATEGORIES, true)) {
            $query->where('category', $request->input('category'));
        }

        return view('accounting.accounts.index', [
            'accounts'      => $query->get(),
            'categories'    => Account::CATEGORY_LABELS,
            'subCategories' => Account::SUB_CATEGORY_LABELS,
            'filters'       => $request->only(['q', 'category']),
        ]);
    }

    public function create(): View
    {
        return view('accounting.accounts.create', $this->formData(new Account([
            'code'           => '',
            'name'           => '',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Account::create($data);

        return redirect()
            ->route('accounts.index')
            ->with('success', "Akun {$data['code']} - {$data['name']} berhasil ditambahkan.");
    }

    public function edit(Account $account): View
    {
        return view('accounting.accounts.edit', $this->formData($account));
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $data = $this->validated($request, $account);
        $account->update($data);

        return redirect()
            ->route('accounts.index')
            ->with('success', "Akun {$data['code']} - {$data['name']} berhasil diperbarui.");
    }

    public function destroy(Account $account): RedirectResponse
    {
        if ($account->journalItems()->exists()) {
            return redirect()
                ->route('accounts.index')
                ->with('error', "Akun {$account->code} - {$account->name} tidak bisa dihapus karena sudah dipakai pada entri jurnal. Hapus atau pindahkan entri jurnalnya terlebih dahulu.");
        }

        $label = "{$account->code} - {$account->name}";
        $account->delete();

        return redirect()
            ->route('accounts.index')
            ->with('success', "Akun {$label} berhasil dihapus.");
    }

    protected function formData(Account $account): array
    {
        return [
            'account'        => $account,
            'categories'     => Account::CATEGORY_LABELS,
            'subCategories'  => Account::SUB_CATEGORY_LABELS,
            'subCategoryMap' => Account::CATEGORY_SUB_CATEGORIES,
            'normalBalances' => ['DEBIT' => 'Debit', 'CREDIT' => 'Kredit'],
        ];
    }

    protected function validated(Request $request, ?Account $account = null): array
    {
        $request->merge([
            'code' => trim((string) $request->input('code')),
            'name' => trim((string) $request->input('name')),
        ]);

        $data = $request->validate([
            'code'           => ['required', 'string', 'max:20', Rule::unique('accounts', 'code')->ignore($account?->id)],
            'name'           => ['required', 'string', 'max:150'],
            'category'       => ['required', Rule::in(Account::CATEGORIES)],
            'sub_category'   => ['required', Rule::in(array_keys(Account::SUB_CATEGORY_LABELS))],
            'normal_balance' => ['required', Rule::in(Account::NORMAL_BALANCES)],
        ], [
            'code.required'    => 'Kode akun wajib diisi.',
            'code.unique'      => 'Kode akun sudah digunakan akun lain.',
            'name.required'    => 'Nama akun wajib diisi.',
            'category.in'      => 'Kategori akun tidak valid.',
            'sub_category.in'  => 'Sub kategori akun tidak valid.',
            'normal_balance.in' => 'Saldo normal akun tidak valid.',
        ]);

        $allowedSubCategories = Account::CATEGORY_SUB_CATEGORIES[$data['category']] ?? [];
        if (! in_array($data['sub_category'], $allowedSubCategories, true)) {
            throw ValidationException::withMessages([
                'sub_category' => 'Sub kategori tidak cocok dengan kategori akun yang dipilih.',
            ]);
        }

        return $data;
    }
}
