@php
    $printOrgName = optional(auth()->user()->upzProfile)->name ?: 'SILVER-ZIS';
@endphp
<div class="print-only" style="text-align:center; color:#000; margin-bottom:10px;">
    <div style="font-weight:700; text-transform:uppercase; letter-spacing:.06em; font-size:10pt;">{{ $printOrgName }}</div>
    <div style="font-weight:700; text-transform:uppercase; font-size:13pt; margin-top:2px;">{{ $printTitle }}</div>
    @if(!empty($printSubtitle))
    <div style="font-size:9pt;">{{ $printSubtitle }}</div>
    @endif
    <div style="font-size:8.5pt; font-style:italic;">(dalam rupiah)</div>
    <div style="font-size:8pt; text-align:right; margin-top:2px;">Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
    <hr style="border:0; border-top:1px solid #000; margin:6px 0 10px;">
</div>
