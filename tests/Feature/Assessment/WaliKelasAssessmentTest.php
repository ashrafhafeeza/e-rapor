<?php

namespace Tests\Feature\Assessment;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assessment\Models\Nilai;
use App\Domains\Assignment\Models\MapelRombel;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Assignment\Models\PenugasanGuru;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasAssessmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_sees_weighted_student_grades_and_component_completeness(): void
    {
        $data = $this->assessmentData();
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

        $completeMember = $this->createMember($data['rombel'], $data['school'], 'Siswa Lengkap', '10001');
        $completeGrade = Nilai::factory()
            ->for($data['mengajar'], 'mengajar')
            ->for($completeMember, 'anggotaRombel')
            ->create();
        $completeGrade->detailNilai()->createMany([
            ['komponen_penilaian_id' => $components[0]->id, 'nilai' => '80.00'],
            ['komponen_penilaian_id' => $components[1]->id, 'nilai' => '90.00'],
        ]);

        $partialMember = $this->createMember($data['rombel'], $data['school'], 'Siswa Sebagian', '10002');
        $partialGrade = Nilai::factory()
            ->for($data['mengajar'], 'mengajar')
            ->for($partialMember, 'anggotaRombel')
            ->create();
        $partialGrade->detailNilai()->create([
            'komponen_penilaian_id' => $components[0]->id,
            'nilai' => '75.00',
        ]);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.data-nilai.index'))
            ->assertOk()
            ->assertSee('Siswa Lengkap')
            ->assertSee('Siswa Sebagian')
            ->assertSee('84,00')
            ->assertSee('Tuntas')
            ->assertSee('Belum Lengkap');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.verifikasi-nilai.index'))
            ->assertOk()
            ->assertSee('1 dari 1 mata pelajaran lengkap')
            ->assertSee('0 dari 1 mata pelajaran lengkap')
            ->assertSee('Belum lengkap')
            ->assertSee('Bahasa Indonesia');
    }

    public function test_wali_search_returns_only_matching_active_students(): void
    {
        $data = $this->assessmentData();
        $this->createMember($data['rombel'], $data['school'], 'Siswa Dicari', '20001');
        $this->createMember($data['rombel'], $data['school'], 'Siswa Lain', '20002');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.data-nilai.index', ['q' => 'Dicari']))
            ->assertOk()
            ->assertSee('Siswa Dicari')
            ->assertDontSee('Siswa Lain');
    }

    public function test_wali_cannot_open_another_walis_classroom(): void
    {
        $data = $this->assessmentData();
        $otherWali = User::factory()->create();
        $otherWali->assignRole('Wali Kelas');
        $otherAssignment = UserJabatan::factory()
            ->for($otherWali, 'user')
            ->for($data['jabatan'], 'jabatan')
            ->for($data['school'])
            ->for($data['semester'])
            ->create();
        $otherRombel = Rombel::factory()
            ->for($data['school'])
            ->for($data['kelas'])
            ->for($data['semester'])
            ->create([
                'nama_rombel' => '1-B',
                'user_jabatan_id' => $otherAssignment->id,
            ]);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.data-nilai.index', ['rombel_id' => $otherRombel->id]))
            ->assertNotFound();
    }

    public function test_wali_without_an_active_classroom_sees_empty_states(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $wali = User::factory()->create();
        $wali->assignRole('Wali Kelas');

        $this->actingAs($wali)
            ->get(route('wali-kelas.data-nilai.index'))
            ->assertOk()
            ->assertSee('Belum ada rombel untuk ditampilkan');

        $this->actingAs($wali)
            ->get(route('wali-kelas.verifikasi-nilai.index'))
            ->assertOk()
            ->assertSee('Belum ada rombel untuk diverifikasi');
    }

    public function test_user_without_wali_role_is_forbidden_even_with_grade_permission(): void
    {
        $data = $this->assessmentData();
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');

        $this->assertTrue($waka->can('grades.view'));

        $this->actingAs($waka)
            ->get(route('wali-kelas.verifikasi-nilai.index'))
            ->assertForbidden();
    }

    public function test_user_without_grade_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('wali-kelas.data-nilai.index'))
            ->assertForbidden();
    }

    public function test_student_names_are_escaped_in_wali_grade_results(): void
    {
        $data = $this->assessmentData();
        $this->createMember($data['rombel'], $data['school'], '<script>alert(1)</script>', '30001');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.data-nilai.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_search_rejects_values_longer_than_one_hundred_characters(): void
    {
        $data = $this->assessmentData();

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.data-nilai.index', ['q' => str_repeat('x', 101)]))
            ->assertSessionHasErrors('q');
    }

    /**
     * @return array{
     *     wali: User,
     *     school: Sekolah,
     *     jenjang: Jenjang,
     *     semester: Semester,
     *     kelas: Kelas,
     *     rombel: Rombel,
     *     jabatan: Jabatan,
     *     mapelRombel: MapelRombel,
     *     mengajar: Mengajar
     * }
     */
    private function assessmentData(): array
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $school = Sekolah::factory()->for($jenjang)->create();
        $year = TahunAjaran::factory()->for($school)->create(['status' => 'aktif']);
        $semester = Semester::factory()->for($year)->create(['status' => 'aktif']);
        $kelas = Kelas::factory()->for($jenjang)->create();
        $wali = User::factory()->create();
        $wali->assignRole('Wali Kelas');
        $jabatan = Jabatan::factory()->for($jenjang)->create(['nama_jabatan' => 'Wali Kelas']);
        $waliAssignment = UserJabatan::factory()
            ->for($wali, 'user')
            ->for($jabatan, 'jabatan')
            ->for($school)
            ->for($semester)
            ->create();
        $rombel = Rombel::factory()
            ->for($school)
            ->for($kelas)
            ->for($semester)
            ->create([
                'nama_rombel' => '1-A',
                'user_jabatan_id' => $waliAssignment->id,
            ]);

        $teacherUser = User::factory()->create();
        $teacher = Guru::factory()->for($teacherUser)->for($school)->create();
        $teacherAssignment = PenugasanGuru::factory()
            ->for($teacher)
            ->for($school)
            ->for($semester)
            ->create();
        $category = KategoriMapel::factory()->for($jenjang)->create();
        $mapel = Mapel::factory()->for($category)->create([
            'nama_mapel' => 'Bahasa Indonesia',
            'status' => 'aktif',
        ]);
        $mapelRombel = MapelRombel::factory()
            ->for($mapel)
            ->for($rombel)
            ->for($semester)
            ->create();
        $mengajar = Mengajar::factory()
            ->for($teacherAssignment, 'penugasanGuru')
            ->for($mapelRombel, 'mapelRombel')
            ->create();

        return compact('wali', 'school', 'jenjang', 'semester', 'kelas', 'rombel', 'jabatan', 'mapelRombel', 'mengajar');
    }

    private function createMember(Rombel $rombel, Sekolah $school, string $name, string $nis): AnggotaRombel
    {
        $student = Siswa::factory()->for($school)->create([
            'nama' => $name,
            'nis' => $nis,
        ]);

        return AnggotaRombel::factory()
            ->for($rombel)
            ->for($student)
            ->create();
    }
}
