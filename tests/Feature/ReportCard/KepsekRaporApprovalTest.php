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
use App\Domains\ReportCard\Models\RaporPersetujuanKepsek;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Feature\ReportCard\Concerns\CreatesReportCardWorkflow;
use Tests\TestCase;

class KepsekRaporApprovalTest extends TestCase
{
    use CreatesReportCardWorkflow;
    use RefreshDatabase;

    public function test_kepsek_can_approve_a_validated_report_for_their_school_and_semester(): void
    {
        $data = $this->createReportCardWorkflowData();
        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');
        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.rapor-e.sign', $data['member']))
            ->assertSessionHas('status', 'QR tanda tangan Wali Kelas berhasil diterbitkan.');
        $rapor = $data['rapor']->fresh();

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.approvals.index'))
            ->assertOk()
            ->assertSee($data['member']->siswa->nama)
            ->assertSee('Setujui Rapor');

        $this->actingAs($data['kepsek'])
            ->post(route('kepsek.report-cards.approvals.store', $rapor))
            ->assertRedirect(route('kepsek.report-cards.approvals.index'))
            ->assertSessionHas('status', 'Rapor berhasil disetujui Kepala Sekolah.');

        $approval = RaporPersetujuanKepsek::query()->firstOrFail();
        $this->assertSame((int) $data['kepsek']->getKey(), (int) $approval->approver_id);
        $this->assertSame('Kepala Sekolah', $approval->approver_role);
        $this->assertSame($rapor->fresh()->content_hash, $approval->content_hash);
        $this->assertNotNull($approval->approved_at);
        $this->assertNotNull($approval->token);
        $this->assertNotNull($approval->signature);
        $this->assertDatabaseCount('rapor_persetujuan_kepsek', 1);
    }

    public function test_final_approval_qr_and_verification_page_are_available(): void
    {
        $data = $this->createReportCardWorkflowData();
        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');
        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.rapor-e.sign', $data['member']))
            ->assertSessionHas('status', 'QR tanda tangan Wali Kelas berhasil diterbitkan.');

        $rapor = $data['rapor']->fresh();
        $this->actingAs($data['kepsek'])
            ->post(route('kepsek.report-cards.approvals.store', $rapor))
            ->assertSessionHas('qrUrl');

        $approval = RaporPersetujuanKepsek::query()->firstOrFail();

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.approvals.qr', $approval))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $verificationUrl = URL::signedRoute(
            'report-card-final-approvals.verify',
            ['token' => $approval->token]
        );
        $this->get($verificationUrl)
            ->assertOk()
            ->assertViewIs('ReportCard.verifikasi-akhir')
            ->assertSee('QR Validasi Akhir terverifikasi')
            ->assertSee($data['member']->siswa->nama);
    }

    public function test_kepsek_cannot_approve_a_report_outside_their_school_scope(): void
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
        $foreignRapor = Rapor::query()->create([
            'anggota_rombel_id' => $otherMember->getKey(),
            'semester_id' => $otherSemester->getKey(),
            'status' => 'draft',
        ]);

        $this->actingAs($data['kepsek'])
            ->post(route('kepsek.report-cards.approvals.store', $foreignRapor))
            ->assertNotFound();

        $this->assertDatabaseCount('rapor_persetujuan_kepsek', 0);
    }

    public function test_kepsek_cannot_approve_a_report_from_another_semester_at_the_same_school(): void
    {
        $data = $this->createReportCardWorkflowData();
        $otherSemester = Semester::factory()
            ->for($data['semester']->tahunAjaran)
            ->create([
                'nama_semester' => 'Genap',
                'tanggal_mulai' => '2026-01-01',
                'tanggal_selesai' => '2026-06-30',
                'status' => 'aktif',
            ]);
        $otherRombel = Rombel::factory()
            ->for($data['school'])
            ->for($data['rombel']->kelas)
            ->for($otherSemester)
            ->create(['nama_rombel' => '8-C']);
        $otherStudent = Siswa::factory()->for($data['school'])->create();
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
            ->post(route('kepsek.report-cards.approvals.store', $otherRapor))
            ->assertNotFound();

        $this->assertDatabaseCount('rapor_persetujuan_kepsek', 0);
    }

    public function test_approval_is_blocked_until_the_wakakur_signature_is_valid(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['kepsek'])
            ->from(route('kepsek.report-cards.approvals.index'))
            ->post(route('kepsek.report-cards.approvals.store', $data['rapor']))
            ->assertRedirect(route('kepsek.report-cards.approvals.index'))
            ->assertSessionHasErrors('rapor');

        $this->assertDatabaseCount('rapor_persetujuan_kepsek', 0);
    }

    public function test_approval_is_blocked_until_the_wali_kelas_qr_is_valid(): void
    {
        $data = $this->createReportCardWorkflowData();
        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');

        $this->actingAs($data['kepsek'])
            ->from(route('kepsek.report-cards.approvals.index'))
            ->post(route('kepsek.report-cards.approvals.store', $data['rapor']))
            ->assertRedirect(route('kepsek.report-cards.approvals.index'))
            ->assertSessionHasErrors('rapor');

        $this->assertDatabaseCount('rapor_persetujuan_kepsek', 0);
    }

    public function test_user_without_kepsek_permission_cannot_open_the_approval_queue(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['waka'])
            ->get(route('kepsek.report-cards.approvals.index'))
            ->assertForbidden();
    }

    public function test_kepsek_dashboard_opens_the_report_management_panel(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['kepsek'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('ReportCard.kepsek.dashboard')
            ->assertSee('Dashboard Kepala Sekolah');
    }
}
