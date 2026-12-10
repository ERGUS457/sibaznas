<?php

namespace Tests\Feature;

use App\Models\Upz\UpzProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportSignatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private UpzProfile $upz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->upz = UpzProfile::create([
            'name' => 'UPZ Test',
            'code' => 'UPZ-T',
            'institution_type' => 'Masjid',
            'chairman_name' => 'Ahmad Ketua',
            'treasurer_name' => 'Siti Bendahara',
        ]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'adm',
            'email' => 'a@example.com',
            'password' => bcrypt('x'),
            'role' => 'superadmin',
            'status' => 'active',
            'upz_profile_id' => $this->upz->id,
        ]);
    }

    private function reportRoutes(): array
    {
        return [
            'reports.financial-position',
            'reports.comprehensive-income',
            'reports.net-assets',
            'reports.cash-flow',
        ];
    }

    public function test_reports_default_to_ketua_and_bendahara(): void
    {
        $this->actingAs($this->admin);

        foreach ($this->reportRoutes() as $name) {
            $this->get(route($name))
                ->assertStatus(200)
                ->assertSee('>Ketua<', false)
                ->assertSee('>Bendahara<', false)
                ->assertSee('Ahmad Ketua')
                ->assertSee('Siti Bendahara')
                ->assertDontSee('Akuntan UPZ');
        }
    }

    public function test_signatory_titles_and_names_can_be_changed_from_profile(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('profile.show'))
            ->assertStatus(200)
            ->assertSee('Penandatangan Laporan Keuangan')
            ->assertSee('signature_left_title')
            ->assertSee('signature_right_title');

        $this->put(route('profile.update'), [
            'name' => 'UPZ Test',
            'code' => 'UPZ-T',
            'chairman_name' => 'H. Fulan',
            'treasurer_name' => 'Hj. Fulanah',
            'signature_left_title' => 'Ketua Pembina',
            'signature_right_title' => 'Bendahara Umum',
        ])->assertRedirect(route('portal'));

        $this->upz->refresh();
        $this->assertSame('Ketua Pembina', $this->upz->signature_left_title);
        $this->assertSame('Bendahara Umum', $this->upz->signature_right_title);

        foreach ($this->reportRoutes() as $name) {
            $this->get(route($name))
                ->assertStatus(200)
                ->assertSee('Ketua Pembina')
                ->assertSee('Bendahara Umum')
                ->assertSee('H. Fulan')
                ->assertSee('Hj. Fulanah')
                ->assertDontSee('Ketua Pengurus UPZ')
                ->assertDontSee('Akuntan UPZ');
        }
    }
}
