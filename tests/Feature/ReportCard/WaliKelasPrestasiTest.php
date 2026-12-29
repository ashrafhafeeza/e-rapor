<?php

namespace Tests\Feature\ReportCard;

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
use App\Domains\ReportCard\Models\Prestasi;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasPrestasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_can_create_read_update_and_delete_student_achievements(): void
    {
        $data = $this->waliData();
        $student = $this->createMember($data['rombel'], $data['school'], 'Siswa Berprestasi');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.prestasi.index'))
            ->assertOk()
            ->assertSee('name="nama_prestasi"', false)
            ->assertSee('name="siswa_id"', false)
            ->assertSee('name="tingkat"', false);

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.prestasi.store'), [
                'siswa_id' => $student->id,
                'nama_prestasi' => 'Juara Lomba Sains',
                'tingkat' => 'Kabupaten',
                'penyelenggara' => 'Dinas Pendidikan',
                'tahun' => 2026,
                'keterangan' => 'Juara pertama',
            ])
            ->assertRedirect(route('wali-kelas.prestasi.index'));

        $achievement = Prestasi::query()->firstOrFail();
        $this->assertDatabaseHas('prestasi', [
            'id' => $achievement->id,
            'siswa_id' => $student->id,
            'nama_prestasi' => 'Juara Lomba Sains',
            'tingkat' => 'Kabupaten',
            'penyelenggara' => 'Dinas Pendidikan',
            'tahun' => 2026,
            'keterangan' => 'Juara pertama',
        ]);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.prestasi.index'))
            ->assertOk()
            ->assertSee('Siswa Berprestasi')
            ->assertSee('Juara Lomba Sains')
            ->assertSee('Kabupaten')
            ->assertSee('Dinas Pendidikan')
            ->assertSee('2026');

        $this->actingAs($data['wali'])
            ->put(route('wali-kelas.prestasi.update', $achievement), [
                'siswa_id' => $student->id,
                'nama_prestasi' => 'Juara Olimpiade Sains',
                'tingkat' => 'Provinsi',
                'penyelenggara' => 'Dinas Provinsi',
                'tahun' => 2025,
                'keterangan' => 'Juara kedua',
            ])
            ->assertRedirect(route('wali-kelas.prestasi.index'));

        $this->assertDatabaseHas('prestasi', [
            'id' => $achievement->id,
            'nama_prestasi' => 'Juara Olimpiade Sains',
            'tingkat' => 'Provinsi',
            'tahun' => 2025,
            'keterangan' => 'Juara kedua',
        ]);

        $this->actingAs($data['wali'])
            ->delete(route('wali-kelas.prestasi.destroy', $achievement))
            ->assertRedirect(route('wali-kelas.prestasi.index'));

        $this->assertDatabaseMissing('prestasi', ['id' => $achievement->id]);
    }

    public function test_wali_cannot_manage_achievements_for_another_roster(): void
    {
        $data = $this->waliData();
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
            ->create(['user_jabatan_id' => $otherAssignment->id, 'nama_rombel' => '1-B']);
        $foreignStudent = $this->createMember($otherRombel, $data['school'], 'Siswa Kelas Lain');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.prestasi.index'))
            ->assertOk()
            ->assertDontSee('Siswa Kelas Lain');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.prestasi.store'), [
                'siswa_id' => $foreignStudent->id,
                'nama_prestasi' => 'Prestasi di luar rombel',
                'tingkat' => 'Kabupaten',
                'tahun' => 2026,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('prestasi', 0);
    }

    public function test_prestasi_year_outside_the_supported_range_is_rejected(): void
    {
        $data = $this->waliData();
        $student = $this->createMember($data['rombel'], $data['school'], 'Siswa Tahun Salah');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.prestasi.store'), [
                'siswa_id' => $student->id,
                'nama_prestasi' => 'Juara Lomba',
                'tingkat' => 'Kabupaten',
                'tahun' => 2156,
            ])
            ->assertSessionHasErrors([
                'tahun' => 'Tahun prestasi harus berada pada rentang 1901 sampai 2155.',
            ]);

        $this->assertDatabaseCount('prestasi', 0);
    }

    public function test_achievement_text_is_escaped_in_the_page(): void
    {
        $data = $this->waliData();
        $student = $this->createMember($data['rombel'], $data['school'], 'Siswa Aman');
        Prestasi::factory()
            ->for($student, 'siswa')
            ->create([
                'nama_prestasi' => '<script>alert(1)</script>',
                'tingkat' => '<img src=x onerror=alert(1)>',
                'penyelenggara' => '<script>alert(2)</script>',
                'keterangan' => '<script>alert(3)</script>',
            ]);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.prestasi.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(3)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_non_wali_with_permission_cannot_open_achievements(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->givePermissionTo('student-records.view');

        $this->actingAs($waka)
            ->get(route('wali-kelas.prestasi.index'))
            ->assertForbidden();
    }

    /**
     * @return array{
     *     wali: User,
     *     school: Sekolah,
     *     semester: Semester,
     *     kelas: Kelas,
     *     rombel: Rombel,
     *     jabatan: Jabatan
     * }
     */
    private function waliData(): array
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
        $assignment = UserJabatan::factory()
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
                'user_jabatan_id' => $assignment->id,
            ]);

        return compact('wali', 'school', 'semester', 'kelas', 'rombel', 'jabatan');
    }

    private function createMember(Rombel $rombel, Sekolah $school, string $name): Siswa
    {
        $student = Siswa::factory()->for($school)->create(['nama' => $name]);
        AnggotaRombel::factory()->for($rombel)->for($student)->create();

        return $student;
    }
}
