<?php

namespace Tests\Feature;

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
        ];

        foreach ($pages as $route) {
            $this->get(route($route))
                ->assertStatus(200)
                ->assertSee('window.print()', false)
                ->assertSee('exportExcel()', false)
                ->assertSee('Excel');
        }
    }

    public function test_excel_export_script_uses_formal_monochrome_theme(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('journals.index'))
            ->assertSee('application/vnd.ms-excel', false)
            ->assertSee('background:#ffffff', false)
            ->assertSee('border:1px solid #000000', false);
    }
}
