<?php

namespace Tests\Feature\ReportCard;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\UserJabatan;
use App\Domains\ReportCard\Models\RaporSignatureWali;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Feature\ReportCard\Concerns\CreatesReportCardWorkflow;
use Tests\TestCase;

class WaliKelasEReportTest extends TestCase
{
    use CreatesReportCardWorkflow;
    use RefreshDatabase;

    public function test_wali_can_download_a_pdf_after_wali_and_kepsek_sign_without_publication_step(): void
    {
        $data = $this->createReportCardWorkflowData();
        $this->validateAndApproveReportCard($data);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Generate e-Rapor')
            ->assertSee('Unduh PDF')
            ->assertSee(route('wali-kelas.rapor-e.download', $data['member']), false);

        $filename = 'e-rapor-siswa-cetak-rapor-'.$data['member']->getKey().'.pdf';
        $response = $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.download', $data['member']));

        $response->assertOk()
            ->assertDownload($filename)
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertMatchesRegularExpression(
            '/\/MediaBox\s+\[0(?:\.000)?\s+0(?:\.000)?\s+595\.280\s+841\.890\]/',
            $response->getContent()
        );

        $waliSignature = RaporSignatureWali::query()->firstOrFail();
        $this->get(URL::signedRoute('report-card-signatures.verify', [
            'token' => $waliSignature->token,
        ]))
            ->assertOk()
            ->assertSee('QR Wali Kelas terverifikasi')
            ->assertSee($data['wali']->nama)
            ->assertSee($data['kepsek']->nama);
    }

    public function test_wali_cannot_download_a_pdf_before_wakakur_and_kepsek_approval(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.download', $data['member']))
            ->assertNotFound();
    }

    public function test_wali_cannot_download_a_pdf_before_wali_signature_and_kepsek_approval(): void
    {
        $data = $this->createReportCardWorkflowData();
        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Tandatangani QR')
            ->assertDontSee('Unduh PDF');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.download', $data['member']))
            ->assertNotFound();

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.rapor-e.sign', $data['member']))
            ->assertSessionHas('status', 'QR tanda tangan Wali Kelas berhasil diterbitkan.');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.download', $data['member']))
            ->assertNotFound();

        $this->actingAs($data['kepsek'])
            ->post(route('kepsek.report-cards.approvals.store', $data['rapor']))
            ->assertSessionHas('status', 'Rapor berhasil disetujui Kepala Sekolah.');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.download', $data['member']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_wali_cannot_download_a_pdf_for_a_student_outside_their_roster(): void
    {
        $data = $this->createReportCardWorkflowData();
        $otherWali = User::factory()->create();
        $otherWali->assignRole('Wali Kelas');
        $position = Jabatan::factory()->for($data['school']->jenjang)->create([
            'nama_jabatan' => 'Wali Kelas',
        ]);
        $assignment = UserJabatan::factory()
            ->for($otherWali, 'user')
            ->for($position, 'jabatan')
            ->for($data['school'])
            ->for($data['semester'])
            ->create();
        $otherRombel = Rombel::factory()
            ->for($data['school'])
            ->for($data['rombel']->kelas)
            ->for($data['semester'])
            ->create([
                'nama_rombel' => '8-B',
                'user_jabatan_id' => $assignment->getKey(),
            ]);
        $student = Siswa::factory()->for($data['school'])->create();
        $otherMember = AnggotaRombel::factory()
            ->for($otherRombel)
            ->for($student)
            ->create();

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.download', $otherMember))
            ->assertNotFound();

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.rapor-e.sign', $otherMember))
            ->assertNotFound();
    }
}
