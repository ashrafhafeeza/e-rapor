<?php

namespace Tests\Feature\ReportCard;

use App\Domains\ReportCard\Models\RaporPenerbitanErapor;
use App\Domains\ReportCard\Models\RaporPersetujuanKepsek;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\ReportCard\Concerns\CreatesReportCardWorkflow;
use Tests\TestCase;

class KepsekEraporPublicationTest extends TestCase
{
    use CreatesReportCardWorkflow;
    use RefreshDatabase;

    public function test_kepsek_can_publish_a_current_final_approval_once(): void
    {
        $data = $this->createReportCardWorkflowData();
        $rapor = $this->validateAndApproveReportCard($data);

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.publications.index'))
            ->assertOk()
            ->assertViewIs('ReportCard.kepsek.penerbitan.index')
            ->assertSee('Siswa Cetak Rapor')
            ->assertSee('Menunggu penerbitan')
            ->assertSee(route('kepsek.report-cards.publications.store', $rapor), false);

        $this->actingAs($data['kepsek'])
            ->from(route('kepsek.report-cards.publications.index'))
            ->post(route('kepsek.report-cards.publications.store', $rapor))
            ->assertRedirect(route('kepsek.report-cards.publications.index'))
            ->assertSessionHas('status', 'e-Rapor berhasil diterbitkan untuk Wali Kelas.');

        $approval = RaporPersetujuanKepsek::query()->firstOrFail();
        $publication = RaporPenerbitanErapor::query()->firstOrFail();
        $this->assertSame((int) $approval->getKey(), (int) $publication->persetujuan_kepsek_id);
        $this->assertSame((int) $data['kepsek']->getKey(), (int) $publication->publisher_id);
        $this->assertDatabaseCount('rapor_penerbitan_erapor', 1);

        $this->actingAs($data['kepsek'])
            ->get(route('kepsek.report-cards.publications.index'))
            ->assertOk()
            ->assertSee('Sudah diterbitkan')
            ->assertSee('Wali Kelas dapat mengunduh');

        $this->actingAs($data['kepsek'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('statistics', fn (array $statistics): bool => $statistics['published'] === 1
                && $statistics['awaiting_publication'] === 0);

        $this->actingAs($data['kepsek'])
            ->from(route('kepsek.report-cards.publications.index'))
            ->post(route('kepsek.report-cards.publications.store', $rapor))
            ->assertRedirect(route('kepsek.report-cards.publications.index'))
            ->assertSessionHasErrors('rapor');

        $this->assertDatabaseCount('rapor_penerbitan_erapor', 1);
    }

    public function test_kepsek_cannot_publish_before_wakakur_validation_and_final_approval(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['kepsek'])
            ->from(route('kepsek.report-cards.publications.index'))
            ->post(route('kepsek.report-cards.publications.store', $data['rapor']))
            ->assertRedirect(route('kepsek.report-cards.publications.index'))
            ->assertSessionHasErrors('rapor');

        $this->assertDatabaseCount('rapor_penerbitan_erapor', 0);
    }

    public function test_kepsek_cannot_publish_a_report_outside_their_school_assignment(): void
    {
        $data = $this->createReportCardWorkflowData();
        $rapor = $this->validateAndApproveReportCard($data);
        $otherKepsek = User::factory()->create();
        $otherKepsek->assignRole('Kepsek');

        $this->actingAs($data['waka'])
            ->post(route('kepsek.report-cards.publications.store', $rapor))
            ->assertForbidden();

        $this->actingAs($otherKepsek)
            ->post(route('kepsek.report-cards.publications.store', $rapor))
            ->assertNotFound();

        $this->assertDatabaseCount('rapor_penerbitan_erapor', 0);
    }
}
