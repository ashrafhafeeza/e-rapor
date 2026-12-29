<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_siswa_in_assigned_jenjang_and_crud_popouts(): void
    {
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'students.view', 'students.create', 'students.update', 'students.delete');
        $school = Sekolah::factory()->for($jenjang)->create();
        $otherSchool = Sekolah::factory()->for($otherJenjang)->create();
        Siswa::factory()->for($school)->create(['nama' => 'Siswa Terjangkau']);
        Siswa::factory()->for($otherSchool)->create(['nama' => 'Siswa Rahasia']);

        $this->actingAs($user)->get(route('siswa.index'))
            ->assertOk()
            ->assertSee('Siswa Terjangkau')
            ->assertDontSee('Siswa Rahasia')
            ->assertSee('id="studentFormModal"', false)
            ->assertSee('id="deleteStudentModal"', false);
    }

    public function test_user_with_view_permission_can_open_student_details_popout(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'students.view');
        $school = Sekolah::factory()->for($jenjang)->create();
        Siswa::factory()->for($school)->create([
            'nama' => 'Siswa Detail',
            'nis' => 'S-2001',
            'nisn' => '0099887766',
            'nama_ayah' => 'Nama Ayah',
            'nama_ibu' => 'Nama Ibu',
            'nama_wali' => 'Nama Wali',
            'email' => 'siswa.detail@example.test',
        ]);

        $this->actingAs($user)
            ->get(route('siswa.index'))
            ->assertOk()
            ->assertSee('Detail Siswa')
            ->assertSee('Lihat detail Siswa Detail')
            ->assertSee('0099887766')
            ->assertSee('Nama Ayah')
            ->assertSee('Nama Ibu')
            ->assertSee('Nama Wali')
            ->assertSee('siswa.detail@example.test')
            ->assertDontSee('data-bs-target="#studentFormModal" data-mode="edit"', false);
    }

    public function test_admin_can_create_update_and_delete_a_siswa_profile(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'students.view', 'students.create', 'students.update', 'students.delete');
        $school = Sekolah::factory()->for($jenjang)->create();

        $this->actingAs($user)->post(route('siswa.store'), [
            'sekolah_id' => $school->id,
            'nis' => 'S-1001',
            'nisn' => '0011223344',
            'nama' => 'Nama Siswa',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ])->assertRedirect(route('siswa.index'));

        $siswa = Siswa::query()->where('nis', 'S-1001')->firstOrFail();
        $this->assertDatabaseHas('siswa', [
            'id' => $siswa->id,
            'sekolah_id' => $school->id,
            'nama' => 'Nama Siswa',
        ]);

        $this->actingAs($user)->put(route('siswa.update', $siswa), [
            'sekolah_id' => $school->id,
            'nis' => 'S-1001',
            'nisn' => '0011223344',
            'nama' => 'Nama Siswa Diperbarui',
            'jenis_kelamin' => 'L',
            'status' => 'nonaktif',
        ])->assertRedirect(route('siswa.index'));

        $this->assertDatabaseHas('siswa', [
            'id' => $siswa->id,
            'nama' => 'Nama Siswa Diperbarui',
            'status' => 'nonaktif',
        ]);

        $this->actingAs($user)->delete(route('siswa.destroy', $siswa))
            ->assertRedirect(route('siswa.index'));
        $this->assertDatabaseMissing('siswa', ['id' => $siswa->id]);
    }

    public function test_admin_cannot_mutate_siswa_profile_from_another_jenjang(): void
    {
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'students.view', 'students.update', 'students.delete');
        $ownSchool = Sekolah::factory()->for($jenjang)->create();
        $school = Sekolah::factory()->for($otherJenjang)->create();
        $siswa = Siswa::factory()->for($school)->create(['nama' => 'Siswa Jenjang Lain']);

        $this->actingAs($user)->put(route('siswa.update', $siswa), [
            'sekolah_id' => $ownSchool->id,
            'nama' => 'Tidak Boleh Diubah',
            'jenis_kelamin' => $siswa->jenis_kelamin,
            'status' => $siswa->status,
        ])->assertNotFound();

        $this->actingAs($user)->delete(route('siswa.destroy', $siswa))->assertNotFound();
        $this->assertDatabaseHas('siswa', ['id' => $siswa->id, 'nama' => 'Siswa Jenjang Lain']);
    }

    public function test_admin_cannot_delete_a_student_with_roster_history(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'students.view', 'students.delete');
        $school = Sekolah::factory()->for($jenjang)->create();
        $tahunAjaran = TahunAjaran::factory()->for($school)->create();
        $semester = Semester::factory()->for($tahunAjaran)->create();
        $kelas = Kelas::factory()->for($jenjang)->create();
        $rombel = Rombel::factory()
            ->for($school)
            ->for($kelas)
            ->for($semester)
            ->create();
        $siswa = Siswa::factory()->for($school)->create();
        AnggotaRombel::factory()->for($rombel)->for($siswa)->create();

        $this->actingAs($user)
            ->delete(route('siswa.destroy', $siswa))
            ->assertRedirect(route('siswa.index'))
            ->assertSessionHasErrors('siswa');

        $this->assertModelExists($siswa);
    }

    public function test_siswa_validation_rejects_an_invalid_gender(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'students.view', 'students.create');
        $school = Sekolah::factory()->for($jenjang)->create();

        $this->actingAs($user)->from(route('siswa.index'))->post(route('siswa.store'), [
            'sekolah_id' => $school->id,
            'nama' => 'Nama Siswa',
            'jenis_kelamin' => 'X',
            'status' => 'aktif',
        ])->assertSessionHasErrors(['jenis_kelamin' => 'The selected jenis kelamin is invalid.']);

        $this->assertDatabaseCount('siswa', 0);
    }

    public function test_guest_is_redirected_to_login_for_student_management(): void
    {
        $this->get(route('siswa.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_student_view_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get(route('siswa.index'))->assertForbidden();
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
