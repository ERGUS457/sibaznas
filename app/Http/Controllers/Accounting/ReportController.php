<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Upz\BaznasRemittance;
use App\Models\Upz\UpzProfile;
use App\Models\Upz\ZisCollection;
use App\Models\Upz\ZisDistribution;
use App\Services\Accounting\Isak35ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected Isak35ReportService $reportService;

    public function __construct(Isak35ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    protected function getUpz(): UpzProfile
    {
        $user = auth()->user();
        return $user?->upzProfile ?? UpzProfile::firstOrFail();
    }

    /**
     * 1. Laporan Posisi Keuangan - DE ISAK 35 Format A
     */
    public function financialPosition(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->toDateString());
        $upz = $this->getUpz();
        $report = $this->reportService->getStatementOfFinancialPosition($asOfDate, $upz->id);

        return view('reports.financial-position', compact('report', 'upz', 'asOfDate'));
    }

    /**
     * 2. Laporan Penghasilan Komprehensif - DE ISAK 35 Format A
     */
    public function comprehensiveIncome(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfYear()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $upz = $this->getUpz();
        $report = $this->reportService->getStatementOfComprehensiveIncome($startDate, $endDate, $upz->id);

        return view('reports.comprehensive-income', compact('report', 'upz', 'startDate', 'endDate'));
    }

    /**
     * 3. Laporan Perubahan Aset Bersih - DE ISAK 35 Format A
     */
    public function netAssets(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfYear()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $upz = $this->getUpz();
        $report = $this->reportService->getStatementOfChangesInNetAssets($startDate, $endDate, $upz->id);

        return view('reports.net-assets', compact('report', 'upz', 'startDate', 'endDate'));
    }

    /**
     * 4. Laporan Arus Kas - DE ISAK 35
     */
    public function cashFlow(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfYear()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $upz = $this->getUpz();
        $report = $this->reportService->getStatementOfCashFlows($startDate, $endDate, $upz->id);

        return view('reports.cash-flow', compact('report', 'upz', 'startDate', 'endDate'));
    }

    /**
     * 5. Laporan Kepatuhan Tata Kerja UPZ BAZNAS (Perbaznas No. 2/2016)
     */
    public function perbaznasCompliance(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $upz = $this->getUpz();

        $collectionsByFund = ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)
            ->selectRaw('fund_type, COUNT(*) as total_tx, SUM(amount) as total_amount, SUM(amil_amount) as total_amil, SUM(net_fund_amount) as total_net')
            ->groupBy('fund_type')
            ->get();

        $distributionsByAsnaf = ZisDistribution::where('upz_profile_id', $upz->id)
            ->whereYear('distribution_date', $year)
            ->selectRaw('asnaf_category, COUNT(*) as total_tx, SUM(amount) as total_amount')
            ->groupBy('asnaf_category')
            ->get();

        $remittances = BaznasRemittance::where('upz_profile_id', $upz->id)
            ->where('period_year', $year)
            ->get();

        $grandTotalCollected = ZisCollection::where('upz_profile_id', $upz->id)->whereYear('transaction_date', $year)->sum('amount');
        $grandTotalAmil = ZisCollection::where('upz_profile_id', $upz->id)->whereYear('transaction_date', $year)->sum('amil_amount');
        $grandTotalDistributed = ZisDistribution::where('upz_profile_id', $upz->id)->whereYear('distribution_date', $year)->sum('amount');
        $grandTotalRemitted = BaznasRemittance::where('upz_profile_id', $upz->id)->where('period_year', $year)->whereIn('status', ['submitted', 'verified_by_baznas'])->sum('amount_remitted');

        $effectiveAmilPercentage = $grandTotalCollected > 0 ? ($grandTotalAmil / $grandTotalCollected) * 100 : 0;
        $complianceStatus = ($effectiveAmilPercentage <= 12.50) ? 'PATUH (COMPLIANT) Sesuai Perbaznas No. 2/2016' : 'PERINGATAN: Melebihi Batas Maksimum Amil 12.5%';

        return view('reports.perbaznas-compliance', compact(
            'upz',
            'year',
            'collectionsByFund',
            'distributionsByAsnaf',
            'remittances',
            'grandTotalCollected',
            'grandTotalAmil',
            'grandTotalDistributed',
            'grandTotalRemitted',
            'effectiveAmilPercentage',
            'complianceStatus'
        ));
    }

    /**
     * Lampiran I Perbaznas 2/2016: Rencana Penerimaan
     * REVISI: penerimaan NET setelah potongan hak amil (net_fund_amount) agar sinkron
     * dengan Laporan Operasional (hak amil masuk ke amil, bukan ke mustahik).
     * QS At-Taubah:60, PSAK 109, Perbaznas 2/2016 — hanya zakat berhak amil 12.5%.
     */
    public function perbaznasLampiran1(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $upz = $this->getUpz();

        // Zakat Mal Perorangan = zakat_maal + muzakki.type individu (plus legacy zakat_mal_perorangan)
        $zakatMalPerorangan = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)
            ->where(function ($q) {
                $q->where(function ($qq) { $qq->where('fund_type', 'zakat_maal')->whereHas('muzakki', fn($m) => $m->where('type', 'individu')); })
                  ->orWhere('fund_type', 'zakat_mal_perorangan');
            })
            ->sum('net_fund_amount');

        $zakatMalBadan = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)
            ->where(function ($q) {
                $q->where(function ($qq) { $qq->where('fund_type', 'zakat_maal')->whereHas('muzakki', fn($m) => $m->where('type', 'badan')); })
                  ->orWhere('fund_type', 'zakat_mal_badan');
            })
            ->sum('net_fund_amount');

        // Fallback: jika split individu/badan belum terdeteksi (mis. muzakki type null) — total zakat_maal net masuk perorangan agar tidak hilang
        $totalZakatMaalNet = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)->where('fund_type', 'zakat_maal')->sum('net_fund_amount');
        if (($zakatMalPerorangan + $zakatMalBadan) == 0 && $totalZakatMaalNet > 0) {
            $zakatMalPerorangan = $totalZakatMaalNet;
        } elseif ($totalZakatMaalNet > 0 && abs(($zakatMalPerorangan + $zakatMalBadan) - $totalZakatMaalNet) > 0.01) {
            $zakatMalPerorangan += $totalZakatMaalNet - ($zakatMalPerorangan + $zakatMalBadan);
        }

        $zakatFitrah = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)->where('fund_type', 'zakat_fitrah')->sum('net_fund_amount');

        $totalZakat = $zakatMalPerorangan + $zakatMalBadan + $zakatFitrah;

        // Infak/sedekah = infak_terikat + infak_tidak_terikat + legacy infak_sedekah — pakai net_fund_amount (sinkron: infak hak amil 0)
        $infakSedekah = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)
            ->whereIn('fund_type', ['infak_terikat', 'infak_tidak_terikat', 'infak_sedekah'])
            ->sum('net_fund_amount');

        // DSKL = dskl + fidyah_kafarat
        $dskl = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)
            ->whereIn('fund_type', ['dskl', 'fidyah_kafarat'])
            ->sum('net_fund_amount');

        $totalPenerimaan = $totalZakat + $infakSedekah + $dskl;

        // Untuk info sinkronisasi (kirim ke view, tidak merusak variabel lama)
        $totalZakatGross = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)->whereIn('fund_type', ['zakat_maal','zakat_mal_perorangan','zakat_mal_badan','zakat_fitrah'])->sum('amount');
        $totalAmilPotongan = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)->whereIn('fund_type', ['zakat_maal','zakat_mal_perorangan','zakat_mal_badan','zakat_fitrah'])->sum('amil_amount');

        return view('reports.perbaznas.lampiran1', compact(
            'upz', 'year', 'zakatMalPerorangan', 'zakatMalBadan', 'zakatFitrah', 'totalZakat', 'infakSedekah', 'dskl', 'totalPenerimaan',
            'totalZakatGross', 'totalAmilPotongan'
        ));
    }

    /**
     * Lampiran II Perbaznas 2/2016: Pendistribusian Berdasarkan Asnaf
     */
    public function perbaznasLampiran2(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $upz = $this->getUpz();

        $asnafs = ['fakir', 'miskin', 'amil', 'mualaf', 'riqab', 'gharimin', 'fisabilillah', 'ibnu_sabil'];
        $distData = [];

        foreach ($asnafs as $asnaf) {
            $distData[$asnaf] = [
                'zakat' => (float) ZisDistribution::where('upz_profile_id', $upz->id)->whereYear('distribution_date', $year)->where('asnaf_category', $asnaf)->where('fund_type', 'ilike', '%zakat%')->sum('amount'),
                'infak' => (float) ZisDistribution::where('upz_profile_id', $upz->id)->whereYear('distribution_date', $year)->where('asnaf_category', $asnaf)->whereIn('fund_type', ['infak_sedekah', 'infak_terikat', 'infak_tidak_terikat'])->sum('amount'),
                'dskl' => (float) ZisDistribution::where('upz_profile_id', $upz->id)->whereYear('distribution_date', $year)->where('asnaf_category', $asnaf)->whereIn('fund_type', ['dskl', 'fidyah_kafarat'])->sum('amount'),
            ];
            // If fund_type not specified strictly on legacy records, default to zakat
            $totalAsnaf = (float) ZisDistribution::where('upz_profile_id', $upz->id)->whereYear('distribution_date', $year)->where('asnaf_category', $asnaf)->sum('amount');
            if ($distData[$asnaf]['zakat'] == 0 && $distData[$asnaf]['infak'] == 0 && $distData[$asnaf]['dskl'] == 0 && $totalAsnaf > 0) {
                $distData[$asnaf]['zakat'] = $totalAsnaf;
            }
        }

        // Sinkronisasi: baris ASNAF AMIL = hak amil dari koleksi (QS At-Taubah:60, PSAK 109)
        // — hanya zakat (maal/fitrah) berhak 12.5%; infak/DSKL = 0% (100% untuk mustahik)
        $amilZakatDariKoleksi = (float) ZisCollection::where('upz_profile_id', $upz->id)
            ->whereYear('transaction_date', $year)
            ->whereIn('fund_type', ['zakat_maal','zakat_mal_perorangan','zakat_mal_badan','zakat_fitrah'])
            ->sum('amil_amount');
        // Tambahkan ke baris AMIL kolom ZAKAT — jika sudah ada distribusi manual ke amil, jumlahkan agar tidak hilang.
        $distData['amil']['zakat'] = ($distData['amil']['zakat'] ?? 0) + $amilZakatDariKoleksi;
        // Pastikan infak/dskl di baris amil tetap 0 (syariah) — tidak ditambah hak amil

        $totalZakat = array_sum(array_column($distData, 'zakat'));
        $totalInfak = array_sum(array_column($distData, 'infak'));
        $totalDskl = array_sum(array_column($distData, 'dskl'));
        $grandTotal = $totalZakat + $totalInfak + $totalDskl;

        return view('reports.perbaznas.lampiran2', compact('upz', 'year', 'distData', 'totalZakat', 'totalInfak', 'totalDskl', 'grandTotal'));
    }

    /**
     * Lampiran III Perbaznas 2/2016: Pendistribusian Berdasarkan Program
     */
    public function perbaznasLampiran3(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $upz = $this->getUpz();

        $programKeywords = [
            'pendidikan'      => ['pendidikan', 'beasiswa', 'sekolah'],
            'kesehatan'       => ['kesehatan', 'pengobatan', 'medis'],
            'kemanusiaan'     => ['kemanusiaan', 'sembako', 'bencana', 'sosial'],
            'ekonomi'         => ['ekonomi', 'modal', 'usaha', 'umkm'],
            'dakwah_advokasi' => ['dakwah', 'advokasi', 'dakwah_advokasi'],
        ];
        $progData = [];

        foreach ($programKeywords as $prog => $keywords) {
            $matchProgram = function ($q) use ($keywords) {
                $q->where(function ($sub) use ($keywords) {
                    foreach ($keywords as $kw) {
                        $sub->orWhere('program_name', 'ilike', "%{$kw}%");
                    }
                });
            };
            $base = fn() => ZisDistribution::where('upz_profile_id', $upz->id)
                ->whereYear('distribution_date', $year)
                ->tap($matchProgram);

            $progData[$prog] = [
                'zakat' => (float) $base()->where('fund_type', 'ilike', '%zakat%')->sum('amount'),
                'infak' => (float) $base()->whereIn('fund_type', ['infak_sedekah', 'infak_terikat', 'infak_tidak_terikat'])->sum('amount'),
                'dskl'  => (float) $base()->whereIn('fund_type', ['dskl', 'fidyah_kafarat'])->sum('amount'),
            ];
            $totalProg = (float) $base()->sum('amount');
            if ($progData[$prog]['zakat'] == 0 && $progData[$prog]['infak'] == 0 && $progData[$prog]['dskl'] == 0 && $totalProg > 0) {
                $progData[$prog]['zakat'] = $totalProg;
            }
        }

        $totalZakat = array_sum(array_column($progData, 'zakat'));
        $totalInfak = array_sum(array_column($progData, 'infak'));
        $totalDskl = array_sum(array_column($progData, 'dskl'));
        $grandTotal = $totalZakat + $totalInfak + $totalDskl;

        return view('reports.perbaznas.lampiran3', compact('upz', 'year', 'progData', 'totalZakat', 'totalInfak', 'totalDskl', 'grandTotal'));
    }

    /**
     * Lampiran V Perbaznas 2/2016: Penerimaan dan Penggunaan Dana Operasional
     */
    public function perbaznasLampiran5(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $upz = $this->getUpz();

        // Hanya zakat (maal & fitrah) berhak amil 12.5% — infak/dskl tdk masuk operasional (PSAK 109, QS At-Taubah:60)
        $amilFromZakat = (float) ZisCollection::where('upz_profile_id', $upz->id)->whereYear('transaction_date', $year)->whereIn('fund_type', ['zakat_maal','zakat_mal_perorangan','zakat_mal_badan','zakat_fitrah'])->sum('amil_amount');
        $institutionalGrant = 0.0;
        $totalPenerimaanOperasional = $amilFromZakat + $institutionalGrant;

        // Operating expenses from journal (match actual COA codes in ChartOfAccountsSeeder + legacy 5.1.xx)
        $employeeExpenses = (float) \App\Models\Accounting\JournalItem::whereHas('account', fn($q) => $q->whereIn('code', ['5-1200', '5-2100'])->orWhere('code', 'ilike', '5.1.01%'))
            ->whereHas('journalEntry', fn($q) => $q->where('upz_profile_id', $upz->id)->whereYear('entry_date', $year))
            ->sum('debit');
        $adminExpenses = (float) \App\Models\Accounting\JournalItem::whereHas('account', fn($q) => $q->whereIn('code', ['5-1300', '5-2200', '5-2300', '5-2500', '5-2600', '5-2800'])->orWhere('code', 'ilike', '5.1.02%'))
            ->whereHas('journalEntry', fn($q) => $q->where('upz_profile_id', $upz->id)->whereYear('entry_date', $year))
            ->sum('debit');
        $depreciationExpenses = (float) \App\Models\Accounting\JournalItem::whereHas('account', fn($q) => $q->whereIn('code', ['5-2400', '5-2700'])->orWhere('code', 'ilike', '5.1.03%'))
            ->whereHas('journalEntry', fn($q) => $q->where('upz_profile_id', $upz->id)->whereYear('entry_date', $year))
            ->sum('debit');

        $totalPenggunaanOperasional = $employeeExpenses + $adminExpenses + $depreciationExpenses;

        return view('reports.perbaznas.lampiran5', compact(
            'upz', 'year', 'amilFromZakat', 'institutionalGrant', 'totalPenerimaanOperasional',
            'employeeExpenses', 'adminExpenses', 'depreciationExpenses', 'totalPenggunaanOperasional'
        ));
    }

    /**
     * Lampiran VII Perbaznas 2/2016: Laporan Pendistribusian dan Pendayagunaan Dana
     */
    public function perbaznasLampiran7(Request $request)
    {
        $month = $request->input('month', Carbon::now()->month);
        $year = $request->input('year', Carbon::now()->year);
        $upz = $this->getUpz();

        $distributions = ZisDistribution::with('mustahiq')
            ->where('upz_profile_id', $upz->id)
            ->whereYear('distribution_date', $year)
            ->when($month, fn($q) => $q->whereMonth('distribution_date', $month))
            ->orderBy('distribution_date')
            ->get();

        $totalDana = $distributions->sum('amount');

        return view('reports.perbaznas.lampiran7', compact('upz', 'month', 'year', 'distributions', 'totalDana'));
    }
}
