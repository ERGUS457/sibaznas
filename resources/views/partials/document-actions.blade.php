@php
    $variant = $variant ?? 'sm';
    $printLabel = $printLabel ?? 'Cetak';
    $buttonClass = $variant === 'report'
        ? 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-medium text-xs px-3 py-2.5 sm:py-1.5 rounded shadow flex items-center justify-center gap-1.5 w-full sm:w-auto whitespace-nowrap'
        : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold px-3 py-2 rounded-xl transition flex items-center gap-1.5';
@endphp
<button type="button" onclick="window.print()" class="{{ $buttonClass }}">
    <i class="fa-solid fa-print"></i>
    <span>{{ $printLabel }}</span>
</button>
<button type="button" onclick="exportExcel()" class="{{ $buttonClass }}" title="Unduh data sebagai Excel (.xls)">
    <i class="fa-solid fa-file-excel"></i>
    <span>Excel</span>
</button>
