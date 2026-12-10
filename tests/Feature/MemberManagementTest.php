<?php

namespace Tests\Feature;

use App\Models\Upz\Member;
use App\Models\Upz\UpzProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected UpzProfile $upz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->upz = UpzProfile::create([
            'name' => 'UPZ Test',
            'code' => 'UPZ-TEST-01',
            'institution_type' => 'Masjid',
        ]);

        $this->admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admin-test',
            'email' => 'admin-test@example.com',
            'password' => bcrypt('secret'),
            'role' => 'superadmin',
            'status' => 'active',
            'upz_profile_id' => $this->upz->id,
        ]);
    }

    public function test_portal_shows_kelola_anggota_menu(): void
    {
        $this->actingAs($this->admin)
            ->get(route('portal'))
            ->assertStatus(200)
            ->assertSee('Kelola Anggota')
            ->assertSee(route('members.index'), false);
    }

    public function test_portal_still_loads_when_members_table_has_not_been_migrated_yet(): void
    {
        // Simulasi production sebelum migrasi tabel members dijalankan:
        // portal tidak boleh ikut 500 hanya karena tabel anggota belum ada.
        Schema::drop('members');

        $this->actingAs($this->admin)
            ->get(route('portal'))
            ->assertStatus(200)
            ->assertSee('Kelola Anggota');
    }

    public function test_member_pages_recreate_table_when_migration_has_not_run_yet(): void
    {
        // Simulasi production sebelum migrasi dijalankan: halaman Kelola
        // Anggota membuat tabelnya sendiri sehingga tidak ikut 500.
        Schema::drop('members');
        $this->assertFalse(Schema::hasTable('members'));

        $this->actingAs($this->admin)
            ->get(route('members.index'))
            ->assertStatus(200)
            ->assertSee('Kelola Anggota');

        $this->assertTrue(Schema::hasTable('members'));

        $this->post(route('members.store'), [
            'name' => 'Dewi Anggraini',
            'position' => 'Sekretaris',
            'is_active' => '1',
        ])->assertRedirect(route('members.index'));

        $this->assertDatabaseHas('members', ['name' => 'Dewi Anggraini']);
    }

    public function test_member_edit_page_does_not_500_when_table_is_missing(): void
    {
        // Binding model implisit men-query tabel members sebelum controller
        // berjalan; saat tabel belum ada halaman edit harus membentuk ulang
        // tabelnya lalu menjawab 404, bukan 500.
        Schema::drop('members');

        $this->actingAs($this->admin)
            ->get(route('members.edit', 999))
            ->assertNotFound();

        $this->assertTrue(Schema::hasTable('members'));
    }

    public function test_member_list_and_create_page_render(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('members.index'))
            ->assertStatus(200)
            ->assertSee('Kelola Anggota')
            ->assertSee('Tambah Anggota');

        $this->get(route('members.create'))
            ->assertStatus(200)
            ->assertSee('Tambah Anggota')
            ->assertSee('Jabatan');
    }

    public function test_member_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('members.store'), [
            'name' => 'Ahmad Santoso',
            'position' => 'Ketua',
            'phone' => '081234567890',
            'email' => 'ahmad@example.com',
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
            'is_active' => '1',
        ])->assertRedirect(route('members.index'));

        $this->assertDatabaseHas('members', [
            'name' => 'Ahmad Santoso',
            'position' => 'Ketua',
            'upz_profile_id' => $this->upz->id,
        ]);

        $member = Member::firstOrFail();
        // Akhir masa jabatan sudah lewat -> status Selesai.
        $this->assertSame('Selesai', $member->status_label);

        $this->get(route('members.index'))
            ->assertStatus(200)
            ->assertSee('Ahmad Santoso')
            ->assertSee('Selesai');

        $this->get(route('members.edit', $member))
            ->assertStatus(200)
            ->assertSee('Ahmad Santoso');

        $this->put(route('members.update', $member), [
            'name' => 'Ahmad Santoso',
            'position' => 'Bendahara',
            'end_date' => now()->addYear()->toDateString(),
            'is_active' => '1',
        ])->assertRedirect(route('members.index'));

        $this->assertDatabaseHas('members', ['id' => $member->id, 'position' => 'Bendahara']);
        $this->assertSame('Aktif', $member->fresh()->status_label);

        $this->delete(route('members.destroy', $member))
            ->assertRedirect(route('members.index'));

        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_member_validation_rejects_end_date_before_start_date(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('members.store'), [
            'name' => 'Siti Aminah',
            'position' => 'Sekretaris',
            'start_date' => now()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('end_date');

        $this->post(route('members.store'), [
            'name' => 'Tanpa Jabatan',
        ])->assertSessionHasErrors('position');
    }

    public function test_member_search_and_status_filter(): void
    {
        $this->actingAs($this->admin);

        Member::create([
            'upz_profile_id' => $this->upz->id,
            'name' => 'Budi Hartono',
            'position' => 'Ketua',
            'is_active' => true,
        ]);

        Member::create([
            'upz_profile_id' => $this->upz->id,
            'name' => 'Citra Lestari',
            'position' => 'Anggota',
            'end_date' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        $this->get(route('members.index', ['search' => 'Budi']))
            ->assertStatus(200)
            ->assertSee('Budi Hartono')
            ->assertDontSee('Citra Lestari');

        $this->get(route('members.index', ['status' => 'selesai']))
            ->assertStatus(200)
            ->assertSee('Citra Lestari')
            ->assertDontSee('Budi Hartono');
    }

    public function test_members_are_scoped_to_the_users_upz(): void
    {
        $otherUpz = UpzProfile::create([
            'name' => 'UPZ Lain',
            'code' => 'UPZ-LAIN-01',
            'institution_type' => 'Masjid',
        ]);

        $foreign = Member::create([
            'upz_profile_id' => $otherUpz->id,
            'name' => 'Orang Luar',
            'position' => 'Ketua',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        $this->get(route('members.index'))
            ->assertStatus(200)
            ->assertDontSee('Orang Luar');

        $this->get(route('members.edit', $foreign))->assertNotFound();

        $this->put(route('members.update', $foreign), [
            'name' => 'Orang Luar',
            'position' => 'Bendahara',
        ])->assertNotFound();

        $this->delete(route('members.destroy', $foreign))->assertNotFound();

        $this->assertDatabaseHas('members', ['id' => $foreign->id, 'position' => 'Ketua']);
    }
}
