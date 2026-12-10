@extends('layouts.app')

@section('title', 'Jurnal Umum')

@section('content')
@php
    $printSubtitle = 'Seluruh entri jurnal';
    if (request()->filled('start_date') || request()->filled('end_date')) {
        $printFrom = request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : 'Awal';
        $printTo   = request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : 'Sekarang';
        $printSubtitle = 'Periode ' . $printFrom . ' s.d. ' . $printTo;
    }
@endphp
@include('partials.print-header', ['printTitle' => 'Jurnal Umum', 'printSubtitle' => $printSubtitle])
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="no-print">
            <h1 class="text-xl font-bold text-slate-900">Jurnal Umum</h1>
            <p class="text-xs text-slate-500">Pencatatan berpasangan transaksi penerimaan, penyaluran, dan setoran BAZNAS.</p>
        </div>
        <div class="flex items-center space-x-2 no-print">
            <button type="button" onclick="window.print()" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold px-3 py-2 rounded-xl transition flex items-center gap-1.5">
                <i class="fa-solid fa-print"></i>
                <span>Cetak</span>
            </button>
            <a href="{{ route('journals.create') }}" class="clay-btn-sky text-xs font-semibold px-3 py-2 rounded-xl flex items-center gap-1.5 shadow-xs">
                <i class="fa-solid fa-plus text-[11px]"></i>
                <span>Input Transaksi Keuangan</span>
            </a>
            <a href="{{ route('journals.ledger') }}" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-semibold px-3 py-2 rounded-xl transition">
                <i class="fa-solid fa-table-list mr-1"></i> Buku Besar
            </a>
            <a href="{{ route('journals.trial-balance') }}" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs font-semibold px-3 py-2 rounded-xl transition">
                <i class="fa-solid fa-scale-balanced mr-1"></i> Neraca Saldo
            </a>
        </div>
    </div>

    <!-- Summary Box -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <span class="text-xs font-semibold text-slate-500 uppercase">Total Akumulasi Debit</span>
            <div class="text-xl font-bold text-slate-900 mt-1">Rp {{ number_format($totalDebit, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <span class="text-xs font-semibold text-slate-500 uppercase">Total Akumulasi Kredit</span>
            <div class="text-xl font-bold text-slate-900 mt-1">Rp {{ number_format($totalCredit, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Journal Table -->
    <div class="space-y-4">
        @forelse($entries as $entry)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-3.5 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <div class="flex items-center space-x-3">
                    <span class="font-mono font-bold text-slate-900 bg-white border border-slate-300 px-2 py-0.5 rounded shadow-2xs">
                        {{ $entry->entry_number }}
                    </span>
                    <span class="text-slate-500">{{ $entry->entry_date->format('d/m/Y') }}</span>
                    <span class="font-semibold text-slate-700">{{ $entry->memo }}</span>
                </div>
                <div class="flex items-center space-x-2">
                    @if($entry->isBalanced())
                    <span class="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded-full">
                        <i class="fa-solid fa-check"></i> Seimbang
                    </span>
                    @else
                    <span class="text-[10px] bg-rose-100 text-rose-800 font-bold px-2 py-0.5 rounded-full">
                        Tidak Seimbang
                    </span>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-xl shadow-2xs"><table class="w-full text-xs text-left">
                <thead class="bg-slate-100/50 text-slate-500 uppercase tracking-wider text-[10px] border-b border-slate-200">
                    <tr>
                        <th class="p-2.5">Kode</th>
                        <th class="p-2.5">Nama Akun</th>
                        <th class="p-2.5">Klasifikasi ISAK 35</th>
                        <th class="p-2.5">Keterangan Baris</th>
                        <th class="p-2.5 text-right">Debit (Rp)</th>
                        <th class="p-2.5 text-right">Kredit (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @foreach($entry->items as $item)
                    <tr class="hover:bg-slate-50/50">
                        <td class="p-2.5 font-mono text-slate-900 font-medium">{{ $item->account->code }}</td>
                        <td class="p-2.5 font-semibold {{ $item->credit > 0 ? 'pl-6 text-slate-600' : 'text-slate-900' }}">
                            {{ $item->account->name }}
                        </td>
                        <td class="p-2.5">
                            <span class="text-[10px] px-2 py-0.5 rounded-full {{ in_array(strtoupper((string)$item->restriction_type), ['WITH_RESTRICTION', 'DENGAN_PEMBATASAN']) ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                {{ $item->account->classification_label }}
                            </span>
                        </td>
                        <td class="p-2.5 text-slate-500 text-[11px]">{{ $item->memo }}</td>
                        <td class="p-2.5 text-right font-mono font-medium">{{ $item->debit > 0 ? number_format($item->debit, 0, ',', '.') : '-' }}</td>
                        <td class="p-2.5 text-right font-mono font-medium">{{ $item->credit > 0 ? number_format($item->credit, 0, ',', '.') : '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>
        @empty
        <div class="bg-white p-8 rounded-xl border border-slate-200 text-center text-slate-400 text-xs">
            Belum ada entri jurnal akuntansi.
        </div>
        @endforelse
    </div>

    @if($entries->hasPages())
    <div class="p-4 bg-white rounded-xl border border-slate-200 no-print">
        {{ $entries->links() }}
    </div>
    @endif
</div>
@endsection