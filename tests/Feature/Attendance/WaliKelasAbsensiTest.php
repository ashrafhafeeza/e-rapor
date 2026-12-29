<?php

namespace Tests\Feature\Attendance;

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

class WaliKelasAbsensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_can_create_and_update_the_current_semester_recap(): void
    {
        $data = $this->attendanceData();
        $member = $this->createMember($data['rombel'], $data['school'], 'Siswa Absensi');

        $response = $this->actingAs($data['wali'])
            ->get(route('wali-kelas.absensi.index'))
            ->assertOk();

        $response->assertSee('Input Absensi')
            ->assertSee('Siswa Absensi')
            ->assertSee('Total Hadir')
            ->assertSee('value="0"', false);
        $this->assertMatchesRegularExpression(
            '/<a\b[^>]*\bhref="'.preg_quote(route('wali-kelas.absensi.index'), '/').'"/',
            $response->getContent()
        );

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.absensi.store'), [
                'rombel_id' => $data['rombel']->id,
                'absensi' => [
                    $member->id => [
                        'sakit' => '2',
                        'izin' => '1',
                        'alpa' => '0',
                        'total_hadir' => '90',
                    ],
                ],
            ])
            ->assertRedirect(route('wali-kelas.absensi.index', ['rombel_id' => $data['rombel']->id]))
            ->assertSessionHas('status', 'Rekap absensi berhasil disimpan.');

        $this->assertDatabaseHas('absensi', [
            'anggota_rombel_id' => $member->id,
            'semester_id' => $data['semester']->id,
            'sakit' => 2,
            'izin' => 1,
            'alpa' => 0,
            'total_hadir' => 90,
        ]);

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.absensi.store'), [
                'rombel_id' => $data['rombel']->id,
                'absensi' => [
                    $member->id => [
                        'sakit' => '3',
                        'izin' => '0',
                        'alpa' => '1',
                        'total_hadir' => '89',
                    ],
                ],
            ])
            ->assertRedirect(route('wali-kelas.absensi.index', ['rombel_id' => $data['rombel']->id]));

        $this->assertDatabaseHas('absensi', [
            'anggota_rombel_id' => $member->id,
            'semester_id' => $data['semester']->id,
            'sakit' => 3,
            'izin' => 0,
            'alpa' => 1,
            'total_hadir' => 89,
        ]);
        $this->assertDatabaseCount('absensi', 1);
    }

    public function test_wali_without_an_active_class_sees_an_empty_state(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $wali = User::factory()->create();
        $wali->assignRole('Wali Kelas');

        $this->actingAs($wali)
            ->get(route('wali-kelas.absensi.index'))
            ->assertOk()
            ->assertSee('Belum ada rombel untuk dicatat');
    }

    public function test_wali_cannot_open_another_walis_classroom(): void
    {
        $data = $this->attendanceData();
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
            ->get(route('wali-kelas.absensi.index', ['rombel_id' => $otherRombel->id]))
            ->assertNotFound();
    }

    public function test_wali_cannot_save_attendance_for_a_member_of_another_classroom(): void
    {
        $data = $this->attendanceData();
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
        $foreignMember = $this->createMember($otherRombel, $data['school'], 'Siswa Kelas Lain');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.absensi.store'), [
                'rombel_id' => $data['rombel']->id,
                'absensi' => [
                    $foreignMember->id => [
                        'sakit' => '0',
                        'izin' => '0',
                        'alpa' => '0',
                        'total_hadir' => '90',
                    ],
                ],
            ])
            ->assertSessionHasErrors('absensi');

        $this->assertDatabaseCount('absensi', 0);
    }

    public function test_wali_cannot_save_attendance_for_an_inactive_member(): void
    {
        $data = $this->attendanceData();
        $inactiveMember = $this->createMember($data['rombel'], $data['school'], 'Siswa Nonaktif', 'nonaktif');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.absensi.store'), [
                'rombel_id' => $data['rombel']->id,
                'absensi' => [
                    $inactiveMember->id => [
                        'sakit' => '0',
                        'izin' => '0',
                        'alpa' => '0',
                        'total_hadir' => '90',
                    ],
                ],
            ])
            ->assertSessionHasErrors('absensi');

        $this->assertDatabaseCount('absensi', 0);
    }

    public function test_negative_attendance_counts_are_rejected_without_saving(): void
    {
        $data = $this->attendanceData();
        $member = $this->createMember($data['rombel'], $data['school'], 'Siswa Absensi');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.absensi.store'), [
                'rombel_id' => $data['rombel']->id,
                'absensi' => [
                    $member->id => [
                        'sakit' => '-1',
                        'izin' => '0',
                        'alpa' => '0',
                        'total_hadir' => '90',
                    ],
                ],
            ])
            ->assertSessionHasErrors('absensi.'.$member->id.'.sakit');

        $this->assertDatabaseCount('absensi', 0);
    }

    public function test_fractional_attendance_counts_are_rejected_without_saving(): void
    {
        $data = $this->attendanceData();
        $member = $this->createMember($data['rombel'], $data['school'], 'Siswa Absensi');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.absensi.store'), [
                'rombel_id' => $data['rombel']->id,
                'absensi' => [
                    $member->id => [
                        'sakit' => '1.5',
                        'izin' => '0',
                        'alpa' => '0',
                        'total_hadir' => '90',
                    ],
                ],
            ])
            ->assertSessionHasErrors('absensi.'.$member->id.'.sakit');

        $this->assertDatabaseCount('absensi', 0);
    }

    public function test_counts_above_the_database_integer_limit_are_rejected(): void
    {
        $data = $this->attendanceData();
        $member = $this->createMember($data['rombel'], $data['school'], 'Siswa Absensi');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.absensi.store'), [
                'rombel_id' => $data['rombel']->id,
                'absensi' => [
                    $member->id => [
                        'sakit' => '4294967296',
                        'izin' => '0',
                        'alpa' => '0',
                        'total_hadir' => '90',
                    ],
                ],
            ])
            ->assertSessionHasErrors('absensi.'.$member->id.'.sakit');

        $this->assertDatabaseCount('absensi', 0);
    }

    public function test_non_wali_with_attendance_permissions_is_forbidden(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->givePermissionTo(['attendance.view', 'attendance.create', 'attendance.update']);

        $this->actingAs($waka)
            ->get(route('wali-kelas.absensi.index'))
            ->assertForbidden();
    }

    public function test_user_without_attendance_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('wali-kelas.absensi.index'))
            ->assertForbidden();
    }

    /**
     * @return array{
     *     wali: User,
     *     school: Sekolah,
     *     jenjang: Jenjang,
     *     semester: Semester,
     *     kelas: Kelas,
     *     rombel: Rombel,
     *     jabatan: Jabatan
     * }
     */
    private function attendanceData(): array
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

        return compact('wali', 'school', 'jenjang', 'semester', 'kelas', 'rombel', 'jabatan');
    }

    private function createMember(Rombel $rombel, Sekolah $school, string $name, string $status = 'aktif'): AnggotaRombel
    {
        $student = Siswa::factory()->for($school)->create(['nama' => $name]);

        return AnggotaRombel::factory()
            ->for($rombel)
            ->for($student)
            ->create(['status' => $status]);
    }
}
