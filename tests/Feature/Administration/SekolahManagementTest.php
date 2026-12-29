<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SekolahManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_assigned_jenjang_schools_and_crud_popouts(): void
    {
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'schools.view', 'schools.create', 'schools.update', 'schools.delete');
        $school = Sekolah::factory()->for($jenjang)->create(['nama_sekolah' => 'Sekolah Terjangkau']);
        Sekolah::factory()->for($otherJenjang)->create(['nama_sekolah' => 'Sekolah Rahasia']);

        $this->actingAs($user)->get(route('sekolah.index'))
            ->assertOk()
            ->assertSee('Sekolah Terjangkau')
            ->assertDontSee('Sekolah Rahasia')
            ->assertSee('id="schoolFormModal"', false)
            ->assertSee(route('sekolah.update', $school), false)
            ->assertSee('id="deleteSchoolModal"', false);
    }

    public function test_school_name_is_escaped_in_the_list_and_edit_trigger(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'schools.view', 'schools.update');
        $unsafeName = '<script>alert(1)</script>';
        Sekolah::factory()->for($jenjang)->create(['nama_sekolah' => $unsafeName]);

        $this->actingAs($user)->get(route('sekolah.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee($unsafeName, false);
    }

    public function test_admin_can_create_update_and_delete_a_school_in_the_assigned_jenjang(): void
    {
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'schools.view', 'schools.create', 'schools.update', 'schools.delete');

        $this->actingAs($user)->post(route('sekolah.store'), [
            'jenjang_id' => $otherJenjang->id,
            'nama_sekolah' => 'Sekolah Baru',
            'npsn' => '12345678',
            'status' => 'aktif',
        ])->assertRedirect(route('sekolah.index'));

        $school = Sekolah::query()->where('nama_sekolah', 'Sekolah Baru')->firstOrFail();
        $this->assertSame($jenjang->id, $school->jenjang_id);

        $this->actingAs($user)->put(route('sekolah.update', $school), [
            'nama_sekolah' => 'Sekolah Diperbarui',
            'npsn' => '12345678',
            'status' => 'nonaktif',
        ])->assertRedirect(route('sekolah.index'));

        $this->assertDatabaseHas('sekolah', [
            'id' => $school->id,
            'nama_sekolah' => 'Sekolah Diperbarui',
            'jenjang_id' => $jenjang->id,
            'status' => 'nonaktif',
        ]);

        $this->actingAs($user)->delete(route('sekolah.destroy', $school))
            ->assertRedirect(route('sekolah.index'));
        $this->assertDatabaseMissing('sekolah', ['id' => $school->id]);
    }

    public function test_admin_gets_not_found_when_mutating_a_school_from_another_jenjang(): void
    {
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'schools.view', 'schools.update', 'schools.delete');
        $foreignSchool = Sekolah::factory()->for($otherJenjang)->create();

        $this->actingAs($user)->put(route('sekolah.update', $foreignSchool), [
            'nama_sekolah' => 'Jangan Berubah',
            'status' => 'aktif',
        ])->assertNotFound();

        $this->actingAs($user)->delete(route('sekolah.destroy', $foreignSchool))
            ->assertNotFound();
        $this->assertModelExists($foreignSchool);
    }

    public function test_school_validation_rejects_an_empty_name(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'schools.view', 'schools.create');

        $this->actingAs($user)->from(route('sekolah.index'))->post(route('sekolah.store'), [
            'nama_sekolah' => '',
            'status' => 'aktif',
        ])->assertSessionHasErrors(['nama_sekolah' => 'The nama sekolah field is required.']);

        $this->assertDatabaseCount('sekolah', 0);
    }

    public function test_replacing_a_school_logo_keeps_the_new_file_and_removes_the_old_one(): void
    {
        Storage::fake('public');
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'schools.view', 'schools.create', 'schools.update');

        $this->actingAs($user)->post(route('sekolah.store'), [
            'nama_sekolah' => 'Sekolah Berlogo',
            'status' => 'aktif',
            'logo' => UploadedFile::fake()->image('logo-lama.png'),
        ])->assertRedirect(route('sekolah.index'));

        $school = Sekolah::query()->where('nama_sekolah', 'Sekolah Berlogo')->firstOrFail();
        $oldLogo = $school->logo;
        Storage::disk('public')->assertExists($oldLogo);

        $this->actingAs($user)->put(route('sekolah.update', $school), [
            'nama_sekolah' => 'Sekolah Berlogo',
            'status' => 'aktif',
            'logo' => UploadedFile::fake()->image('logo-baru.png'),
        ])->assertRedirect(route('sekolah.index'));

        $school->refresh();
        Storage::disk('public')->assertExists($school->logo);
        $this->assertFalse(Storage::disk('public')->exists($oldLogo));
    }

    public function test_school_with_students_cannot_be_deleted(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'schools.view', 'schools.delete');
        $school = Sekolah::factory()->for($jenjang)->create();
        Siswa::factory()->for($school)->create();

        $this->actingAs($user)->delete(route('sekolah.destroy', $school))
            ->assertSessionHasErrors('sekolah');

        $this->assertModelExists($school);
    }

    public function test_school_with_academic_years_cannot_be_deleted(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'schools.view', 'schools.delete');
        $school = Sekolah::factory()->for($jenjang)->create();
        TahunAjaran::factory()->for($school)->create();

        $this->actingAs($user)->delete(route('sekolah.destroy', $school))
            ->assertSessionHasErrors('sekolah');

        $this->assertModelExists($school);
    }

    public function test_guest_is_redirected_to_login_for_school_management(): void
    {
        $this->get(route('sekolah.index'))->assertRedirect(route('login'));
    }

    public function test_it_support_cannot_access_school_management(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);
        $user = User::factory()->create();
        $user->assignRole('IT Support Yayasan');

        $this->actingAs($user)
            ->get(route('sekolah.index'))
            ->assertForbidden();
    }

    public function test_user_without_school_view_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get(route('sekolah.index'))->assertForbidden();
    }

    private function adminFor(Jenjang $jenjang, string ...$permissions): User
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('Admin Jenjang');
        $user->givePermissionTo($permissions);
        $user->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $user;
    }
}
