@extends('layouts.app')

@section('title', 'Kelola Akun')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Kelola Akun</h1>
            <p class="text-xs text-slate-500">Daftar akun (Chart of Accounts) yang dipakai pada jurnal umum, buku besar, neraca saldo, dan seluruh laporan DE ISAK 35.</p>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('accounts.create') }}" class="clay-btn-sky text-xs font-semibold px-3 py-2 rounded-xl flex items-center gap-1.5 shadow-xs">
                <i class="fa-solid fa-plus text-[11px]"></i>
                <span>Tambah Akun</span>
            </a>
            <a href="{{ route('journals.index') }}" class="bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold px-3 py-2 rounded-xl transition">
                <i class="fa-solid fa-book-journal-whills mr-1"></i> Jurnal Umum
            </a>
        </div>
    </div>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('accounts.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Akun</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Kode atau nama akun..."
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-400">
            </div>
            <div class="sm:w-56">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Kategori</label>
                <select name="category" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-400">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $value => $label)
                    <option value="{{ $value }}" {{ ($filters['category'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="clay-btn-white text-xs font-semibold px-3.5 py-2 rounded-xl flex items-center gap-1.5 text-slate-700">
                    <i class="fa-solid fa-magnifying-glass text-[11px]"></i> Filter
                </button>
                @if(!empty($filters['q']) || !empty($filters['category']))
                <a href="{{ route('accounts.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 px-2 py-2">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200 uppercase tracking-wider">
                    <tr>
                        <th class="p-3">Kode</th>
                        <th class="p-3">Nama Akun</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">Sub Kategori</th>
                        <th class="p-3 text-center">Saldo Normal</th>
                        <th class="p-3">Klasifikasi Laporan</th>
                        <th class="p-3 text-center">Jurnal</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($accounts as $account)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="p-3 font-mono font-medium text-slate-900 whitespace-nowrap">{{ $account->code }}</td>
                        <td class="p-3 font-semibold text-slate-800">{{ $account->name }}</td>
                        <td class="p-3">{{ $categories[$account->category] ?? $account->category }}</td>
                        <td class="p-3 text-slate-500">{{ $subCategories[$account->sub_category] ?? $account->sub_category }}</td>
                        <td class="p-3 text-center">
                            <span class="inline-block text-[10px] px-2 py-0.5 rounded-full border {{ $account->normal_balance === 'DEBIT' ? 'bg-sky-50 text-sky-800 border-sky-200' : 'bg-violet-50 text-violet-800 border-violet-200' }}">
                                {{ $account->normal_balance === 'DEBIT' ? 'Debit' : 'Kredit' }}
                            </span>
                        </td>
                        <td class="p-3">
                            <span class="inline-block text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                                {{ $account->classification_label }}
                            </span>
                        </td>
                        <td class="p-3 text-center font-mono">{{ $account->journal_items_count }}</td>
                        <td class="p-3">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('accounts.edit', $account) }}" class="bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg transition" title="Edit akun">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>
                                <form method="POST" action="{{ route('accounts.destroy', $account) }}"
                                      data-confirm="{{ 'Akun ' . $account->code . ' - ' . $account->name . ' akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.' }}"
                                      data-confirm-title="Hapus akun?"
                                      data-confirm-button="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg transition" title="Hapus akun">
                                        <i class="fa-solid fa-trash-can"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-8 text-center text-slate-400">Belum ada akun yang cocok dengan filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-[11px] text-slate-500">
        <i class="fa-solid fa-circle-info text-slate-400 mr-1"></i>
        Akun yang sudah dipakai pada jurnal tidak dapat dihapus. Perubahan nama/kode akun langsung terlihat di buku besar, neraca saldo, dan laporan.
    </p>
</div>
@endsection
