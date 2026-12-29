<?php

namespace Tests\Feature\Assessment;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Assignment\Models\MapelRombel;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KkmManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_create_kkm_for_a_subject_class_and_semester(): void
    {
        $data = $this->kkmData();

        $this->actingAs($data['waka'])
            ->get(route('kkm.index'))
            ->assertOk()
            ->assertSee('Tambah KKM');

        $this->actingAs($data['waka'])
            ->post(route('kkm.store'), $this->validKkmInput($data))
            ->assertRedirect(route('kkm.index', ['semester_id' => $data['semester']->id]));

        $mapelRombel = MapelRombel::query()
            ->where('mapel_id', $data['mapel']->id)
            ->where('rombel_id', $data['rombel']->id)
            ->where('semester_id', $data['semester']->id)
            ->firstOrFail();

        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $mapelRombel->id,
            'nilai_kkm' => '82.50',
            'status_kkm' => 'aktif',
            'status' => 'nonaktif',
        ]);
    }

    public function test_waka_can_set_kkm_on_an_existing_subject_class_mapping_without_changing_assignment_status(): void
    {
        $data = $this->kkmData();
        $mapelRombel = MapelRombel::factory()
            ->for($data['mapel'])
            ->for($data['rombel'])
            ->for($data['semester'])
            ->create([
                'nilai_kkm' => null,
                'status_kkm' => 'nonaktif',
                'status' => 'aktif',
            ]);

        $this->actingAs($data['waka'])
            ->post(route('kkm.store'), $this->validKkmInput($data, [
                'nilai_kkm' => '75',
                'status_kkm' => 'aktif',
            ]))
            ->assertRedirect(route('kkm.index', ['semester_id' => $data['semester']->id]));

        $mapelRombel->refresh();
        $this->assertSame('75.00', $mapelRombel->nilai_kkm);
        $this->assertSame('aktif', $mapelRombel->status_kkm);
        $this->assertSame('aktif', $mapelRombel->status);
        $this->assertDatabaseCount('mapel_rombel', 1);
    }

    public function test_waka_can_edit_kkm_value_and_status(): void
    {
        $data = $this->kkmData();
        $mapelRombel = MapelRombel::factory()
            ->for($data['mapel'])
            ->for($data['rombel'])
            ->for($data['semester'])
            ->create([
                'nilai_kkm' => '75.00',
                'status_kkm' => 'aktif',
                'status' => 'aktif',
            ]);

        $this->actingAs($data['waka'])
            ->put(route('kkm.update', $mapelRombel), [
                'nilai_kkm' => '80.5',
                'status_kkm' => 'nonaktif',
            ])
            ->assertRedirect(route('kkm.index'));

        $mapelRombel->refresh();
        $this->assertSame('80.50', $mapelRombel->nilai_kkm);
        $this->assertSame('nonaktif', $mapelRombel->status_kkm);
        $this->assertSame('aktif', $mapelRombel->status);
    }

    public function test_duplicate_kkm_is_rejected_without_overwriting_the_existing_value(): void
    {
        $data = $this->kkmData();
        $mapelRombel = MapelRombel::factory()
            ->for($data['mapel'])
            ->for($data['rombel'])
            ->for($data['semester'])
            ->create([
                'nilai_kkm' => '70.00',
                'status_kkm' => 'aktif',
            ]);

        $this->actingAs($data['waka'])
            ->post(route('kkm.store'), $this->validKkmInput($data))
            ->assertSessionHasErrors('mapel_id');

        $this->assertDatabaseCount('mapel_rombel', 1);
        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $mapelRombel->id,
            'nilai_kkm' => '70.00',
        ]);
    }

    public function test_kkm_cannot_use_a_semester_different_from_its_rombel(): void
    {
        $data = $this->kkmData();
        $otherSemester = Semester::factory()->for($data['tahunAjaran'])->create([
            'nama_semester' => 'Semester Tambahan',
        ]);

        $this->actingAs($data['waka'])
            ->post(route('kkm.store'), $this->validKkmInput($data, [
                'semester_id' => $otherSemester->id,
            ]))
            ->assertSessionHasErrors('semester_id');

        $this->assertDatabaseCount('mapel_rombel', 0);
    }

    public function test_kkm_must_be_between_zero_and_one_hundred_with_at_most_two_decimal_places(): void
    {
        $data = $this->kkmData();

        $this->actingAs($data['waka'])
            ->post(route('kkm.store'), $this->validKkmInput($data, ['nilai_kkm' => '100.001']))
            ->assertSessionHasErrors('nilai_kkm');

        $this->assertDatabaseCount('mapel_rombel', 0);
    }

    public function test_waka_cannot_create_kkm_for_another_jenjang(): void
    {
        $data = $this->kkmData();
        $foreignJenjang = Jenjang::factory()->create();
        $foreignCategory = KategoriMapel::factory()->for($foreignJenjang)->create();
        $foreignMapel = Mapel::factory()->for($foreignCategory)->create();

        $this->actingAs($data['waka'])
            ->post(route('kkm.store'), $this->validKkmInput($data, [
                'mapel_id' => $foreignMapel->id,
            ]))
            ->assertNotFound();

        $this->assertDatabaseCount('mapel_rombel', 0);
    }

    public function test_waka_cannot_update_kkm_for_another_jenjang(): void
    {
        $data = $this->kkmData();
        $foreignJenjang = Jenjang::factory()->create();
        $foreignSchool = Sekolah::factory()->for($foreignJenjang)->create();
        $foreignYear = TahunAjaran::factory()->for($foreignSchool)->create();
        $foreignSemester = Semester::factory()->for($foreignYear)->create();
        $foreignClass = Kelas::factory()->for($foreignJenjang)->create();
        $foreignRombel = Rombel::factory()->for($foreignSchool)->for($foreignClass)->for($foreignSemester)->create();
        $foreignCategory = KategoriMapel::factory()->for($foreignJenjang)->create();
        $foreignMapel = Mapel::factory()->for($foreignCategory)->create();
        $foreignMapelRombel = MapelRombel::factory()
            ->for($foreignMapel)
            ->for($foreignRombel)
            ->for($foreignSemester)
            ->create(['nilai_kkm' => '75.00']);

        $this->actingAs($data['waka'])
            ->put(route('kkm.update', $foreignMapelRombel), [
                'nilai_kkm' => '80',
                'status_kkm' => 'aktif',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $foreignMapelRombel->id,
            'nilai_kkm' => '75.00',
        ]);
    }

    public function test_users_without_assignment_permission_cannot_manage_kkm(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('kkm.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validKkmInput(array $data, array $overrides = []): array
    {
        return array_merge([
            'mapel_id' => $data['mapel']->id,
            'rombel_id' => $data['rombel']->id,
            'semester_id' => $data['semester']->id,
            'nilai_kkm' => '82.50',
            'status_kkm' => 'aktif',
        ], $overrides);
    }

    /**
     * @return array{
     *     jenjang: Jenjang,
     *     waka: User,
     *     school: Sekolah,
     *     tahunAjaran: TahunAjaran,
     *     semester: Semester,
     *     rombel: Rombel,
     *     mapel: Mapel
     * }
     */
    private function kkmData(): array
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        $school = Sekolah::factory()->for($jenjang)->create();
        $tahunAjaran = TahunAjaran::factory()->for($school)->create();
        $semester = Semester::factory()->for($tahunAjaran)->create();
        $kelas = Kelas::factory()->for($jenjang)->create();
        $rombel = Rombel::factory()->for($school)->for($kelas)->for($semester)->create();
        $kategoriMapel = KategoriMapel::factory()->for($jenjang)->create();
        $mapel = Mapel::factory()->for($kategoriMapel)->create();

        return compact('jenjang', 'waka', 'school', 'tahunAjaran', 'semester', 'rombel', 'mapel');
    }
}
