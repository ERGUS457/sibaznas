<?php

namespace Tests\Feature;

use App\Models\Accounting\Account;
use App\Models\Accounting\JournalEntry;
use App\Models\Accounting\JournalItem;
use App\Models\User;
use App\Models\Upz\UpzProfile;
use App\Services\Accounting\Isak35ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected UpzProfile $upz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->upz = UpzProfile::create([
            'name'        => 'UPZ Test',
            'code'        => 'UPZ-TEST-01',
            'institution_type' => 'Masjid',
        ]);

        $this->admin = User::create([
            'name'            => 'Admin Test',
            'username'        => 'admin-test',
            'email'           => 'admin-test@example.com',
            'password'        => bcrypt('secret'),
            'role'            => 'superadmin',
            'status'          => 'active',
            'upz_profile_id'  => $this->upz->id,
        ]);
    }

    public function test_account_list_and_create_page_render(): void
    {
        $this->actingAs($this->admin)
            ->get(route('accounts.index'))
            ->assertStatus(200)
            ->assertSee('Kelola Akun')
            ->assertSee('AKUNTANSI NIRLABA')
            ->assertSee('Pembukuan &amp; Jurnal', false);

        $this->actingAs($this->admin)
            ->get(route('accounts.create'))
            ->assertStatus(200)
            ->assertSee('Tambah Akun');

        $this->actingAs($this->admin)
            ->get(route('dashboard.isak35'))
            ->assertStatus(200)
            ->assertSee('Kelola Akun');
    }

    public function test_account_can_be_created_and_is_available_in_journal_form(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('accounts.store'), [
            'code'           => '1-1999',
            'name'           => 'Kas Titipan Zakat',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ])->assertRedirect(route('accounts.index'));

        $this->assertDatabaseHas('accounts', ['code' => '1-1999', 'name' => 'Kas Titipan Zakat']);

        $this->get(route('journals.create'))
            ->assertStatus(200)
            ->assertSee('Kas Titipan Zakat');
    }

    public function test_invalid_category_combination_and_duplicate_code_are_rejected(): void
    {
        $this->actingAs($this->admin);

        Account::create([
            'code'           => '9-9999',
            'name'           => 'Akun Uji',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ]);

        $this->post(route('accounts.store'), [
            'code'           => '9-9999',
            'name'           => 'Duplikat',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ])->assertSessionHasErrors('code');

        $this->post(route('accounts.store'), [
            'code'           => '9-9998',
            'name'           => 'Sub Kategori Salah',
            'category'       => 'ASSET',
            'sub_category'   => 'NET_ASSET_RESTRICTED',
            'normal_balance' => 'DEBIT',
        ])->assertSessionHasErrors('sub_category');
    }

    public function test_new_account_flows_into_ledger_trial_balance_and_reports(): void
    {
        $this->actingAs($this->admin);

        $account = Account::create([
            'code'           => '1-1999',
            'name'           => 'Kas Titipan Zakat',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ]);

        $muzakki = Account::create([
            'code'           => '4-2100',
            'name'           => 'Pendapatan Zakat Maal',
            'category'       => 'REVENUE',
            'sub_category'   => 'NET_ASSET_RESTRICTED',
            'normal_balance' => 'CREDIT',
        ]);

        $entry = JournalEntry::create([
            'upz_profile_id' => $this->upz->id,
            'entry_date'     => now()->subDay()->toDateString(),
            'voucher_number' => 'JV/TEST/0001',
            'description'    => 'Uji akun baru',
            'source_module'  => 'GENERAL',
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id'       => $account->id,
            'debit'            => 150000,
            'credit'           => 0,
            'restriction_type' => 'WITH_RESTRICTION',
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id'       => $muzakki->id,
            'debit'            => 0,
            'credit'           => 150000,
            'restriction_type' => 'WITH_RESTRICTION',
        ]);

        // Buku besar akun baru
        $this->get(route('journals.ledger', ['account_id' => $account->id]))
            ->assertStatus(200)
            ->assertSee('Kas Titipan Zakat');

        // Neraca saldo menampilkan akun baru beserta saldonya
        $this->get(route('journals.trial-balance'))
            ->assertStatus(200)
            ->assertSee('Kas Titipan Zakat');

        // Laporan Posisi Keuangan (DE ISAK 35) memuat akun baru pada Aset Lancar
        $report = app(Isak35ReportService::class)
            ->getStatementOfFinancialPosition(now()->toDateString(), $this->upz->id);

        $codes = collect($report['current_assets'])->pluck('account.code')->all();
        $this->assertContains('1-1999', $codes);
    }

    public function test_ledger_shows_all_accounts_and_all_dates_by_default(): void
    {
        $this->actingAs($this->admin);

        $kas = Account::create([
            'code'           => '1-1101',
            'name'           => 'Kas',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ]);

        $pendapatan = Account::create([
            'code'           => '4-2100',
            'name'           => 'Pendapatan Zakat Maal',
            'category'       => 'REVENUE',
            'sub_category'   => 'NET_ASSET_RESTRICTED',
            'normal_balance' => 'CREDIT',
        ]);

        $entry = JournalEntry::create([
            'upz_profile_id' => $this->upz->id,
            'entry_date'     => now()->subMonths(2)->toDateString(),
            'voucher_number' => 'JV/ALL/0001',
            'description'    => 'Mutasi lama untuk uji semua tanggal',
            'source_module'  => 'GENERAL',
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id'       => $kas->id,
            'debit'            => 75000,
            'credit'           => 0,
            'restriction_type' => 'WITHOUT_RESTRICTION',
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id'       => $pendapatan->id,
            'debit'            => 0,
            'credit'           => 75000,
            'restriction_type' => 'WITHOUT_RESTRICTION',
        ]);

        // Default: semua akun & semua tanggal, termasuk transaksi 2 bulan lalu
        $this->get(route('journals.ledger'))
            ->assertStatus(200)
            ->assertSee('Semua Akun')
            ->assertSee('Semua Tanggal')
            ->assertSee('JV/ALL/0001')
            ->assertSee('Kas')
            ->assertSee('Pendapatan Zakat Maal');

        // Filter rentang tanggal yang tidak mencakup transaksi -> kosong
        $this->get(route('journals.ledger', [
            'period'     => 'range',
            'start_date' => now()->subDay()->toDateString(),
            'end_date'   => now()->toDateString(),
        ]))
            ->assertStatus(200)
            ->assertSee('Tidak ada mutasi transaksi');
    }

    public function test_print_feature_available_on_journal_ledger_and_trial_balance(): void
    {
        $this->actingAs($this->admin);

        $pages = [
            route('journals.index'),
            route('journals.ledger'),
            route('journals.trial-balance'),
        ];

        foreach ($pages as $url) {
            $this->get($url)
                ->assertStatus(200)
                ->assertSee('window.print()', false)
                ->assertSee('print-only', false);
        }
    }

    public function test_account_in_use_cannot_be_deleted_and_unused_account_can(): void
    {
        $this->actingAs($this->admin);

        $used = Account::create([
            'code'           => '1-1999',
            'name'           => 'Kas Titipan Zakat',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ]);

        $kas = Account::create([
            'code'           => '1-1101',
            'name'           => 'Kas',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ]);

        $entry = JournalEntry::create([
            'upz_profile_id' => $this->upz->id,
            'entry_date'     => now()->toDateString(),
            'voucher_number' => 'JV/TEST/0002',
            'description'    => 'Uji hapus akun',
            'source_module'  => 'GENERAL',
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id'       => $used->id,
            'debit'            => 10000,
            'credit'           => 0,
            'restriction_type' => 'WITHOUT_RESTRICTION',
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id'       => $kas->id,
            'debit'            => 0,
            'credit'           => 10000,
            'restriction_type' => 'WITHOUT_RESTRICTION',
        ]);

        $this->delete(route('accounts.destroy', $used))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('accounts', ['id' => $used->id]);

        // Hapus akun memakai popup SweetAlert2 (data-confirm), bukan confirm() bawaan browser
        $this->get(route('accounts.index'))
            ->assertStatus(200)
            ->assertSee('data-confirm', false)
            ->assertSee('data-confirm-title="Hapus akun?"', false)
            ->assertDontSee('onsubmit="return confirm', false);

        $unused = Account::create([
            'code'           => '1-1998',
            'name'           => 'Akun Tanpa Jurnal',
            'category'       => 'ASSET',
            'sub_category'   => 'CURRENT_ASSET',
            'normal_balance' => 'DEBIT',
        ]);

        $this->delete(route('accounts.destroy', $unused))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('accounts', ['id' => $unused->id]);
    }
}
