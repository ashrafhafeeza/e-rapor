<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class JabatanManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_view_permission_can_search_jabatan_and_see_crud_modals(): void
    {
        $user = $this->userWithPermissions('positions.view', 'positions.create', 'positions.update', 'positions.delete');
        Jabatan::factory()->create([
            'kode_jabatan' => 'WAKA',
            'nama_jabatan' => 'Waka Kurikulum',
        ]);
        Jabatan::factory()->create([
            'kode_jabatan' => 'WALI',
            'nama_jabatan' => 'Wali Kelas',
        ]);

        $response = $this->actingAs($user)
            ->get(route('jabatan.index', ['search' => 'WAKA']));

        $response->assertOk()
            ->assertViewIs('Administration.jabatan.index')
            ->assertSee('Waka Kurikulum')
            ->assertDontSee('Wali Kelas')
            ->assertSee('id="jabatanFormModal"', false)
            ->assertSee('id="deleteJabatanModal"', false)
            ->assertSee('id="profileSettingsModal"', false)
            ->assertSee('data-bs-target="#profileSettingsModal"', false)
            ->assertSee('id="profile-settings-password-tab"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('id="profile-settings-delete-tab"', false)
            ->assertSee('name="password"', false);
    }

    public function test_password_validation_returns_to_the_password_tab_in_the_profile_popout(): void
    {
        $user = $this->userWithPermissions('positions.view');

        $this->followingRedirects()
            ->actingAs($user)
            ->from(route('jabatan.index'))
            ->put(route('password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertOk()
            ->assertSee('data-auto-open="true"', false)
            ->assertSee('class="nav-link active"', false)
            ->assertSee('id="profile-settings-password-tab"', false);
    }

    public function test_account_deletion_validation_returns_to_the_delete_tab_in_the_profile_popout(): void
    {
        $user = $this->userWithPermissions('positions.view');

        $this->followingRedirects()
            ->actingAs($user)
            ->from(route('jabatan.index'))
            ->delete(route('profile.destroy'), ['password' => 'wrong-password'])
            ->assertOk()
            ->assertSee('data-auto-open="true"', false)
            ->assertSee('class="nav-link active"', false)
            ->assertSee('id="profile-settings-delete-tab"', false);
    }

    public function test_successful_profile_edit_closes_the_profile_popout(): void
    {
        $user = $this->userWithPermissions('positions.view');

        $this->followingRedirects()
            ->actingAs($user)
            ->from(route('jabatan.index'))
            ->patch(route('profile.update'), [
                'nama' => 'Nama Baru',
                'email' => $user->email,
            ])
            ->assertOk()
            ->assertDontSee('data-auto-open="true"', false);

        $this->assertSame('Nama Baru', $user->refresh()->nama);
    }

    public function test_successful_password_edit_closes_the_profile_popout(): void
    {
        $user = $this->userWithPermissions('positions.view');

        $this->followingRedirects()
            ->actingAs($user)
            ->from(route('jabatan.index'))
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertOk()
            ->assertDontSee('data-auto-open="true"', false);

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_guest_is_redirected_to_login_for_jabatan(): void
    {
        $this->get(route('jabatan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_view_permission_cannot_open_jabatan(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('jabatan.index'))
            ->assertForbidden();
    }

    public function test_authorized_user_can_create_jabatan(): void
    {
        $user = $this->userWithPermissions('positions.view', 'positions.create');

        $response = $this->actingAs($user)->post(route('jabatan.store'), [
            'kode_jabatan' => 'GMP',
            'nama_jabatan' => 'Guru Mata Pelajaran',
            'deskripsi' => 'Mengajar mata pelajaran.',
        ]);

        $response->assertRedirect(route('jabatan.index'));
        $this->assertDatabaseHas('jabatan', [
            'kode_jabatan' => 'GMP',
            'nama_jabatan' => 'Guru Mata Pelajaran',
            'deskripsi' => 'Mengajar mata pelajaran.',
        ]);
    }

    public function test_user_without_create_permission_cannot_create_jabatan(): void
    {
        $user = $this->userWithPermissions('positions.view');

        $response = $this->actingAs($user)->post(route('jabatan.store'), [
            'kode_jabatan' => 'GMP',
            'nama_jabatan' => 'Guru Mata Pelajaran',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('jabatan', 0);
    }

    public function test_duplicate_jabatan_code_is_rejected(): void
    {
        $user = $this->userWithPermissions('positions.view', 'positions.create');
        Jabatan::factory()->create(['kode_jabatan' => 'GMP']);

        $response = $this->actingAs($user)->from(route('jabatan.index'))->post(route('jabatan.store'), [
            'kode_jabatan' => 'GMP',
            'nama_jabatan' => 'Nama Lain',
        ]);

        $response->assertSessionHasErrors([
            'kode_jabatan' => 'The kode jabatan has already been taken.',
        ]);
        $this->assertDatabaseCount('jabatan', 1);
    }

    public function test_authorized_user_can_update_jabatan_without_changing_its_code(): void
    {
        $user = $this->userWithPermissions('positions.view', 'positions.update');
        $jabatan = Jabatan::factory()->create([
            'kode_jabatan' => 'GMP',
            'nama_jabatan' => 'Nama Lama',
        ]);

        $response = $this->actingAs($user)->put(route('jabatan.update', $jabatan), [
            'kode_jabatan' => 'GMP',
            'nama_jabatan' => 'Nama Baru',
            'deskripsi' => null,
        ]);

        $response->assertRedirect(route('jabatan.index'));
        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            'kode_jabatan' => 'GMP',
            'nama_jabatan' => 'Nama Baru',
        ]);
    }

    public function test_authorized_user_can_delete_unassigned_jabatan(): void
    {
        $user = $this->userWithPermissions('positions.view', 'positions.delete');
        $jabatan = Jabatan::factory()->create();

        $response = $this->actingAs($user)->delete(route('jabatan.destroy', $jabatan));

        $response->assertRedirect(route('jabatan.index'));
        $this->assertDatabaseMissing('jabatan', ['id' => $jabatan->id]);
    }

    public function test_jabatan_assigned_to_a_user_cannot_be_deleted(): void
    {
        $user = $this->userWithPermissions('positions.view', 'positions.delete');
        $jenjang = Jenjang::factory()->create();
        $jabatan = Jabatan::factory()->for($jenjang)->create();
        $sekolah = Sekolah::factory()->for($jenjang)->create();
        $tahunAjaran = TahunAjaran::factory()->for($sekolah)->create();
        $semester = Semester::factory()->for($tahunAjaran)->create();
        $assignment = UserJabatan::factory()
            ->for(User::factory(), 'user')
            ->for($jabatan, 'jabatan')
            ->for($sekolah)
            ->for($semester)
            ->create();

        $response = $this->actingAs($user)->delete(route('jabatan.destroy', $jabatan));

        $response->assertSessionHasErrors('jabatan');
        $this->assertDatabaseHas('jabatan', ['id' => $jabatan->id]);
        $this->assertDatabaseHas('user_jabatan', [
            'id' => $assignment->getKey(),
            'jabatan_id' => $jabatan->getKey(),
        ]);
    }

    public function test_admin_jenjang_can_use_same_jabatan_code_without_accessing_another_jenjang(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $firstJenjang = Jenjang::factory()->create();
        $secondJenjang = Jenjang::factory()->create();
        $firstAdmin = User::factory()->create();
        $secondAdmin = User::factory()->create();

        foreach ([$firstAdmin, $secondAdmin] as $admin) {
            $admin->assignRole('Admin Jenjang');
            $admin->givePermissionTo([
                'positions.view',
                'positions.create',
                'positions.update',
                'positions.delete',
            ]);
        }

        $firstAdmin->activeJenjangs()->attach($firstJenjang->id, ['status' => 'aktif']);
        $secondAdmin->activeJenjangs()->attach($secondJenjang->id, ['status' => 'aktif']);

        $this->actingAs($firstAdmin)->post(route('jabatan.store'), [
            'kode_jabatan' => 'WALI',
            'nama_jabatan' => 'Wali Jenjang Pertama',
        ])->assertRedirect(route('jabatan.index'));

        $this->actingAs($secondAdmin)->post(route('jabatan.store'), [
            'kode_jabatan' => 'WALI',
            'nama_jabatan' => 'Wali Jenjang Kedua',
        ])->assertRedirect(route('jabatan.index'));

        $firstJabatan = Jabatan::query()->where('jenjang_id', $firstJenjang->id)->firstOrFail();
        $secondJabatan = Jabatan::query()->where('jenjang_id', $secondJenjang->id)->firstOrFail();
        $this->assertDatabaseCount('jabatan', 2);

        $this->actingAs($firstAdmin)->get(route('jabatan.index'))
            ->assertOk()
            ->assertSee('Wali Jenjang Pertama')
            ->assertDontSee('Wali Jenjang Kedua');

        $this->actingAs($firstAdmin)->put(route('jabatan.update', $secondJabatan), [
            'kode_jabatan' => 'WALI',
            'nama_jabatan' => 'Tidak Boleh Diubah',
        ])->assertNotFound();

        $this->actingAs($firstAdmin)->delete(route('jabatan.destroy', $secondJabatan))
            ->assertNotFound();
        $this->assertModelExists($secondJabatan);
        $this->assertModelExists($firstJabatan);
    }

    private function userWithPermissions(string ...$permissions): User
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }
}
