<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\Account;
use App\Models\Accounting\JournalEntry;
use App\Models\Accounting\JournalItem;
use App\Models\Upz\UpzProfile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalController extends Controller
{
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
        $query = JournalEntry::where('upz_profile_id', $upz->id)
            ->with('items.account')
            ->latest('entry_date');

        if ($request->filled('start_date')) {
            $query->where('entry_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('entry_date', '<=', $request->end_date);
        }

        $entries     = $query->paginate(15)->withQueryString();
        $totalsQuery = JournalItem::whereHas('journalEntry', function ($q) use ($upz, $request) {
            $q->where('upz_profile_id', $upz->id);
            if ($request->filled('start_date')) {
                $q->where('entry_date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $q->where('entry_date', '<=', $request->end_date);
            }
        });
        $totalDebit  = (clone $totalsQuery)->sum('debit');
        $totalCredit = (clone $totalsQuery)->sum('credit');

        return view('accounting.journals.index', compact('entries', 'totalDebit', 'totalCredit'));
    }

    public function create()
    {
        $upz = $this->getUpz();
        $accounts = Account::active()->orderBy('code')->get();
        return view('accounting.journals.create', compact('accounts', 'upz'));
    }

    public function store(Request $request)
    {
        $upz = $this->getUpz();

        if (is_array($request->input('items'))) {
            $cleanedItems = collect($request->input('items'))->map(function ($item) {
                if (is_array($item)) {
                    if (isset($item['debit'])) $item['debit'] = str_replace(',', '', (string) $item['debit']);
                    if (isset($item['credit'])) $item['credit'] = str_replace(',', '', (string) $item['credit']);
                }
                return $item;
            })->all();
            $request->merge(['items' => $cleanedItems]);
        }

        $request->validate([
            'entry_date' => 'required|date',
            'voucher_number' => 'nullable|string|max:50|unique:journal_entries,voucher_number',
            'description' => 'nullable|string|max:500',
            'items' => 'required|array|min:2',
            'items.*.account_id' => 'required|exists:accounts,id',
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.credit' => 'nullable|numeric|min:0',
            'items.*.restriction_type' => 'nullable|string',
        ], [
            'entry_date.required' => 'Tanggal transaksi wajib diisi.',
            'items.required' => 'Minimal 2 baris akun transaksi jurnal.',
            'items.min' => 'Entri jurnal akuntansi harus memiliki minimal 2 baris transaksi.',
            'items.*.account_id.required' => 'Setiap baris wajib memilih akun.',
        ]);

        $validItems = collect($request->items)->filter(function ($item) {
            $debit = (float) ($item['debit'] ?? 0);
            $credit = (float) ($item['credit'] ?? 0);
            return ($debit > 0 || $credit > 0) && !empty($item['account_id']);
        });

        if ($validItems->count() < 2) {
            return back()->withInput()->withErrors([
                'items' => 'Minimal harus ada 2 baris akun dengan nilai nominal (Debit atau Kredit) yang valid.'
            ]);
        }

        $totalDebit = $validItems->sum(fn($i) => (float)($i['debit'] ?? 0));
        $totalCredit = $validItems->sum(fn($i) => (float)($i['credit'] ?? 0));

        if ($totalDebit <= 0) {
            return back()->withInput()->withErrors([
                'items' => 'Total nilai transaksi harus lebih besar dari Rp 0.'
            ]);
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->withInput()->withErrors([
                'items' => 'Jurnal tidak seimbang! Total Debit (Rp ' . number_format($totalDebit, 0, ',', '.') . ') harus sama dengan Total Kredit (Rp ' . number_format($totalCredit, 0, ',', '.') . ').'
            ]);
        }

        $voucherNumber = $request->filled('voucher_number')
            ? trim($request->voucher_number)
            : $this->generateVoucherNumber($request->entry_date);

        $description = $request->filled('description') ? trim($request->description) : ('Jurnal Umum ' . $request->entry_date);
        DB::transaction(function () use ($upz, $request, $voucherNumber, $description, $validItems) {
            $entry = JournalEntry::create([
                'upz_profile_id' => $upz->id,
                'entry_date' => $request->entry_date,
                'voucher_number' => $voucherNumber,
                'description' => $description,
                'source_module' => 'GENERAL',
            ]);

            foreach ($validItems as $item) {
                $debit = (float) ($item['debit'] ?? 0);
                $credit = (float) ($item['credit'] ?? 0);
                $restriction = $item['restriction_type'] ?? 'WITHOUT_RESTRICTION';
                if (in_array(strtolower($restriction), ['dengan_pembatasan', 'with_restriction'])) {
                    $restriction = 'WITH_RESTRICTION';
                } else {
                    $restriction = 'WITHOUT_RESTRICTION';
                }

                JournalItem::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $item['account_id'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'restriction_type' => $restriction,
                ]);
            }
        });

        return redirect()->route('journals.index')->with('success', 'Entri transaksi keuangan / jurnal umum berhasil disimpan.');
    }

    protected function generateVoucherNumber(string $entryDate): string
    {
        $date = Carbon::parse($entryDate);
        $yearMonth = $date->format('Ym');
        $count = JournalEntry::whereBetween('entry_date', [$date->copy()->startOfMonth()->toDateString(), $date->copy()->endOfMonth()->toDateString()])
            ->count() + 1;

        do {
            $voucher = sprintf('JV/%s/%04d', $yearMonth, $count);
            $count++;
        } while (JournalEntry::where('voucher_number', $voucher)->exists());

        return $voucher;
    }

    public function ledger(Request $request)
    {
        $upz      = $this->getUpz();
        $accounts = Account::active()->orderBy('code')->get();

        $period = $request->input('period');
        if (! in_array($period, ['all', 'range'], true)) {
            $period = ($request->filled('start_date') || $request->filled('end_date')) ? 'range' : 'all';
        }

        $selectedAccount = $request->filled('account_id')
            ? Account::findOrFail($request->account_id)
            : null;

        $query = JournalItem::with(['account', 'journalEntry'])
            ->whereHas('journalEntry', function ($q) use ($request, $upz, $period) {
                $q->where('upz_profile_id', $upz->id);

                if ($period === 'range') {
                    if ($request->filled('start_date')) {
                        $q->whereDate('entry_date', '>=', $request->start_date);
                    }
                    if ($request->filled('end_date')) {
                        $q->whereDate('entry_date', '<=', $request->end_date);
                    }
                }
            });

        if ($selectedAccount) {
            $query->where('account_id', $selectedAccount->id);
        }

        $items = $query->get()
            ->sortBy(fn ($item) => sprintf(
                '%s-%010d',
                $item->journalEntry->entry_date->format('Y-m-d'),
                $item->id
            ))
            ->values();

        $totalDebit  = (float) $items->sum('debit');
        $totalCredit = (float) $items->sum('credit');

        $closingBalance = $selectedAccount
            ? (float) $items->sum(fn ($item) => strtoupper($selectedAccount->normal_balance ?? '') === 'DEBIT'
                ? ((float) $item->debit - (float) $item->credit)
                : ((float) $item->credit - (float) $item->debit))
            : null;

        return view('accounting.journals.ledger', compact(
            'accounts',
            'selectedAccount',
            'items',
            'period',
            'totalDebit',
            'totalCredit',
            'closingBalance'
        ));
    }

    public function trialBalance(Request $request)
    {
        $upz      = $this->getUpz();
        $asOfDate = $request->input('as_of_date', now()->toDateString());
        $accounts = Account::active()->orderBy('code')->get();

        $rows        = [];
        $grandDebit  = 0;
        $grandCredit = 0;

        foreach ($accounts as $account) {
            $balance = $account->getBalanceBetween(null, $asOfDate, $upz->id);
            if ($balance == 0) {
                continue;
            }

            $isNormalDebit = strtoupper($account->normal_balance ?? '') === 'DEBIT';
            if ($isNormalDebit) {
                $debit  = $balance >= 0 ? $balance : 0;
                $credit = $balance < 0 ? abs($balance) : 0;
            } else {
                $credit = $balance >= 0 ? $balance : 0;
                $debit  = $balance < 0 ? abs($balance) : 0;
            }

            $grandDebit  += $debit;
            $grandCredit += $credit;

            $rows[] = [
                'account' => $account,
                'debit'   => $debit,
                'credit'  => $credit,
            ];
        }

        return view('accounting.journals.trial-balance', compact('rows', 'grandDebit', 'grandCredit', 'asOfDate'));
    }
}
