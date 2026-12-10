@extends('layouts.app')

@section('title', 'Buku Besar')

@section('content')
@php
    $periodLabel = 'Semua Tanggal';
    if ($period === 'range') {
        $fromLabel = request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : 'Awal';
        $toLabel   = request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : 'Sekarang';
        $periodLabel = $fromLabel . ' &ndash; ' . $toLabel;
    }
    $printSubtitle = ($selectedAccount
            ? 'Akun ' . $selectedAccount->code . ' - ' . $selectedAccount->name
            : 'Semua Akun')
        . ' • Periode ' . str_replace('&ndash;', '-', $periodLabel);
@endphp
@include('partials.print-header', ['printTitle' => 'Buku Besar', 'printSubtitle' => $printSubtitle])
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="no-print">
            <h1 class="text-xl font-bold text-slate-900">Buku Besar</h1>
            <p class="text-xs text-slate-500">Mutasi dan saldo historis per akun Bagan Akun Standar (COA) DE ISAK 35.</p>
        </div>
        <div class="flex items-center gap-2 no-print">
            <button type="button" onclick="window.print()" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold px-3 py-2 rounded-xl transition flex items-center gap-1.5">
                <i class="fa-solid fa-print"></i>
                <span>Cetak</span>
            </button>
            <a href="{{ route('accounts.index') }}" class="bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 text-xs font-semibold px-3 py-2 rounded-xl transition">
                <i class="fa-solid fa-list-ul mr-1"></i> Kelola Akun
            </a>
            <a href="{{ route('journals.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                &larr; Jurnal Umum
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <form method="GET" action="{{ route('journals.ledger') }}" x-data="{ period: '{{ $period }}' }" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end text-xs">
            <div class="md:col-span-2">
                <label class="block font-bold text-slate-700 uppercase mb-1">Akun</label>
                <select name="account_id" class="w-full border border-slate-300 rounded-lg p-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none font-medium">
                    <option value="">Semua Akun</option>
                    @foreach($accounts as $acc)
                    <option value="{{ $acc->id }}" {{ (string) request('account_id') === (string) $acc->id ? 'selected' : '' }}>
                        {{ $acc->code }} - {{ $acc->name }} ({{ $acc->classification_label }})
                    </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Periode</label>
                <select name="period" x-model="period" class="w-full border border-slate-300 rounded-lg p-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none font-medium">
                    <option value="all">Semua Tanggal</option>
                    <option value="range">Rentang Tanggal</option>
                </select>
            </div>
            <div x-show="period === 'range'" x-cloak>
                <label class="block font-bold text-slate-700 uppercase mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full border border-slate-300 rounded-lg p-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>
            <div x-show="period === 'range'" x-cloak>
                <label class="block font-bold text-slate-700 uppercase mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full border border-slate-300 rounded-lg p-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>
            <div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold p-2 rounded-lg transition">
                    Tampilkan
                </button>
            </div>
        </form>
    </div>

    <!-- Ledger Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                {{ $selectedAccount ? 'Akun' : 'Cakupan' }}
            </span>
            <div class="text-sm font-bold text-slate-900 mt-1">
                @if($selectedAccount)
                    {{ $selectedAccount->code }} &mdash; {{ $selectedAccount->name }}
                @else
                    Semua Akun
                @endif
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5">
                {{ $selectedAccount ? $selectedAccount->classification_label : $accounts->count() . ' akun terdaftar' }}
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Periode</span>
            <div class="text-sm font-bold text-slate-900 mt-1">{!! $periodLabel !!}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $items->count() }} baris mutasi</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                {{ $selectedAccount ? 'Saldo Akun (periode ini)' : 'Total Mutasi' }}
            </span>
            @if($selectedAccount)
            <div class="text-lg font-bold font-mono text-indigo-900 mt-1">
                Rp {{ number_format($closingBalance ?? 0, 2, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5">
                Debit Rp {{ number_format($totalDebit, 0, ',', '.') }} &bull; Kredit Rp {{ number_format($totalCredit, 0, ',', '.') }}
            </div>
            @else
            <div class="text-sm font-bold font-mono text-slate-900 mt-1 space-y-0.5">
                <div>Debit: Rp {{ number_format($totalDebit, 2, ',', '.') }}</div>
                <div>Kredit: Rp {{ number_format($totalCredit, 2, ',', '.') }}</div>
            </div>
            @endif
        </div>
    </div>

    @if($selectedAccount)
    <!-- Single Account Ledger -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <div class="text-xs font-mono text-indigo-700 font-bold">{{ $selectedAccount->code }}</div>
                <h2 class="text-base font-bold text-slate-900">{{ $selectedAccount->name }}</h2>
                <span class="inline-block mt-1 text-[11px] px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200">
                    {{ $selectedAccount->classification_label }} &bull; Saldo Normal: {{ strtoupper($selectedAccount->normal_balance ?? '') === 'DEBIT' ? 'Debit' : 'Kredit' }}
                </span>
            </div>
            <div class="text-right">
                <span class="text-xs text-slate-500">Saldo Periode:</span>
                <div class="text-xl font-bold font-mono text-indigo-900">
                    Rp {{ number_format($closingBalance ?? 0, 2, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200 uppercase tracking-wider">
                    <tr>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Nomor Transaksi</th>
                        <th class="p-3">Keterangan Transaksi</th>
                        <th class="p-3 text-right">Debit (Rp)</th>
                        <th class="p-3 text-right">Kredit (Rp)</th>
                        <th class="p-3 text-right">Saldo Berjalan (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @php
                        $runningBalance = 0;
                    @endphp
                    @forelse($items as $row)
                    @php
                        $change = strtoupper($selectedAccount->normal_balance ?? '') === 'DEBIT' ? ($row->debit - $row->credit) : ($row->credit - $row->debit);
                        $runningBalance += $change;
                    @endphp
                    <tr class="hover:bg-slate-50 transition">
                        <td class="p-3 text-slate-500 whitespace-nowrap">{{ $row->journalEntry->entry_date->format('d/m/Y') }}</td>
                        <td class="p-3 font-mono font-bold text-slate-800 whitespace-nowrap">{{ $row->journalEntry->entry_number }}</td>
                        <td class="p-3">
                            <div class="font-medium text-slate-900">{{ $row->journalEntry->memo }}</div>
                            @if($row->memo)
                            <div class="text-[11px] text-slate-400">{{ $row->memo }}</div>
                            @endif
                        </td>
                        <td class="p-3 text-right font-mono font-medium">{{ $row->debit > 0 ? number_format($row->debit, 0, ',', '.') : '-' }}</td>
                        <td class="p-3 text-right font-mono font-medium">{{ $row->credit > 0 ? number_format($row->credit, 0, ',', '.') : '-' }}</td>
                        <td class="p-3 text-right font-mono font-bold text-indigo-900">
                            Rp {{ number_format($runningBalance, 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center text-slate-400">Tidak ada mutasi transaksi pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @else
    <!-- All Accounts Ledger -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Mutasi Buku Besar &mdash; Semua Akun</h2>
                <p class="text-[11px] text-slate-500">Seluruh baris jurnal dari semua akun pada periode {{ $periodLabel }}.</p>
            </div>
            <span class="text-[11px] px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200 w-fit">
                {{ $items->count() }} baris
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200 uppercase tracking-wider">
                    <tr>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Nomor Transaksi</th>
                        <th class="p-3">Akun</th>
                        <th class="p-3">Keterangan Transaksi</th>
                        <th class="p-3 text-right">Debit (Rp)</th>
                        <th class="p-3 text-right">Kredit (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($items as $row)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="p-3 text-slate-500 whitespace-nowrap">{{ $row->journalEntry->entry_date->format('d/m/Y') }}</td>
                        <td class="p-3 font-mono font-bold text-slate-800 whitespace-nowrap">{{ $row->journalEntry->entry_number }}</td>
                        <td class="p-3 whitespace-nowrap">
                            <span class="font-mono text-[11px] text-slate-500">{{ $row->account->code }}</span>
                            <div class="font-semibold text-slate-900">{{ $row->account->name }}</div>
                        </td>
                        <td class="p-3">
                            <div class="font-medium text-slate-900">{{ $row->journalEntry->memo }}</div>
                            @if($row->memo)
                            <div class="text-[11px] text-slate-400">{{ $row->memo }}</div>
                            @endif
                        </td>
                        <td class="p-3 text-right font-mono font-medium">{{ $row->debit > 0 ? number_format($row->debit, 0, ',', '.') : '-' }}</td>
                        <td class="p-3 text-right font-mono font-medium">{{ $row->credit > 0 ? number_format($row->credit, 0, ',', '.') : '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center text-slate-400">Tidak ada mutasi transaksi pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
                @if($items->isNotEmpty())
                <tfoot class="bg-slate-100 font-extrabold border-t-2 border-slate-300 text-slate-800">
                    <tr>
                        <td colspan="4" class="p-3 text-right uppercase">Total Mutasi:</td>
                        <td class="p-3 text-right font-mono text-emerald-800">{{ number_format($totalDebit, 2, ',', '.') }}</td>
                        <td class="p-3 text-right font-mono text-emerald-800">{{ number_format($totalCredit, 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
