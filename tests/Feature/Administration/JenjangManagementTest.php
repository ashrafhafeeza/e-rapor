<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Sekolah;
use App\Models\User;
use Database\Seeders\JenjangSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenjangManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_view_permission_can_search_jenjang(): void
    {
        $user = $this->userWithPermissions('levels.view');
        Jenjang::factory()->create([
            'kode_jenjang' => 'SD',
            'nama_jenjang' => 'Sekolah Dasar',
        ]);
        Jenjang::factory()->create([
            'kode_jenjang' => 'SMP',
            'nama_jenjang' => 'Sekolah Menengah Pertama',
        ]);

        $response = $this->actingAs($user)
            ->get(route('jenjang.index', ['search' => 'SMP']));

        $response->assertOk()
            ->assertViewIs('Administration.jenjang.index')
            ->assertSee('Sekolah Menengah Pertama')
            ->assertDontSee('Sekolah Dasar');
    }

    public function test_admin_jenjang_cannot_open_jenjang_management(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->assignRole('Admin Jenjang');

        $this->actingAs($user)->get(route('jenjang.index'))->assertForbidden();
    }

    public function test_crud_forms_are_rendered_as_modals_on_the_index_page(): void
    {
        $user = $this->userWithPermissions('levels.view', 'levels.create', 'levels.update', 'levels.delete');
        Jenjang::factory()->create(['nama_jenjang' => 'Sekolah Dasar']);

        $response = $this->actingAs($user)->get(route('jenjang.index'));

        $response->assertOk()
            ->assertSee('id="jenjangFormModal"', false)
            ->assertSee('id="deleteJenjangModal"', false)
            ->assertSee('data-bs-target="#jenjangFormModal"', false)
            ->assertSee('data-bs-target="#deleteJenjangModal"', false)
            ->assertDontSee('href="/it-support/jenjang/create"', false);
    }

    public function test_user_jenjang_assignment_links_the_user_to_the_assigned_level(): void
    {
        $user = User::factory()->create();
        $jenjang = Jenjang::factory()->create();

        $user->jenjangs()->attach($jenjang->id, ['status' => 'aktif']);

        $this->assertTrue($user->jenjangs()->whereKey($jenjang->id)->exists());
        $this->assertTrue($jenjang->users()->whereKey($user->id)->exists());
        $this->assertDatabaseHas('user_jenjang', [
            'user_id' => $user->id,
            'jenjang_id' => $jenjang->id,
            'status' => 'aktif',
        ]);
    }

    public function test_a_user_cannot_be_assigned_to_multiple_jenjangs(): void
    {
        $user = User::factory()->create();
        $firstJenjang = Jenjang::factory()->create();
        $secondJenjang = Jenjang::factory()->create();

        $user->jenjangs()->attach($firstJenjang->id, ['status' => 'aktif']);

        $this->expectException(QueryException::class);

        $user->jenjangs()->attach($secondJenjang->id, ['status' => 'aktif']);
    }

    public function test_user_without_view_permission_cannot_open_jenjang(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('jenjang.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_for_jenjang(): void
    {
        $this->get(route('jenjang.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_create_jenjang(): void
    {
        $user = $this->userWithPermissions('levels.view', 'levels.create');

        $response = $this->actingAs($user)->post(route('jenjang.store'), [
            'kode_jenjang' => 'SMA',
            'nama_jenjang' => 'Sekolah Menengah Atas',
            'deskripsi' => 'Jenjang pendidikan menengah atas.',
        ]);

        $response->assertRedirect(route('jenjang.index'));
        $this->assertDatabaseHas('jenjang', [
            'kode_jenjang' => 'SMA',
            'nama_jenjang' => 'Sekolah Menengah Atas',
            'deskripsi' => 'Jenjang pendidikan menengah atas.',
        ]);
    }

    public function test_user_without_create_permission_cannot_create_jenjang(): void
    {
        $user = $this->userWithPermissions('levels.view');

        $response = $this->actingAs($user)->post(route('jenjang.store'), [
            'kode_jenjang' => 'SMA',
            'nama_jenjang' => 'Sekolah Menengah Atas',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('jenjang', 0);
    }

    public function test_user_without_view_permission_cannot_create_jenjang(): void
    {
        $user = $this->userWithPermissions('levels.create');

        $response = $this->actingAs($user)->post(route('jenjang.store'), [
            'kode_jenjang' => 'SMA',
            'nama_jenjang' => 'Sekolah Menengah Atas',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('jenjang', 0);
    }

    public function test_duplicate_jenjang_code_is_rejected(): void
    {
        $user = $this->userWithPermissions('levels.view', 'levels.create');
        Jenjang::factory()->create(['kode_jenjang' => 'SD']);

        $response = $this->actingAs($user)->from(route('jenjang.index'))->post(route('jenjang.store'), [
            'kode_jenjang' => 'SD',
            'nama_jenjang' => 'Nama Lain',
        ]);

        $response->assertSessionHasErrors([
            'kode_jenjang' => 'The kode jenjang has already been taken.',
        ]);
        $this->assertDatabaseCount('jenjang', 1);
    }

    public function test_seeder_adds_standard_levels_without_overwriting_existing_data(): void
    {
        Jenjang::factory()->create([
            'kode_jenjang' => 'SD',
            'nama_jenjang' => 'Nama Jenjang Kustom',
        ]);

        $this->seed(JenjangSeeder::class);

        $this->assertDatabaseCount('jenjang', 4);
        $this->assertDatabaseHas('jenjang', [
            'kode_jenjang' => 'SD',
            'nama_jenjang' => 'Nama Jenjang Kustom',
        ]);
        $this->assertDatabaseHas('jenjang', [
            'kode_jenjang' => 'SMP',
            'nama_jenjang' => 'Sekolah Menengah Pertama',
        ]);
    }

    public function test_authorized_user_can_update_jenjang(): void
    {
        $user = $this->userWithPermissions('levels.view', 'levels.update');
        $jenjang = Jenjang::factory()->create([
            'kode_jenjang' => 'SMA',
            'nama_jenjang' => 'Nama Lama',
        ]);

        $response = $this->actingAs($user)->put(route('jenjang.update', $jenjang), [
            'kode_jenjang' => 'SMA',
            'nama_jenjang' => 'Nama Baru',
            'deskripsi' => null,
        ]);

        $response->assertRedirect(route('jenjang.index'));
        $this->assertDatabaseHas('jenjang', [
            'id' => $jenjang->id,
            'kode_jenjang' => 'SMA',
            'nama_jenjang' => 'Nama Baru',
        ]);
    }

    public function test_authorized_user_can_delete_unreferenced_jenjang(): void
    {
        $user = $this->userWithPermissions('levels.view', 'levels.delete');
        $jenjang = Jenjang::factory()->create();

        $response = $this->actingAs($user)->delete(route('jenjang.destroy', $jenjang));

        $response->assertRedirect(route('jenjang.index'));
        $this->assertDatabaseMissing('jenjang', ['id' => $jenjang->id]);
    }

    public function test_jenjang_in_use_cannot_be_deleted(): void
    {
        $user = $this->userWithPermissions('levels.view', 'levels.delete');
        $jenjang = Jenjang::factory()->create();
        Sekolah::factory()->for($jenjang)->create();

        $response = $this->actingAs($user)->delete(route('jenjang.destroy', $jenjang));

        $response->assertSessionHasErrors('jenjang');
        $this->assertDatabaseHas('jenjang', ['id' => $jenjang->id]);
    }

    public function test_jenjang_with_subject_categories_cannot_be_deleted(): void
    {
        $user = $this->userWithPermissions('levels.view', 'levels.delete');
        $jenjang = Jenjang::factory()->create();
        KategoriMapel::factory()->for($jenjang)->create();

        $response = $this->actingAs($user)->delete(route('jenjang.destroy', $jenjang));

        $response->assertRedirect(route('jenjang.index'))
            ->assertSessionHasErrors('jenjang');
        $this->assertModelExists($jenjang);
    }

    private function userWithPermissions(string ...$permissions): User
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }
}
