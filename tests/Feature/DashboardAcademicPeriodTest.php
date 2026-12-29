<?php

namespace Tests\Feature;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAcademicPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_academic_period_is_displayed_in_each_dashboard_layout(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);
        $jenjang = Jenjang::factory()->create();
        $school = Sekolah::factory()->for($jenjang)->create();
        $this->activePeriod($school, '2026/2027', 'Ganjil');

        foreach (['IT Support Yayasan', 'Admin Jenjang', 'Waka Kurikulum', 'Yayasan'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            if (in_array($role, ['Admin Jenjang', 'Waka Kurikulum'], true)) {
                $user->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);
            }

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Tahun ajaran')
                ->assertSee('Semester')
                ->assertSee('2026/2027')
                ->assertSee('Ganjil');
        }
    }

    public function test_period_header_respects_waka_jenjang_and_marks_cross_school_context_as_varied(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);
        $assignedJenjang = Jenjang::factory()->create();
        $foreignJenjang = Jenjang::factory()->create();
        $assignedSchool = Sekolah::factory()->for($assignedJenjang)->create();
        $foreignSchool = Sekolah::factory()->for($foreignJenjang)->create();
        $this->activePeriod($assignedSchool, '2026/2027', 'Ganjil');
        $this->activePeriod($foreignSchool, '2027/2028', 'Genap');

        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($assignedJenjang->getKey(), ['status' => 'aktif']);

        $this->actingAs($waka)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2026/2027')
            ->assertSee('Ganjil')
            ->assertDontSee('2027/2028')
            ->assertDontSee('Genap');

        $itSupport = User::factory()->create();
        $itSupport->assignRole('IT Support Yayasan');

        $this->actingAs($itSupport)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Beragam')
            ->assertSee('Menyesuaikan sekolah');
    }

    private function activePeriod(Sekolah $school, string $yearName, string $semesterName): void
    {
        $year = TahunAjaran::factory()->for($school)->create([
            'nama_tahun_ajaran' => $yearName,
            'status' => 'aktif',
        ]);
        Semester::factory()->for($year)->create([
            'nama_semester' => $semesterName,
            'status' => 'aktif',
        ]);
    }
}
