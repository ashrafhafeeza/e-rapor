<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicPeriodAndClassManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_manage_years_with_one_active_year_per_school(): void
    {
        $jenjang = $this->jenjang('SD');
        $user = $this->wakaFor($jenjang);
        $school = Sekolah::factory()->for($jenjang)->create();
        $otherSchool = Sekolah::factory()->for($jenjang)->create();
        $firstYear = TahunAjaran::factory()->for($school)->create([
            'nama_tahun_ajaran' => '2024/2025',
            'status' => 'aktif',
        ]);
        $secondYear = TahunAjaran::factory()->for($school)->create([
            'nama_tahun_ajaran' => '2025/2026',
            'status' => 'nonaktif',
        ]);
        $otherSchoolYear = TahunAjaran::factory()->for($otherSchool)->create([
            'nama_tahun_ajaran' => '2024/2025',
            'status' => 'aktif',
        ]);
        $oldSemester = Semester::factory()->for($firstYear)->create([
            'nama_semester' => 'Ganjil',
            'status' => 'aktif',
        ]);

        $this->actingAs($user)
            ->post(route('tahun-ajaran.activate', $secondYear))
            ->assertRedirect(route('tahun-ajaran.index', ['sekolah_id' => $school->id]));

        $this->assertDatabaseHas('tahun_ajaran', ['id' => $firstYear->id, 'status' => 'nonaktif']);
        $this->assertDatabaseHas('tahun_ajaran', ['id' => $secondYear->id, 'status' => 'aktif']);
        $this->assertDatabaseHas('tahun_ajaran', ['id' => $otherSchoolYear->id, 'status' => 'aktif']);
        $this->assertDatabaseHas('semester', ['id' => $oldSemester->id, 'status' => 'nonaktif']);

        $this->actingAs($user)->delete(route('tahun-ajaran.destroy', $secondYear))
            ->assertSessionHasErrors('tahun_ajaran');
        $this->actingAs($user)->delete(route('tahun-ajaran.destroy', $firstYear))
            ->assertSessionHasErrors('tahun_ajaran');
        $this->actingAs($user)->delete(route('semester.destroy', $oldSemester))
            ->assertRedirect(route('semester.index', ['tahun_ajaran_id' => $firstYear->id]));
        $this->actingAs($user)->delete(route('tahun-ajaran.destroy', $firstYear))
            ->assertRedirect(route('tahun-ajaran.index', ['sekolah_id' => $school->id]));
    }

    public function test_year_creation_is_scoped_to_assigned_jenjang_and_success_closes_the_form(): void
    {
        $jenjang = $this->jenjang('SD');
        $otherJenjang = $this->jenjang('SMP');
        $user = $this->wakaFor($jenjang);
        $school = Sekolah::factory()->for($jenjang)->create();
        $foreignSchool = Sekolah::factory()->for($otherJenjang)->create();

        $this->actingAs($user)->post(route('tahun-ajaran.store'), [
            'sekolah_id' => $school->id,
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ])->assertRedirect(route('tahun-ajaran.index', ['sekolah_id' => $school->id]));

        $year = TahunAjaran::query()->where('sekolah_id', $school->id)->firstOrFail();
        $this->assertSame('nonaktif', $year->status);
        $this->actingAs($user)->put(route('tahun-ajaran.update', $year), [
            'nama_tahun_ajaran' => '2027/2028',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ])->assertRedirect(route('tahun-ajaran.index', ['sekolah_id' => $school->id]));

        $this->actingAs($user)->get(route('tahun-ajaran.index', ['sekolah_id' => $school->id]))
            ->assertOk()
            ->assertSee('data-restore-input="false"', false)
            ->assertSee('2027/2028');

        $this->actingAs($user)->post(route('tahun-ajaran.store'), [
            'sekolah_id' => $foreignSchool->id,
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ])->assertSessionHasErrors('sekolah_id');

        $this->assertDatabaseCount('tahun_ajaran', 1);
    }

    public function test_semesters_must_fit_the_year_and_only_one_can_be_active(): void
    {
        $jenjang = $this->jenjang('SD');
        $user = $this->wakaFor($jenjang);
        $school = Sekolah::factory()->for($jenjang)->create();
        $year = TahunAjaran::factory()->for($school)->create([
            'nama_tahun_ajaran' => '2025/2026',
            'status' => 'aktif',
        ]);
        $inactiveYear = TahunAjaran::factory()->for($school)->create([
            'nama_tahun_ajaran' => '2026/2027',
            'status' => 'nonaktif',
        ]);
        $inactiveSemester = Semester::factory()->for($inactiveYear)->create();

        $this->actingAs($user)
            ->post(route('semester.activate', $inactiveSemester))
            ->assertSessionHasErrors('semester');

        $this->actingAs($user)->post(route('semester.store'), [
            'tahun_ajaran_id' => $year->id,
            'nama_semester' => 'Di luar tahun ajaran',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ])->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseMissing('semester', ['nama_semester' => 'Di luar tahun ajaran']);

        $firstSemester = Semester::factory()->for($year)->create([
            'nama_semester' => 'Ganjil',
            'status' => 'nonaktif',
        ]);
        $secondSemester = Semester::factory()->for($year)->create([
            'nama_semester' => 'Genap',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-06-30',
            'status' => 'nonaktif',
        ]);
        $this->actingAs($user)->put(route('semester.update', $firstSemester), [
            'nama_semester' => 'Semester Ganjil',
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => '2025-12-31',
        ])->assertRedirect(route('semester.index', ['tahun_ajaran_id' => $year->id]));

        $firstSemester->refresh();
        $this->assertSame('Semester Ganjil', $firstSemester->nama_semester);

        $this->actingAs($user)
            ->post(route('semester.activate', $firstSemester))
            ->assertRedirect(route('semester.index', ['tahun_ajaran_id' => $year->id]));
        $this->actingAs($user)
            ->post(route('semester.activate', $secondSemester))
            ->assertRedirect(route('semester.index', ['tahun_ajaran_id' => $year->id]));

        $this->assertDatabaseHas('semester', ['id' => $firstSemester->id, 'status' => 'nonaktif']);
        $this->assertDatabaseHas('semester', ['id' => $secondSemester->id, 'status' => 'aktif']);
        $this->actingAs($user)->get(route('semester.index', ['tahun_ajaran_id' => $year->id]))
            ->assertOk()
            ->assertSee('Semester Ganjil')
            ->assertSee('Genap');
    }

    public function test_classes_are_scoped_and_limited_to_their_jenjang_levels(): void
    {
        $jenjang = $this->jenjang('SD');
        $otherJenjang = $this->jenjang('SMP');
        $user = $this->wakaFor($jenjang);
        $class = Kelas::factory()->for($jenjang)->create(['tingkat' => 1]);
        $foreignClass = Kelas::factory()->for($otherJenjang)->create(['tingkat' => 7]);

        $this->actingAs($user)->get(route('kelas.index'))
            ->assertOk()
            ->assertSee('Nama Kelas')
            ->assertSee('Jenjang')
            ->assertSee('Kelas 1')
            ->assertDontSee('Kelas 7');

        $this->actingAs($user)->post(route('kelas.store'), [
            'nama_kelas' => 'Kelas VI',
            'jenjang_id' => $jenjang->id,
            'tingkat' => 6,
            'status' => 'aktif',
        ])->assertRedirect(route('kelas.index'));

        $createdClass = Kelas::query()->where('jenjang_id', $jenjang->id)->where('tingkat', 6)->firstOrFail();
        $this->assertModelExists($createdClass);
        $this->assertSame('Kelas VI', $createdClass->nama_kelas);

        $this->actingAs($user)->post(route('kelas.store'), [
            'nama_kelas' => 'Kelas VII',
            'jenjang_id' => $jenjang->id,
            'tingkat' => 7,
            'status' => 'aktif',
        ])->assertSessionHasErrors('tingkat');

        $this->actingAs($user)->put(route('kelas.update', $class), [
            'nama_kelas' => 'Kelas II',
            'jenjang_id' => $jenjang->id,
            'tingkat' => 2,
            'status' => 'aktif',
        ])->assertRedirect(route('kelas.index'));
        $this->assertDatabaseHas('kelas', ['id' => $class->id, 'tingkat' => 2, 'nama_kelas' => 'Kelas II']);

        $this->actingAs($user)->put(route('kelas.update', $foreignClass), [
            'nama_kelas' => 'Kelas III',
            'jenjang_id' => $jenjang->id,
            'tingkat' => 3,
            'status' => 'aktif',
        ])->assertNotFound();
    }

    public function test_rombels_reject_mismatched_periods_and_preserve_assignments(): void
    {
        $jenjang = $this->jenjang('SD');
        $user = $this->wakaFor($jenjang);
        $school = Sekolah::factory()->for($jenjang)->create();
        $otherSchool = Sekolah::factory()->for($jenjang)->create();
        $year = TahunAjaran::factory()->for($school)->create(['nama_tahun_ajaran' => '2025/2026']);
        $otherYear = TahunAjaran::factory()->for($otherSchool)->create(['nama_tahun_ajaran' => '2025/2026']);
        $semester = Semester::factory()->for($year)->create();
        $foreignSemester = Semester::factory()->for($otherYear)->create();
        $class = Kelas::factory()->for($jenjang)->create(['tingkat' => 1]);
        $nextClass = Kelas::factory()->for($jenjang)->create([
            'tingkat' => 2,
            'nama_kelas' => 'Kelas 2',
        ]);
        $teacher = User::factory()->create();
        $teacher->assignRole('Wali Kelas');
        Guru::factory()->for($school)->for($teacher)->create();
        $otherSchoolTeacher = User::factory()->create();
        $otherSchoolTeacher->assignRole('Wali Kelas');
        Guru::factory()->for($otherSchool)->for($otherSchoolTeacher)->create();
        $nextTeacher = User::factory()->create();
        $nextTeacher->assignRole('Wali Kelas');
        Guru::factory()->for($school)->for($nextTeacher)->create();
        Jabatan::factory()->for($jenjang)->create([
            'kode_jabatan' => 'WLAS',
            'nama_jabatan' => 'Wali Kelas',
        ]);

        $this->actingAs($user)->post(route('rombel.store'), [
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester_id' => $foreignSemester->id,
            'wali_kelas_user_id' => $teacher->id,
            'nama_rombel' => '1A',
            'status' => 'aktif',
        ])->assertSessionHasErrors('semester_id');

        $this->assertDatabaseCount('rombel', 0);

        $this->actingAs($user)->post(route('rombel.store'), [
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester_id' => $semester->id,
            'wali_kelas_user_id' => $otherSchoolTeacher->id,
            'nama_rombel' => '1A',
            'status' => 'aktif',
        ])->assertSessionHasErrors('wali_kelas_user_id');

        $this->actingAs($user)->post(route('rombel.store'), [
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester_id' => $semester->id,
            'wali_kelas_user_id' => $teacher->id,
            'nama_rombel' => '1A',
            'status' => 'aktif',
        ])->assertRedirect(route('rombel.index', [
            'sekolah_id' => $school->id,
            'semester_id' => $semester->id,
        ]));

        $rombel = Rombel::query()->where('nama_rombel', '1A')->firstOrFail();
        $this->assertDatabaseHas('rombel', ['id' => $rombel->id, 'kapasitas' => 36]);
        $assignment = UserJabatan::query()->findOrFail($rombel->user_jabatan_id);
        $this->assertSame($teacher->id, $assignment->user_id);

        $nextYear = TahunAjaran::factory()->for($school)->create([
            'nama_tahun_ajaran' => '2026/2027',
            'status' => 'aktif',
        ]);
        $nextSemester = Semester::factory()->for($nextYear)->create([
            'nama_semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $this->actingAs($user)->put(route('rombel.update', $rombel), [
            'kelas_id' => $nextClass->id,
            'tahun_ajaran_id' => $nextYear->id,
            'semester_id' => $nextSemester->id,
            'wali_kelas_user_id' => $nextTeacher->id,
            'nama_rombel' => '1A Percontohan',
            'status' => 'aktif',
        ])->assertRedirect(route('rombel.index', [
            'sekolah_id' => $school->id,
            'semester_id' => $nextSemester->id,
        ]));
        $this->assertDatabaseHas('rombel', [
            'id' => $rombel->id,
            'nama_rombel' => '1A Percontohan',
            'kelas_id' => $nextClass->id,
            'semester_id' => $nextSemester->id,
            'kapasitas' => 36,
        ]);
        $this->assertDatabaseHas('user_jabatan', ['id' => $assignment->id, 'status' => 'nonaktif']);
        $newAssignment = UserJabatan::query()->where('id', '!=', $assignment->id)->latest('id')->firstOrFail();
        $this->assertSame($nextTeacher->id, $newAssignment->user_id);
        $this->actingAs($user)->get(route('rombel.index', [
            'sekolah_id' => $school->id,
            'semester_id' => $nextSemester->id,
        ]))->assertOk()
            ->assertSee('1A Percontohan')
            ->assertSee('Tahun Ajaran')
            ->assertSee('Wali Kelas')
            ->assertDontSee('name="kapasitas"', false);

        $this->actingAs($user)->put(route('kelas.update', $nextClass), [
            'nama_kelas' => $nextClass->nama_kelas,
            'jenjang_id' => $jenjang->id,
            'tingkat' => 3,
            'status' => 'aktif',
        ])->assertSessionHasErrors('kelas');
        $this->assertDatabaseHas('kelas', ['id' => $nextClass->id, 'tingkat' => 2]);

        $this->actingAs($user)->put(route('kelas.update', $nextClass), [
            'nama_kelas' => $nextClass->nama_kelas,
            'jenjang_id' => $jenjang->id,
            'tingkat' => 2,
            'status' => 'nonaktif',
        ])->assertRedirect(route('kelas.index'));
        $this->assertDatabaseHas('kelas', ['id' => $nextClass->id, 'tingkat' => 2, 'status' => 'nonaktif']);

        $this->actingAs($user)->delete(route('kelas.destroy', $nextClass))
            ->assertSessionHasErrors('kelas');

        $assignment = UserJabatan::factory()->create([
            'user_id' => $user->id,
            'jabatan_id' => Jabatan::factory()->create()->id,
            'sekolah_id' => $school->id,
            'semester_id' => $nextSemester->id,
        ]);
        $rombel->update(['user_jabatan_id' => $assignment->id]);

        $this->actingAs($user)->delete(route('rombel.destroy', $rombel))
            ->assertRedirect(route('rombel.index', [
                'sekolah_id' => $school->id,
                'semester_id' => $nextSemester->id,
            ]));

        $this->assertModelMissing($rombel);
        $this->assertDatabaseHas('user_jabatan', ['id' => $assignment->id, 'status' => 'nonaktif']);
    }

    public function test_legacy_rombel_without_wali_kelas_still_renders_and_accepts_edits(): void
    {
        $jenjang = $this->jenjang('SD');
        $user = $this->wakaFor($jenjang);
        $school = Sekolah::factory()->for($jenjang)->create();
        $year = TahunAjaran::factory()->for($school)->create(['nama_tahun_ajaran' => '2025/2026']);
        $semester = Semester::factory()->for($year)->create();
        $class = Kelas::factory()->for($jenjang)->create(['tingkat' => 1]);
        $rombel = Rombel::factory()->for($school)->for($class)->for($semester)->create([
            'nama_rombel' => '1A',
            'user_jabatan_id' => null,
        ]);

        $this->actingAs($user)->get(route('rombel.index'))
            ->assertOk()
            ->assertSee('Ubah rombel 1A')
            ->assertSee('data-academic-form-modal', false);

        $this->actingAs($user)->put(route('rombel.update', $rombel), [
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester_id' => $semester->id,
            'nama_rombel' => '1A Revisi',
            'status' => 'aktif',
        ])->assertRedirect(route('rombel.index', [
            'sekolah_id' => $school->id,
            'semester_id' => $semester->id,
        ]));

        $this->assertDatabaseHas('rombel', [
            'id' => $rombel->id,
            'nama_rombel' => '1A Revisi',
            'user_jabatan_id' => null,
        ]);
    }

    public function test_waka_without_assignment_sees_no_foreign_school_data_and_other_roles_are_forbidden(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $jenjang = $this->jenjang('SD');
        $school = Sekolah::factory()->for($jenjang)->create(['nama_sekolah' => 'Sekolah Privat']);
        TahunAjaran::factory()->for($school)->create(['nama_tahun_ajaran' => '2025/2026']);
        $unassignedWaka = User::factory()->create();
        $unassignedWaka->assignRole('Waka Kurikulum');

        $this->actingAs($unassignedWaka)->get(route('tahun-ajaran.index'))
            ->assertOk()
            ->assertDontSee('Sekolah Privat');

        $otherRole = User::factory()->create();
        $otherRole->assignRole('Yayasan');

        $this->actingAs($otherRole)->get(route('tahun-ajaran.index'))->assertForbidden();
        $this->actingAs($otherRole)->get(route('semester.index'))->assertForbidden();
        $this->actingAs($otherRole)->get(route('kelas.index'))->assertForbidden();
        $this->actingAs($otherRole)->get(route('rombel.index'))->assertForbidden();
    }

    private function wakaFor(Jenjang $jenjang): User
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $user = User::factory()->create();
        $user->assignRole('Waka Kurikulum');
        $user->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $user;
    }

    private function jenjang(string $kode): Jenjang
    {
        return Jenjang::factory()->create([
            'kode_jenjang' => $kode,
            'nama_jenjang' => $kode,
        ]);
    }
}
