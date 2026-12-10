<?php

namespace Tests\Feature;

use App\Models\Upz\UpzProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpzOperationalPrintTest extends TestCase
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

    public function test_all_upz_operational_pages_have_print_button_and_header(): void
    {
        $this->actingAs($this->admin);

        $pages = [
            'collections.index' => 'Penerimaan ZIS & DSKL',
            'distributions.index' => 'Penyaluran ZIS (8 Asnaf)',
            'remittances.index' => 'Setoran ke Organisasi Induk',
            'muzakkis.index' => 'Database Muzakki & Munfiq',
            'mustahiqs.index' => 'Database Mustahiq (8 Asnaf)',
        ];

        foreach ($pages as $route => $title) {
            $this->get(route($route))
                ->assertStatus(200)
                ->assertSee('window.print()', false)
                ->assertSee('print-only', false)
                ->assertSee($title);
        }
    }
}
