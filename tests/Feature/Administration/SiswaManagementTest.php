<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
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

    public function test_it_support_and_yayasan_can_filter_students_across_all_schools(): void
    {
        $this->seedStudentRoles();

        $itSupport = $this->userWithRoles('IT Support Yayasan');
        $yayasan = $this->userWithRoles('Yayasan');
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $school = Sekolah::factory()->for($jenjang)->create(['nama_sekolah' => 'Sekolah A']);
        $otherSchool = Sekolah::factory()->for($otherJenjang)->create(['nama_sekolah' => 'Sekolah B']);
        Siswa::factory()->for($school)->create(['nama' => 'Siswa Sekolah A']);
        Siswa::factory()->for($otherSchool)->create(['nama' => 'Siswa Sekolah B']);

        foreach ([$itSupport, $yayasan] as $user) {
            $this->actingAs($user)
                ->get(route('siswa.index', ['sekolah_id' => $otherSchool->getKey()]))
                ->assertOk()
                ->assertSee('Siswa Sekolah B')
                ->assertDontSee('Siswa Sekolah A')
                ->assertViewHas('schools', fn ($schools): bool => $schools->modelKeys() === [
                    $school->getKey(),
                    $otherSchool->getKey(),
                ]);
        }
    }

    public function test_yayasan_role_takes_precedence_over_wali_kelas_scope(): void
    {
        $this->seedStudentRoles();

        $user = $this->userWithRoles('Yayasan', 'Wali Kelas');
        $jenjang = Jenjang::factory()->create();
        $school = Sekolah::factory()->for($jenjang)->create(['nama_sekolah' => 'Sekolah Wali']);
        $otherSchool = Sekolah::factory()->for(Jenjang::factory())->create(['nama_sekolah' => 'Sekolah Yayasan']);
        $rombel = $this->assignWaliRombel($user, $school);
        $assignedStudent = Siswa::factory()->for($school)->create(['nama' => 'Siswa Rombel Wali']);
        AnggotaRombel::factory()->for($rombel)->for($assignedStudent)->create();
        Siswa::factory()->for($otherSchool)->create(['nama' => 'Siswa Lintas Sekolah']);

        $this->actingAs($user)
            ->get(route('siswa.index', ['sekolah_id' => $otherSchool->getKey()]))
            ->assertOk()
            ->assertSee('Siswa Lintas Sekolah')
            ->assertDontSee('Siswa Rombel Wali')
            ->assertViewHas('schools', fn ($schools): bool => $schools->modelKeys() === [
                $school->getKey(),
                $otherSchool->getKey(),
            ]);
    }

    public function test_admin_and_waka_school_filters_cannot_open_another_jenjang(): void
    {
        $this->seedStudentRoles();

        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $school = Sekolah::factory()->for($jenjang)->create(['nama_sekolah' => 'Sekolah Terjangkau']);
        $otherSchool = Sekolah::factory()->for($otherJenjang)->create(['nama_sekolah' => 'Sekolah Terlarang']);
        Siswa::factory()->for($school)->create(['nama' => 'Siswa Terjangkau']);
        Siswa::factory()->for($otherSchool)->create(['nama' => 'Siswa Terlarang']);

        foreach (['Admin Jenjang', 'Waka Kurikulum'] as $role) {
            $user = $this->userWithRoles($role);
            $user->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

            $this->actingAs($user)
                ->get(route('siswa.index', ['sekolah_id' => $otherSchool->getKey()]))
                ->assertOk()
                ->assertDontSee('Siswa Terlarang')
                ->assertViewHas('siswas', fn ($siswas): bool => $siswas->total() === 0)
                ->assertViewHas('schools', fn ($schools): bool => $schools->modelKeys() === [
                    $school->getKey(),
                ]);
        }
    }

    public function test_jenjang_scope_takes_precedence_over_wali_kelas_scope(): void
    {
        $this->seedStudentRoles();

        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $user = $this->userWithRoles('Waka Kurikulum', 'Wali Kelas');
        $user->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);
        $assignedSchool = Sekolah::factory()->for($jenjang)->create([
            'nama_sekolah' => 'Sekolah A - Ditugaskan',
        ]);
        $otherSchoolInJenjang = Sekolah::factory()->for($jenjang)->create([
            'nama_sekolah' => 'Sekolah B - Jenjang',
        ]);
        $outOfScopeSchool = Sekolah::factory()->for($otherJenjang)->create([
            'nama_sekolah' => 'Sekolah C - Luar Jenjang',
        ]);
        $rombel = $this->assignWaliRombel($user, $assignedSchool);
        $assignedStudent = Siswa::factory()->for($assignedSchool)->create(['nama' => 'Siswa Rombel Terpilih']);
        AnggotaRombel::factory()->for($rombel)->for($assignedStudent)->create();
        Siswa::factory()->for($otherSchoolInJenjang)->create(['nama' => 'Siswa Jenjang Terpilih']);
        Siswa::factory()->for($outOfScopeSchool)->create(['nama' => 'Siswa Jenjang Lain']);

        $this->actingAs($user)
            ->get(route('siswa.index'))
            ->assertOk()
            ->assertSee('Siswa Rombel Terpilih')
            ->assertSee('Siswa Jenjang Terpilih')
            ->assertDontSee('Siswa Jenjang Lain')
            ->assertViewHas('schools', fn ($schools): bool => $schools->modelKeys() === [
                $assignedSchool->getKey(),
                $otherSchoolInJenjang->getKey(),
            ]);
    }

    public function test_wali_kelas_and_guru_mapel_only_see_active_students_in_assigned_rombels(): void
    {
        $this->seedStudentRoles();

        $user = $this->userWithRoles('Wali Kelas', 'Guru Mapel');
        $jenjang = Jenjang::factory()->create();
        $school = Sekolah::factory()->for($jenjang)->create(['nama_sekolah' => 'Sekolah Wali']);
        $otherSchool = Sekolah::factory()->for($jenjang)->create(['nama_sekolah' => 'Sekolah Lain']);
        $assignedRombel = $this->assignWaliRombel($user, $school);
        $assignedStudent = Siswa::factory()->for($school)->create(['nama' => 'Siswa Aktif Ditugaskan']);
        AnggotaRombel::factory()->for($assignedRombel)->for($assignedStudent)->create();
        $inactiveStudent = Siswa::factory()->for($school)->create([
            'nama' => 'Siswa Nonaktif',
            'status' => 'nonaktif',
        ]);
        AnggotaRombel::factory()->for($assignedRombel)->for($inactiveStudent)->create();
        $inactiveMembershipStudent = Siswa::factory()->for($school)->create([
            'nama' => 'Siswa Keanggotaan Nonaktif',
        ]);
        AnggotaRombel::factory()->for($assignedRombel)->for($inactiveMembershipStudent)->create([
            'status' => 'nonaktif',
        ]);
        $unassignedRombel = Rombel::factory()->create([
            'sekolah_id' => $school->getKey(),
            'kelas_id' => $assignedRombel->kelas_id,
            'semester_id' => $assignedRombel->semester_id,
            'nama_rombel' => '1-B',
        ]);
        $unassignedStudent = Siswa::factory()->for($school)->create([
            'nama' => 'Siswa Rombel Tidak Ditugaskan',
        ]);
        AnggotaRombel::factory()->for($unassignedRombel)->for($unassignedStudent)->create();
        Siswa::factory()->for($otherSchool)->create(['nama' => 'Siswa Sekolah Lain']);

        $this->actingAs($user)
            ->get(route('siswa.index'))
            ->assertOk()
            ->assertSee('Siswa Aktif Ditugaskan')
            ->assertDontSee('Siswa Nonaktif')
            ->assertDontSee('Siswa Keanggotaan Nonaktif')
            ->assertDontSee('Siswa Rombel Tidak Ditugaskan')
            ->assertDontSee('Siswa Sekolah Lain')
            ->assertViewHas('schools', fn ($schools): bool => $schools->modelKeys() === [
                $school->getKey(),
            ]);

        $this->actingAs($user)
            ->get(route('siswa.index', ['sekolah_id' => $otherSchool->getKey()]))
            ->assertOk()
            ->assertDontSee('Siswa Sekolah Lain')
            ->assertViewHas('siswas', fn ($siswas): bool => $siswas->total() === 0);
    }

    public function test_role_with_student_permission_but_no_scope_sees_no_students_or_schools(): void
    {
        $this->seedStudentRoles();

        $user = $this->userWithRoles('Guru Mapel');
        $user->givePermissionTo('students.view');
        $school = Sekolah::factory()->create();
        Siswa::factory()->for($school)->create(['nama' => 'Siswa Tanpa Cakupan']);

        $this->actingAs($user)
            ->get(route('siswa.index'))
            ->assertOk()
            ->assertDontSee('Siswa Tanpa Cakupan')
            ->assertViewHas('siswas', fn ($siswas): bool => $siswas->total() === 0)
            ->assertViewHas('schools', fn ($schools): bool => $schools->isEmpty());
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

    private function seedStudentRoles(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    private function userWithRoles(string ...$roles): User
    {
        $user = User::factory()->create();

        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function assignWaliRombel(User $wali, Sekolah $school): Rombel
    {
        $tahunAjaran = TahunAjaran::factory()->for($school)->create(['status' => 'aktif']);
        $semester = Semester::factory()->for($tahunAjaran)->create(['status' => 'aktif']);
        $kelas = Kelas::factory()->for($school->jenjang)->create();
        $jabatan = Jabatan::factory()->for($school->jenjang)->create([
            'nama_jabatan' => 'Wali Kelas',
        ]);
        $assignment = UserJabatan::factory()
            ->for($wali, 'user')
            ->for($jabatan, 'jabatan')
            ->for($school)
            ->for($semester)
            ->create(['status' => 'aktif']);

        return Rombel::factory()
            ->for($school)
            ->for($kelas)
            ->for($semester)
            ->create(['user_jabatan_id' => $assignment->getKey()]);
    }
}
