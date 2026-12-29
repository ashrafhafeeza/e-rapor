<?php

namespace Tests\Feature\ReportCard;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\ReportCard\Models\Rapor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\ReportCard\Concerns\CreatesReportCardWorkflow;
use Tests\TestCase;

class KepsekRaporDashboardTest extends TestCase
{
    use CreatesReportCardWorkflow;
    use RefreshDatabase;

    public function test_kepsek_dashboard_shows_the_requested_menu_and_scoped_counts(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['kepsek'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('ReportCard.kepsek.dashboard')
            ->assertViewHas('statistics', fn (array $statistics): bool => $statistics === [
                'reports' => 1,
                'awaiting_final_validation' => 0,
                'awaiting_publication' => 0,
                'published' => 0,
            ])
            ->assertSee('Lihat Data Rapor')
            ->assertSee('Validasi Akhir')
            ->assertSee('Terbitkan e-Rapor')
            ->assertSee(route('kepsek.report-cards.index'), false)
            ->assertSee(route('kepsek.report-cards.approvals.index'), false)
            ->assertSee(route('kepsek.report-cards.publications.index'), false)
            ->assertSee(route('logout'), false)
            ->assertDontSee('<span>Dashboard</span>', false);
    }

    public function test_kepsek_can_view_report_list_and_detailed_grades_for_their_assignment(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.index'))
            ->assertOk()
            ->assertViewIs('ReportCard.kepsek.rapor.index')
            ->assertSee('Siswa Cetak Rapor')
            ->assertSee('Menunggu Validasi Awal Wakakur')
            ->assertSee(route('kepsek.report-cards.show', $data['rapor']), false);

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.show', $data['rapor']))
            ->assertOk()
            ->assertViewIs('ReportCard.kepsek.rapor.show')
            ->assertSee('Siswa Cetak Rapor')
            ->assertSee('Matematika')
            ->assertSee('Tugas')
            ->assertSee('80.00')
            ->assertSee('Terus pertahankan semangat belajar.');
    }

    public function test_kepsek_cannot_view_a_report_outside_their_school_assignment(): void
    {
        $data = $this->createReportCardWorkflowData();
        $otherJenjang = Jenjang::factory()->create();
        $otherSchool = Sekolah::factory()->for($otherJenjang)->create();
        $otherYear = TahunAjaran::factory()->for($otherSchool)->create(['status' => 'aktif']);
        $otherSemester = Semester::factory()->for($otherYear)->create(['status' => 'aktif']);
        $otherClass = Kelas::factory()->for($otherJenjang)->create();
        $otherRombel = Rombel::factory()
            ->for($otherSchool)
            ->for($otherClass)
            ->for($otherSemester)
            ->create();
        $otherStudent = Siswa::factory()->for($otherSchool)->create();
        $otherMember = AnggotaRombel::factory()
            ->for($otherRombel)
            ->for($otherStudent)
            ->create();
        $otherRapor = Rapor::query()->create([
            'anggota_rombel_id' => $otherMember->getKey(),
            'semester_id' => $otherSemester->getKey(),
            'status' => 'draft',
        ]);

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.show', $otherRapor))
            ->assertNotFound();
    }

    public function test_non_kepsek_cannot_open_the_report_browser(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['waka'])
            ->get(route('kepsek.report-cards.index'))
            ->assertForbidden();
    }
}
