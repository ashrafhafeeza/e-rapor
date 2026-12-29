<?php

namespace Tests\Feature\Assessment;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assignment\Models\MapelRombel;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Assignment\Models\PenugasanGuru;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruMapelAssessmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_views_assigned_students_saves_grades_and_updates_kkm(): void
    {
        $data = $this->assessmentData();
        $member = AnggotaRombel::factory()
            ->for($data['rombel'])
            ->for($data['student'])
            ->create();
        $components = [
            KomponenPenilaian::factory()->for($data['jenjang'])->create([
                'nama_komponen' => 'Tugas',
                'bobot' => '60.00',
            ]),
            KomponenPenilaian::factory()->for($data['jenjang'])->create([
                'nama_komponen' => 'Ujian',
                'bobot' => '40.00',
            ]),
        ];
        $data['mapelRombel']->update([
            'nilai_kkm' => '80.00',
            'status_kkm' => 'aktif',
        ]);

        $this->actingAs($data['teacherUser'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Guru Mapel')
            ->assertSee($data['mapel']->nama_mapel)
            ->assertSee('Kegiatan Mengajar')
            ->assertSee('Mengajar Saya')
            ->assertSee('Data Siswa')
            ->assertSee('Kelola Nilai')
            ->assertSee('Kelola KKM')
            ->assertSee('Data Nilai Siswa')
            ->assertSee(route('guru-mapel.jadwal.index'))
            ->assertSee(route('guru-mapel.data-siswa.index'))
            ->assertSee(route('guru-mapel.input-nilai.index'))
            ->assertSee(route('guru-mapel.kkm.index'))
            ->assertSee(route('guru-mapel.data-nilai.index'));

        $this->actingAs($data['teacherUser'])
            ->get(route('guru-mapel.jadwal.index'))
            ->assertOk()
            ->assertSee('Mengajar Saya')
            ->assertSee($data['mapel']->nama_mapel)
            ->assertSee($data['rombel']->nama_rombel);

        $this->actingAs($data['teacherUser'])
            ->get(route('guru-mapel.data-siswa.index', ['q' => 'Siswa Nilai']))
            ->assertOk()
            ->assertSee($data['student']->nama)
            ->assertSee('12345');

        $this->actingAs($data['teacherUser'])
            ->get(route('guru-mapel.input-nilai.index', ['penugasan' => $data['mengajar']->id]))
            ->assertOk()
            ->assertSee('Penugasan Mengajar')
            ->assertSee('Tugas')
            ->assertSee('Ujian')
            ->assertSee('Siswa Nilai')
            ->assertSee('Belum Lengkap');

        $this->actingAs($data['teacherUser'])
            ->post(route('guru-mapel.input-nilai.store'), [
                'penugasan' => $data['mengajar']->id,
                'nilai' => [
                    $member->id => [
                        $components[0]->id => '80.50',
                        $components[1]->id => '90',
                    ],
                ],
            ])
            ->assertRedirect(route('guru-mapel.input-nilai.index', ['penugasan' => $data['mengajar']->id]));

        $this->assertDatabaseHas('nilai', [
            'mengajar_id' => $data['mengajar']->id,
            'anggota_rombel_id' => $member->id,
        ]);
        $this->assertDatabaseHas('detail_nilai', [
            'komponen_penilaian_id' => $components[0]->id,
            'nilai' => '80.50',
        ]);
        $this->assertDatabaseHas('detail_nilai', [
            'komponen_penilaian_id' => $components[1]->id,
            'nilai' => '90.00',
        ]);

        $this->actingAs($data['teacherUser'])
            ->get(route('guru-mapel.data-nilai.index', ['penugasan' => $data['mengajar']->id]))
            ->assertOk()
            ->assertSee('84,30')
            ->assertSee('Tuntas')
            ->assertSee('B');

        $this->actingAs($data['teacherUser'])
            ->get(route('guru-mapel.kkm.index'))
            ->assertOk()
            ->assertSee($data['mapel']->nama_mapel)
            ->assertSee('80.00');

        $this->actingAs($data['teacherUser'])
            ->put(route('guru-mapel.kkm.update', $data['mengajar']), ['nilai_kkm' => '82.50'])
            ->assertRedirect(route('guru-mapel.kkm.index'));

        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $data['mapelRombel']->id,
            'nilai_kkm' => '82.50',
            'status_kkm' => 'aktif',
        ]);

        $this->actingAs($data['teacherUser'])
            ->patch(route('guru-mapel.kkm.status', $data['mengajar']), ['status_kkm' => 'nonaktif'])
            ->assertRedirect(route('guru-mapel.kkm.index'));

        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $data['mapelRombel']->id,
            'nilai_kkm' => '82.50',
            'status_kkm' => 'nonaktif',
        ]);

        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($data['jenjang']->getKey(), ['status' => 'aktif']);

        $this->actingAs($waka)
            ->put(route('komponen-penilaian.update', $components[0]), [
                'nama_komponen' => 'Tugas Baru',
                'bobot' => '50.00',
                'keterangan' => null,
            ])
            ->assertSessionHasErrors('komponen_penilaian');

        $this->actingAs($waka)
            ->delete(route('komponen-penilaian.destroy', $components[0]))
            ->assertSessionHasErrors('komponen_penilaian');

        $this->assertDatabaseHas('komponen_penilaian', [
            'id' => $components[0]->id,
            'nama_komponen' => 'Tugas',
            'bobot' => '60.00',
        ]);
    }

    public function test_teacher_cannot_access_another_teachers_assignment(): void
    {
        $data = $this->assessmentData();
        $otherTeacher = User::factory()->create();
        $otherTeacher->assignRole('Guru Mapel');
        $otherGuru = Guru::factory()->for($otherTeacher)->for($data['school'])->create();
        $otherAssignment = PenugasanGuru::factory()
            ->for($otherGuru)
            ->for($data['school'])
            ->for($data['semester'])
            ->create();
        $otherRombel = Rombel::factory()
            ->for($data['school'])
            ->for($data['rombel']->kelas)
            ->for($data['semester'])
            ->create(['nama_rombel' => 'VII-B']);
        $otherMapelRombel = MapelRombel::factory()
            ->for($data['mapel'])
            ->for($otherRombel)
            ->for($data['semester'])
            ->create(['status' => 'aktif']);
        $otherMengajar = Mengajar::factory()
            ->for($otherAssignment, 'penugasanGuru')
            ->for($otherMapelRombel, 'mapelRombel')
            ->create();

        $this->actingAs($data['teacherUser'])
            ->get(route('guru-mapel.input-nilai.index', ['penugasan' => $otherMengajar->id]))
            ->assertNotFound();

        $this->actingAs($data['teacherUser'])
            ->put(route('guru-mapel.kkm.update', $otherMengajar), ['nilai_kkm' => '90'])
            ->assertNotFound();

        $this->actingAs($data['teacherUser'])
            ->post(route('guru-mapel.input-nilai.store'), [
                'penugasan' => $otherMengajar->id,
                'nilai' => [1 => [1 => '80']],
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $otherMapelRombel->id,
            'nilai_kkm' => null,
        ]);
        $this->assertDatabaseCount('nilai', 0);
        $this->assertDatabaseCount('detail_nilai', 0);
    }

    public function test_teacher_can_create_kkm_for_an_unconfigured_assignment(): void
    {
        $data = $this->assessmentData();

        $this->actingAs($data['teacherUser'])
            ->post(route('guru-mapel.kkm.store'), [
                'penugasan' => $data['mengajar']->id,
                'nilai_kkm' => '75.00',
            ])
            ->assertRedirect(route('guru-mapel.kkm.index'))
            ->assertSessionHas('status', 'KKM berhasil ditambahkan.');

        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $data['mapelRombel']->id,
            'nilai_kkm' => '75.00',
            'status_kkm' => 'aktif',
        ]);

        $this->actingAs($data['teacherUser'])
            ->post(route('guru-mapel.kkm.store'), [
                'penugasan' => $data['mengajar']->id,
                'nilai_kkm' => '82.00',
            ])
            ->assertSessionHasErrors('penugasan');

        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $data['mapelRombel']->id,
            'nilai_kkm' => '75.00',
            'status_kkm' => 'aktif',
        ]);
    }

    public function test_teacher_cannot_activate_kkm_before_setting_its_value(): void
    {
        $data = $this->assessmentData();

        $this->actingAs($data['teacherUser'])
            ->patch(route('guru-mapel.kkm.status', $data['mengajar']), ['status_kkm' => 'aktif'])
            ->assertSessionHasErrors('status_kkm');

        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $data['mapelRombel']->id,
            'nilai_kkm' => null,
            'status_kkm' => 'nonaktif',
        ]);
    }

    public function test_teacher_does_not_see_students_from_a_mismatched_school_assignment(): void
    {
        $data = $this->assessmentData();
        $otherSchool = Sekolah::factory()->for($data['jenjang'])->create();
        $otherYear = TahunAjaran::factory()->for($otherSchool)->create(['status' => 'aktif']);
        $otherSemester = Semester::factory()->for($otherYear)->create(['status' => 'aktif']);
        $otherRombel = Rombel::factory()
            ->for($otherSchool)
            ->for($data['rombel']->kelas)
            ->for($otherSemester)
            ->create(['nama_rombel' => 'VII-Z']);
        $otherMapelRombel = MapelRombel::factory()
            ->for($data['mapel'])
            ->for($otherRombel)
            ->for($otherSemester)
            ->create(['status' => 'aktif']);
        Mengajar::factory()
            ->for($data['mengajar']->penugasanGuru, 'penugasanGuru')
            ->for($otherMapelRombel, 'mapelRombel')
            ->create();
        $otherStudent = Siswa::factory()->for($otherSchool)->create(['nama' => 'Siswa Sekolah Lain']);
        AnggotaRombel::factory()
            ->for($otherRombel)
            ->for($otherStudent)
            ->create();

        $this->actingAs($data['teacherUser'])
            ->get(route('guru-mapel.data-siswa.index'))
            ->assertOk()
            ->assertDontSee('Siswa Sekolah Lain')
            ->assertDontSee('VII-Z');
    }

    public function test_user_without_grade_permission_cannot_view_teacher_assessment_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('guru-mapel.jadwal.index'))
            ->assertForbidden();
    }

    public function test_teacher_student_names_are_escaped_in_the_student_list(): void
    {
        $data = $this->assessmentData();
        $student = Siswa::factory()->for($data['school'])->create([
            'nama' => '<script>alert(1)</script>',
        ]);
        AnggotaRombel::factory()
            ->for($data['rombel'])
            ->for($student)
            ->create();

        $this->actingAs($data['teacherUser'])
            ->get(route('guru-mapel.data-siswa.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_scores_require_a_total_component_weight_of_one_hundred_percent(): void
    {
        $data = $this->assessmentData();
        $member = AnggotaRombel::factory()
            ->for($data['rombel'])
            ->for($data['student'])
            ->create();
        $component = KomponenPenilaian::factory()->for($data['jenjang'])->create([
            'bobot' => '90.00',
        ]);

        $this->actingAs($data['teacherUser'])
            ->post(route('guru-mapel.input-nilai.store'), [
                'penugasan' => $data['mengajar']->id,
                'nilai' => [$member->id => [$component->id => '80']],
            ])
            ->assertSessionHasErrors('komponen_penilaian');

        $this->assertDatabaseCount('nilai', 0);
        $this->assertDatabaseCount('detail_nilai', 0);
    }

    public function test_out_of_range_scores_are_rejected_without_persisting_values(): void
    {
        $data = $this->assessmentData();
        $member = AnggotaRombel::factory()
            ->for($data['rombel'])
            ->for($data['student'])
            ->create();
        $component = KomponenPenilaian::factory()->for($data['jenjang'])->create([
            'bobot' => '100.00',
        ]);

        $this->actingAs($data['teacherUser'])
            ->post(route('guru-mapel.input-nilai.store'), [
                'penugasan' => $data['mengajar']->id,
                'nilai' => [$member->id => [$component->id => '101']],
            ])
            ->assertSessionHasErrors('nilai.'.$member->id.'.'.$component->id);

        $this->assertDatabaseCount('nilai', 0);
        $this->assertDatabaseCount('detail_nilai', 0);
    }

    /**
     * @return array{
     *     jenjang: Jenjang,
     *     teacherUser: User,
     *     school: Sekolah,
     *     semester: Semester,
     *     rombel: Rombel,
     *     student: Siswa,
     *     mapel: Mapel,
     *     mapelRombel: MapelRombel,
     *     mengajar: Mengajar
     * }
     */
    private function assessmentData(): array
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $teacherUser = User::factory()->create();
        $teacherUser->assignRole('Guru Mapel');
        $school = Sekolah::factory()->for($jenjang)->create();
        $guru = Guru::factory()->for($teacherUser)->for($school)->create();
        $tahunAjaran = TahunAjaran::factory()->for($school)->create(['status' => 'aktif']);
        $semester = Semester::factory()->for($tahunAjaran)->create(['status' => 'aktif']);
        $class = Kelas::factory()->for($jenjang)->create();
        $rombel = Rombel::factory()
            ->for($school)
            ->for($class)
            ->for($semester)
            ->create();
        $student = Siswa::factory()->for($school)->create([
            'nama' => 'Siswa Nilai',
            'nis' => '12345',
        ]);
        $category = KategoriMapel::factory()->for($jenjang)->create();
        $mapel = Mapel::factory()->for($category)->create();
        $assignment = PenugasanGuru::factory()
            ->for($guru)
            ->for($school)
            ->for($semester)
            ->create();
        $mapelRombel = MapelRombel::factory()
            ->for($mapel)
            ->for($rombel)
            ->for($semester)
            ->create();
        $mengajar = Mengajar::factory()
            ->for($assignment, 'penugasanGuru')
            ->for($mapelRombel, 'mapelRombel')
            ->create();

        return compact('jenjang', 'teacherUser', 'school', 'semester', 'rombel', 'student', 'mapel', 'mapelRombel', 'mengajar');
    }
}
