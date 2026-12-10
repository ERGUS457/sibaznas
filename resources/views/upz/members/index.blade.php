@extends('layouts.app')

@section('title', 'Kelola Anggota')

@section('content')
@php
    $printSubtitle = request('search')
        ? 'Pencarian: ' . request('search')
        : 'Seluruh data anggota kepengurusan organisasi';
@endphp
@include('partials.print-header', ['printTitle' => 'Kelola Anggota', 'printSubtitle' => $printSubtitle])
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="no-print">
            <h1 class="text-xl font-bold text-slate-900">Kelola Anggota</h1>
            <p class="text-xs text-slate-500">Daftar pengurus dan anggota organisasi beserta jabatan dan masa jabatannya.</p>
        </div>
        <div class="flex items-center space-x-2 no-print">
            @include('partials.document-actions', ['variant' => 'sm', 'printLabel' => 'Cetak'])
            <a href="{{ route('members.create') }}" class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3 py-2 rounded-xl transition shadow-xs">
                <i class="fa-solid fa-user-plus text-[11px]"></i>
                <span>Tambah Anggota</span>
            </a>
        </div>
    </div>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm no-print">
        <form method="GET" action="{{ route('members.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Anggota</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama, jabatan, atau no. HP..."
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">
            </div>
            <div class="sm:w-56">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold px-3.5 py-2 rounded-xl flex items-center gap-1.5">
                    <i class="fa-solid fa-magnifying-glass text-[11px]"></i> Filter
                </button>
                @if(request('search') || request('status'))
                <a href="{{ route('members.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 px-2 py-2">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200 uppercase tracking-wider">
                    <tr>
                        <th class="p-3">Nama Anggota</th>
                        <th class="p-3">Jabatan</th>
                        <th class="p-3">Kontak</th>
                        <th class="p-3">Masa Jabatan</th>
                        <th class="p-3 text-center">Status</th>
                        <th class="p-3 text-right no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($members as $member)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="p-3 font-bold text-slate-900">{{ $member->name }}</td>
                        <td class="p-3">{{ $member->position }}</td>
                        <td class="p-3 text-slate-500">
                            <div>{{ $member->phone ?? '-' }}</div>
                            <div class="text-[11px] text-slate-400">{{ $member->email ?? '' }}</div>
                        </td>
                        <td class="p-3 whitespace-nowrap">
                            @if($member->start_date || $member->end_date)
                                {{ $member->start_date?->format('d/m/Y') ?? '-' }} s/d {{ $member->end_date?->format('d/m/Y') ?? 'sekarang' }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="p-3 text-center">
                            @if($member->status_label === 'Aktif')
                                <span class="inline-block text-[10px] px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">Aktif</span>
                            @elseif($member->status_label === 'Selesai')
                                <span class="inline-block text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-semibold">Selesai</span>
                            @else
                                <span class="inline-block text-[10px] px-2 py-0.5 rounded-full bg-rose-50 text-rose-800 border border-rose-200 font-semibold">Nonaktif</span>
                            @endif
                        </td>
                        <td class="p-3 no-print">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('members.edit', $member) }}" class="bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg transition" title="Edit anggota">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>
                                <form method="POST" action="{{ route('members.destroy', $member) }}"
                                      data-confirm="{{ 'Anggota ' . $member->name . ' akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.' }}"
                                      data-confirm-title="Hapus anggota?"
                                      data-confirm-button="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg transition" title="Hapus anggota">
                                        <i class="fa-solid fa-trash-can"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center text-slate-400">Belum ada data anggota yang cocok dengan filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($members->hasPages())
        <div class="p-4 border-t border-slate-200 no-print">
            {{ $members->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
