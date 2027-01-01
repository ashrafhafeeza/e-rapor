<?php

namespace Tests\Feature\Assignment;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\ReportCard\Concerns\CreatesReportCardWorkflow;
use Tests\TestCase;

class KepalaSekolahAssignmentTest extends TestCase
{
    use CreatesReportCardWorkflow;
    use RefreshDatabase;

    public function test_waka_can_assign_a_kepsek_with_school_and_semester_dates(): void
    {
        $data = $this->assignmentData();

        $this->actingAs($data['waka'])
            ->get(route('penugasan-kepala-sekolah.index'))
            ->assertOk()
            ->assertSee('Penugasan Kepala Sekolah')
            ->assertSee($data['sekolah']->nama_sekolah)
            ->assertSee($data['tahunAjaran']->nama_tahun_ajaran)
            ->assertSee($data['semester']->nama_semester)
            ->assertSee($data['kepsek']->nama);

        $this->actingAs($data['waka'])
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $data['sekolah']->getKey(),
                'semester_id' => $data['semester']->getKey(),
                'kepala_sekolah_user_id' => $data['kepsek']->getKey(),
            ])
            ->assertRedirect(route('penugasan-kepala-sekolah.index'))
            ->assertSessionHas('status', 'Penugasan Kepala Sekolah berhasil disimpan.');

        $this->assertDatabaseHas('user_jabatan', [
            'user_id' => $data['kepsek']->getKey(),
            'jabatan_id' => $data['jabatan']->getKey(),
            'sekolah_id' => $data['sekolah']->getKey(),
            'semester_id' => $data['semester']->getKey(),
            'tanggal_mulai' => '2026-07-01 00:00:00',
            'tanggal_selesai' => '2026-12-31 00:00:00',
            'status' => 'aktif',
        ]);
    }

    public function test_replacing_kepsek_archives_the_previous_assignment(): void
    {
        $data = $this->assignmentData();
        $previousHeadmaster = User::factory()->create(['nama' => 'Kepsek Sebelumnya']);
        $previousHeadmaster->assignRole('Kepsek');
        Guru::factory()->for($data['sekolah'])->for($previousHeadmaster, 'user')->create();
        $previousAssignment = UserJabatan::factory()
            ->for($previousHeadmaster, 'user')
            ->for($data['jabatan'], 'jabatan')
            ->for($data['sekolah'])
            ->for($data['semester'])
            ->create();

        $this->actingAs($data['waka'])
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $data['sekolah']->getKey(),
                'semester_id' => $data['semester']->getKey(),
                'kepala_sekolah_user_id' => $data['kepsek']->getKey(),
            ])
            ->assertRedirect(route('penugasan-kepala-sekolah.index'));

        $this->assertDatabaseHas('user_jabatan', [
            'id' => $previousAssignment->getKey(),
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseHas('user_jabatan', [
            'user_id' => $data['kepsek']->getKey(),
            'sekolah_id' => $data['sekolah']->getKey(),
            'semester_id' => $data['semester']->getKey(),
            'status' => 'aktif',
        ]);
        $this->assertSame(
            1,
            UserJabatan::query()
                ->where('sekolah_id', $data['sekolah']->getKey())
                ->where('semester_id', $data['semester']->getKey())
                ->where('status', 'aktif')
                ->whereHas('jabatan', fn ($query) => $query->where('nama_jabatan', 'Kepala Sekolah'))
                ->count()
        );
    }

    public function test_assigning_the_same_kepsek_twice_does_not_create_duplicate_rows(): void
    {
        $data = $this->assignmentData();
        $payload = [
            'sekolah_id' => $data['sekolah']->getKey(),
            'semester_id' => $data['semester']->getKey(),
            'kepala_sekolah_user_id' => $data['kepsek']->getKey(),
        ];

        $this->actingAs($data['waka'])
            ->post(route('penugasan-kepala-sekolah.store'), $payload)
            ->assertRedirect();
        $this->actingAs($data['waka'])
            ->post(route('penugasan-kepala-sekolah.store'), $payload)
            ->assertRedirect();

        $this->assertDatabaseCount('user_jabatan', 1);
        $this->assertDatabaseHas('user_jabatan', [
            'user_id' => $data['kepsek']->getKey(),
            'sekolah_id' => $data['sekolah']->getKey(),
            'semester_id' => $data['semester']->getKey(),
            'status' => 'aktif',
        ]);
    }

    public function test_waka_cannot_assign_a_school_from_another_jenjang(): void
    {
        $data = $this->assignmentData();
        $otherJenjang = Jenjang::factory()->create();
        $otherSchool = Sekolah::factory()->for($otherJenjang)->create();
        $otherYear = TahunAjaran::factory()->for($otherSchool)->create();
        $otherSemester = Semester::factory()->for($otherYear)->create();
        $otherHeadmaster = User::factory()->create();
        $otherHeadmaster->assignRole('Kepsek');
        Guru::factory()->for($otherSchool)->for($otherHeadmaster, 'user')->create();
        Jabatan::factory()->for($otherJenjang)->create(['nama_jabatan' => 'Kepala Sekolah']);

        $this->actingAs($data['waka'])
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $otherSchool->getKey(),
                'semester_id' => $otherSemester->getKey(),
                'kepala_sekolah_user_id' => $otherHeadmaster->getKey(),
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('user_jabatan', 0);
    }

    public function test_semester_must_belong_to_the_selected_school(): void
    {
        $data = $this->assignmentData();
        $otherSchool = Sekolah::factory()->for($data['jenjang'])->create();
        $otherYear = TahunAjaran::factory()->for($otherSchool)->create();
        $otherSemester = Semester::factory()->for($otherYear)->create();

        $this->actingAs($data['waka'])
            ->from(route('penugasan-kepala-sekolah.index'))
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $data['sekolah']->getKey(),
                'semester_id' => $otherSemester->getKey(),
                'kepala_sekolah_user_id' => $data['kepsek']->getKey(),
            ])
            ->assertRedirect(route('penugasan-kepala-sekolah.index'))
            ->assertSessionHasErrors('semester_id');

        $this->assertDatabaseCount('user_jabatan', 0);
    }

    public function test_account_without_kepsek_role_is_rejected(): void
    {
        $data = $this->assignmentData();
        $teacher = User::factory()->create();
        Guru::factory()->for($data['sekolah'])->for($teacher, 'user')->create();

        $this->actingAs($data['waka'])
            ->from(route('penugasan-kepala-sekolah.index'))
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $data['sekolah']->getKey(),
                'semester_id' => $data['semester']->getKey(),
                'kepala_sekolah_user_id' => $teacher->getKey(),
            ])
            ->assertRedirect(route('penugasan-kepala-sekolah.index'))
            ->assertSessionHasErrors('kepala_sekolah_user_id');

        $this->assertDatabaseCount('user_jabatan', 0);
    }

    public function test_kepsek_without_a_guru_profile_at_the_school_is_rejected(): void
    {
        $data = $this->assignmentData();
        $otherSchool = Sekolah::factory()->for($data['jenjang'])->create();
        $headmaster = User::factory()->create();
        $headmaster->assignRole('Kepsek');
        Guru::factory()->for($otherSchool)->for($headmaster, 'user')->create();

        $this->actingAs($data['waka'])
            ->from(route('penugasan-kepala-sekolah.index'))
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $data['sekolah']->getKey(),
                'semester_id' => $data['semester']->getKey(),
                'kepala_sekolah_user_id' => $headmaster->getKey(),
            ])
            ->assertRedirect(route('penugasan-kepala-sekolah.index'))
            ->assertSessionHasErrors('kepala_sekolah_user_id');

        $this->assertDatabaseCount('user_jabatan', 0);
    }

    public function test_waka_cannot_assign_headmaster_when_the_position_is_missing(): void
    {
        $data = $this->assignmentData(createPosition: false);

        $this->actingAs($data['waka'])
            ->from(route('penugasan-kepala-sekolah.index'))
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $data['sekolah']->getKey(),
                'semester_id' => $data['semester']->getKey(),
                'kepala_sekolah_user_id' => $data['kepsek']->getKey(),
            ])
            ->assertRedirect(route('penugasan-kepala-sekolah.index'))
            ->assertSessionHasErrors('jabatan_id');

        $this->assertDatabaseCount('user_jabatan', 0);
    }

    public function test_user_without_assignment_permission_is_forbidden(): void
    {
        $data = $this->assignmentData();
        $user = User::factory()->create();
        $user->assignRole('Yayasan');

        $this->actingAs($user)
            ->get(route('penugasan-kepala-sekolah.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $data['sekolah']->getKey(),
                'semester_id' => $data['semester']->getKey(),
                'kepala_sekolah_user_id' => $data['kepsek']->getKey(),
            ])
            ->assertForbidden();
    }

    public function test_kepsek_can_see_reports_after_assignment_through_this_page(): void
    {
        $data = $this->createReportCardWorkflowData();
        UserJabatan::query()
            ->where('user_id', $data['kepsek']->getKey())
            ->where('sekolah_id', $data['school']->getKey())
            ->where('semester_id', $data['semester']->getKey())
            ->whereHas('jabatan', fn ($query) => $query->where('nama_jabatan', 'Kepala Sekolah'))
            ->update(['status' => 'nonaktif']);

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.index'))
            ->assertOk()
            ->assertDontSee('Siswa Cetak Rapor');

        $this->actingAs($data['waka'])
            ->post(route('penugasan-kepala-sekolah.store'), [
                'sekolah_id' => $data['school']->getKey(),
                'semester_id' => $data['semester']->getKey(),
                'kepala_sekolah_user_id' => $data['kepsek']->getKey(),
            ])
            ->assertRedirect(route('penugasan-kepala-sekolah.index'));

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.index'))
            ->assertOk()
            ->assertSee('Siswa Cetak Rapor');
    }

    /**
     * @return array{
     *     jenjang: Jenjang,
     *     waka: User,
     *     sekolah: Sekolah,
     *     tahunAjaran: TahunAjaran,
     *     semester: Semester,
     *     jabatan: Jabatan|null,
     *     kepsek: User
     * }
     */
    private function assignmentData(bool $createPosition = true): array
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $jenjang = Jenjang::factory()->create([
            'kode_jenjang' => 'SMP',
            'nama_jenjang' => 'SMP',
        ]);
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);
        $sekolah = Sekolah::factory()->for($jenjang)->create([
            'nama_sekolah' => 'SMP Contoh',
        ]);
        $tahunAjaran = TahunAjaran::factory()->for($sekolah)->create([
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
        $semester = Semester::factory()->for($tahunAjaran)->create([
            'nama_semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
        $jabatan = $createPosition
            ? Jabatan::factory()->for($jenjang)->create(['nama_jabatan' => 'Kepala Sekolah'])
            : null;
        $kepsek = User::factory()->create([
            'nama' => 'Kepala Sekolah',
            'status' => 'aktif',
        ]);
        $kepsek->assignRole('Kepsek');
        Guru::factory()->for($sekolah)->for($kepsek, 'user')->create([
            'nama' => 'Kepala Sekolah',
        ]);

        return compact('jenjang', 'waka', 'sekolah', 'tahunAjaran', 'semester', 'jabatan', 'kepsek');
    }
}
