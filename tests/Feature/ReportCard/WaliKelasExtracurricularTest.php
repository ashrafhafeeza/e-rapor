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
use App\Domains\ReportCard\Models\Ekstrakurikuler;
use App\Domains\ReportCard\Models\NilaiEkstrakurikuler;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasExtracurricularTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_can_create_read_update_and_delete_extracurricular_data(): void
    {
        $data = $this->waliData();
        $student = $this->createMember($data['rombel'], $data['school'], 'Siswa Ekskul');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.nilai-ekstrakurikuler.ekstrakurikuler.store'), [
                'nama_ekstrakurikuler' => 'Pramuka',
                'pembina' => 'Ibu Rina',
                'deskripsi' => 'Kegiatan kepanduan',
            ])
            ->assertRedirect(route('wali-kelas.nilai-ekstrakurikuler.index'));

        $activity = Ekstrakurikuler::query()->firstOrFail();
        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.nilai-ekstrakurikuler.index'))
            ->assertOk()
            ->assertSee('name="siswa_id"', false)
            ->assertSee('name="ekstrakurikuler_id"', false)
            ->assertSee('name="predikat"', false);

        $this->assertDatabaseHas('ekstrakurikuler', [
            'id' => $activity->id,
            'nama_ekstrakurikuler' => 'Pramuka',
            'pembina' => 'Ibu Rina',
            'deskripsi' => 'Kegiatan kepanduan',
        ]);

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.nilai-ekstrakurikuler.nilai.store'), [
                'siswa_id' => $student->id,
                'ekstrakurikuler_id' => $activity->id,
                'predikat' => 'Baik',
                'keterangan' => 'Aktif mengikuti latihan',
            ])
            ->assertRedirect(route('wali-kelas.nilai-ekstrakurikuler.index'));

        $grade = NilaiEkstrakurikuler::query()->firstOrFail();
        $this->assertDatabaseHas('nilai_ekstrakurikuler', [
            'id' => $grade->id,
            'siswa_id' => $student->id,
            'ekstrakurikuler_id' => $activity->id,
            'predikat' => 'Baik',
            'keterangan' => 'Aktif mengikuti latihan',
        ]);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.nilai-ekstrakurikuler.index'))
            ->assertOk()
            ->assertSee('Siswa Ekskul')
            ->assertSee('Pramuka')
            ->assertSee('Baik');

        $this->actingAs($data['wali'])
            ->put(route('wali-kelas.nilai-ekstrakurikuler.ekstrakurikuler.update', $activity), [
                'nama_ekstrakurikuler' => 'Pramuka Siaga',
                'pembina' => 'Pak Budi',
                'deskripsi' => 'Latihan kepanduan',
            ])
            ->assertRedirect(route('wali-kelas.nilai-ekstrakurikuler.index'));
        $this->assertDatabaseHas('ekstrakurikuler', [
            'id' => $activity->id,
            'nama_ekstrakurikuler' => 'Pramuka Siaga',
            'pembina' => 'Pak Budi',
        ]);

        $this->actingAs($data['wali'])
            ->put(route('wali-kelas.nilai-ekstrakurikuler.nilai.update', $grade), [
                'siswa_id' => $student->id,
                'ekstrakurikuler_id' => $activity->id,
                'predikat' => 'Sangat Baik',
                'keterangan' => 'Konsisten hadir',
            ])
            ->assertRedirect(route('wali-kelas.nilai-ekstrakurikuler.index'));
        $this->assertDatabaseHas('nilai_ekstrakurikuler', [
            'id' => $grade->id,
            'predikat' => 'Sangat Baik',
            'keterangan' => 'Konsisten hadir',
        ]);

        $this->actingAs($data['wali'])
            ->delete(route('wali-kelas.nilai-ekstrakurikuler.nilai.destroy', $grade))
            ->assertRedirect(route('wali-kelas.nilai-ekstrakurikuler.index'));
        $this->assertDatabaseMissing('nilai_ekstrakurikuler', ['id' => $grade->id]);

        $this->actingAs($data['wali'])
            ->delete(route('wali-kelas.nilai-ekstrakurikuler.ekstrakurikuler.destroy', $activity))
            ->assertRedirect(route('wali-kelas.nilai-ekstrakurikuler.index'));
        $this->assertDatabaseMissing('ekstrakurikuler', ['id' => $activity->id]);
    }

    public function test_wali_cannot_manage_extracurricular_grades_for_another_roster(): void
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
        $activity = Ekstrakurikuler::factory()->create(['nama_ekstrakurikuler' => 'Pramuka']);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.nilai-ekstrakurikuler.index'))
            ->assertOk()
            ->assertDontSee('Siswa Kelas Lain');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.nilai-ekstrakurikuler.nilai.store'), [
                'siswa_id' => $foreignStudent->id,
                'ekstrakurikuler_id' => $activity->id,
                'predikat' => 'Baik',
                'keterangan' => null,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('nilai_ekstrakurikuler', 0);
    }

    public function test_used_extracurricular_activity_cannot_be_deleted(): void
    {
        $data = $this->waliData();
        $student = $this->createMember($data['rombel'], $data['school'], 'Siswa Ekskul');
        $activity = Ekstrakurikuler::factory()->create(['nama_ekstrakurikuler' => 'Pramuka']);
        NilaiEkstrakurikuler::factory()
            ->for($student, 'siswa')
            ->for($activity, 'ekstrakurikuler')
            ->create();

        $this->actingAs($data['wali'])
            ->delete(route('wali-kelas.nilai-ekstrakurikuler.ekstrakurikuler.destroy', $activity))
            ->assertRedirect()
            ->assertSessionHasErrors([
                'ekstrakurikuler' => 'Ekstrakurikuler tidak dapat dihapus karena sudah digunakan pada nilai siswa.',
            ]);

        $this->assertModelExists($activity);
    }

    public function test_non_wali_with_permission_cannot_open_extracurricular_page(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->givePermissionTo('student-records.view');

        $this->actingAs($waka)
            ->get(route('wali-kelas.nilai-ekstrakurikuler.index'))
            ->assertForbidden();
    }

    public function test_extracurricular_and_grade_text_is_escaped_in_the_page(): void
    {
        $data = $this->waliData();
        $student = $this->createMember($data['rombel'], $data['school'], 'Siswa Aman');
        $activity = Ekstrakurikuler::factory()->create([
            'nama_ekstrakurikuler' => '<script>alert(1)</script>',
        ]);
        NilaiEkstrakurikuler::factory()
            ->for($student, 'siswa')
            ->for($activity, 'ekstrakurikuler')
            ->create([
                'predikat' => '<img src=x onerror=alert(1)>',
                'keterangan' => '<script>alert(2)</script>',
            ]);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.nilai-ekstrakurikuler.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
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
