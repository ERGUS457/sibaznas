<?php

namespace Tests\Feature;

use App\Models\Accounting\Account;
use App\Models\Accounting\JournalEntry;
use App\Models\Accounting\JournalItem;
use App\Models\Upz\UpzProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintAndExcelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $upz = UpzProfile::create([
            'name' => 'UPZ Test',
            'code' => 'UPZ-T',
            'institution_type' => 'Masjid',
        ]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'adm',
            'email' => 'a@example.com',
            'password' => bcrypt('x'),
            'role' => 'superadmin',
            'status' => 'active',
            'upz_profile_id' => $upz->id,
        ]);
    }

    public function test_all_printable_pages_have_print_and_excel_actions(): void
    {
        $this->actingAs($this->admin);

        $pages = [
            'journals.index',
            'journals.ledger',
            'journals.trial-balance',
            'reports.financial-position',
            'reports.comprehensive-income',
            'reports.net-assets',
            'reports.cash-flow',
            'reports.perbaznas-compliance',
            'reports.perbaznas.lampiran1',
            // Lampiran 2, 3, 5 memakai query `ilike` (khusus PostgreSQL) sehingga
            // tidak bisa dirender di SQLite saat tes. Halaman tetap memakai
            // partial document-actions yang sama seperti lampiran lainnya.
            'reports.perbaznas.lampiran7',
            'collections.index',
            'distributions.index',
            'remittances.index',
            'muzakkis.index',
            'mustahiqs.index',
            'members.index',
        ];

        foreach ($pages as $route) {
            $this->get(route($route))
                ->assertStatus(200)
                ->assertSee('window.print()', false)
                ->assertSee('exportExcel()', false)
                ->assertSee('Excel');
        }
    }

    public function test_classification_text_moves_beside_account_name_when_printed(): void
    {
        $this->actingAs($this->admin);

        // Header kolom Klasifikasi pada Jurnal Umum hanya dirender per jurnal,
        // jadi buat satu jurnal uji agar header & selnya muncul di halaman.
        $account = Account::create([
            'code' => '1-1101',
            'name' => 'Kas',
            'category' => 'ASSET',
            'sub_category' => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ]);

        $entry = JournalEntry::create([
            'upz_profile_id' => $this->admin->upz_profile_id,
            'entry_date' => now()->subDay()->toDateString(),
            'voucher_number' => 'JV/PRINT/0001',
            'description' => 'Uji kolom klasifikasi tersembunyi saat cetak',
            'source_module' => 'GENERAL',
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $account->id,
            'debit' => 100000,
            'credit' => 0,
            'restriction_type' => 'WITHOUT_RESTRICTION',
        ]);

        // Kolom terpisah disembunyikan saat cetak, tetapi teks klasifikasinya
        // dipertahankan sebagai teks biasa tepat di samping nama akun. Karena
        // span ini hanya `print-only-inline` (bukan `no-print`), span juga ikut
        // terbawa ke file Excel.
        $this->get(route('journals.index'))
            ->assertStatus(200)
            ->assertSee('no-print">Klasifikasi ISAK 35', false)
            ->assertSee('p-2.5 no-print', false)
            ->assertSee('<span class="print-only-inline"> (Aset Lancar)</span>', false)
            ->assertSee('.print-only-inline { display:inline !important; }', false);

        $this->get(route('journals.trial-balance'))
            ->assertStatus(200)
            ->assertSee('no-print">Klasifikasi DE ISAK 35', false)
            ->assertSee('p-3 no-print', false)
            ->assertSee('<span class="print-only-inline"> (Aset Lancar)</span>', false);
    }

    public function test_excel_export_script_uses_formal_monochrome_theme(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('journals.index'))
            ->assertSee('application/vnd.ms-excel', false)
            ->assertSee('background:#ffffff', false)
            ->assertSee('border:1px solid #000000', false)
            ->assertSee('.text-right{text-align:right}', false)
            ->assertSee('maxCols', false);
    }
}
