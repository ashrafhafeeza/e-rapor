<?php

namespace Tests\Feature\ReportCard;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\UserJabatan;
use App\Domains\ReportCard\Models\RaporPersetujuanKepsek;
use App\Domains\ReportCard\Models\RaporSignatureAwal;
use App\Domains\ReportCard\Models\RaporSignatureWali;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Feature\ReportCard\Concerns\CreatesReportCardWorkflow;
use Tests\TestCase;

class WaliKelasReportCardPrintTest extends TestCase
{
    use CreatesReportCardWorkflow;
    use RefreshDatabase;

    public function test_wali_can_print_manual_report_after_wakakur_validation_without_kepsek_approval(): void
    {
        $data = $this->createReportCardWorkflowData();
        $data['school']->update([
            'alamat' => 'Jl. Pendidikan 1',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
        ]);
        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-cetak.show', $data['member']))
            ->assertOk()
            ->assertSee('Orang Tua/Wali')
            ->assertSee('Wali Kelas')
            ->assertSee('Kepala Sekolah')
            ->assertSee('report-signature-layout', false)
            ->assertSee('report-signature-slot', false)
            ->assertSee('NIS/NISN')
            ->assertSee('Rombel')
            ->assertSee('Tahun Pelajaran')
            ->assertSee('28 Desember 2026')
            ->assertSee('Mata Pelajaran')
            ->assertSee('Capaian Kompetensi (Predikat/KKM)')
            ->assertSee('Predikat B')
            ->assertSee('Tuntas KKM')
            ->assertSee('Jl. Pendidikan 1, Bandung, Jawa Barat')
            ->assertSee('Tanpa Keterangan')
            ->assertSee('Catatan Wali Kelas')
            ->assertSee('Keputusan Kelulusan')
            ->assertSee('Naik ke kelas')
            ->assertSee('Kelas 9')
            ->assertSee('Orang Tua/Wali')
            ->assertSee('Wali Kelas')
            ->assertSee('Kepala Sekolah')
            ->assertDontSee('QR verifikasi');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-cetak.index', ['rombel_id' => $data['rombel']->getKey()]))
            ->assertOk()
            ->assertSee('Siap dicetak')
            ->assertSee(route('wali-kelas.rapor-cetak.show', [
                'anggotaRombel' => $data['member'],
                'auto_print' => 1,
            ]), false);
    }

    public function test_wali_dashboard_links_to_the_report_print_readiness_page(): void
    {
        $data = $this->createReportCardWorkflowData();

        $this->actingAs($data['wali'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Manual Rapor')
            ->assertSee('href="'.route('wali-kelas.rapor-cetak.index').'"', false);
    }

    public function test_wali_can_print_when_both_approvals_match_the_current_report(): void
    {
        $data = $this->createReportCardWorkflowData();
        $this->validateAndApproveReportCard($data);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-cetak.index', ['rombel_id' => $data['rombel']->getKey()]))
            ->assertOk()
            ->assertSee('Siap dicetak')
            ->assertSee('Cetak Rapor')
            ->assertSee(route('wali-kelas.rapor-cetak.show', [
                'anggotaRombel' => $data['member'],
                'auto_print' => 1,
            ]), false);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-cetak.show', [
                'anggotaRombel' => $data['member'],
                'auto_print' => 1,
            ]))
            ->assertOk()
            ->assertSee('Siswa Cetak Rapor')
            ->assertSee('84')
            ->assertDontSee('QR verifikasi')
            ->assertSee('NIP. 198001012026011003')
            ->assertSee('NIP. 197001012026011002')
            ->assertSee('Kepala Sekolah')
            ->assertDontSee('disetujui ')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('window.print()', false)
            ->assertSee('size: A4 portrait;', false);

        $signature = RaporSignatureAwal::query()->firstOrFail();
        $verifyUrl = URL::signedRoute(
            'report-card-signatures.verify',
            ['token' => $signature->token]
        );
        $this->get($verifyUrl)
            ->assertOk()
            ->assertSee('Persetujuan Kepala Sekolah')
            ->assertSee($data['kepsek']->nama)
            ->assertSee('Disetujui oleh');
    }

    public function test_legacy_kepsek_approval_gets_qr_signature_when_e_rapor_is_downloaded(): void
    {
        $data = $this->createReportCardWorkflowData();
        $this->validateAndApproveReportCard($data);

        $approval = RaporPersetujuanKepsek::query()->firstOrFail();
        $approval->update([
            'token' => null,
            'signature' => null,
        ]);

        $this->actingAs($data['kepsek'])
            ->post(route('kepsek.report-cards.publications.store', $data['rapor']))
            ->assertSessionHas('status', 'e-Rapor berhasil diterbitkan untuk Wali Kelas.');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-e.download', $data['member']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $approval->refresh();
        $this->assertNotNull($approval->token);
        $this->assertNotNull($approval->signature);
    }

    public function test_manual_report_rounds_the_final_score_to_a_whole_number(): void
    {
        $data = $this->createReportCardWorkflowData();
        $data['grade']->detailNilai()
            ->where('komponen_penilaian_id', $data['components'][1]->getKey())
            ->update(['nilai' => '91.50']);
        $this->validateAndApproveReportCard($data);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-cetak.show', $data['member']))
            ->assertOk()
            ->assertSee('85')
            ->assertDontSee('84,60');
    }

    public function test_editing_a_grade_revokes_kepsek_approval_and_blocks_printing(): void
    {
        $data = $this->createReportCardWorkflowData();
        $rapor = $this->validateAndApproveReportCard($data);

        $this->actingAs($data['teacher'])
            ->post(route('guru-mapel.input-nilai.store'), [
                'penugasan' => $data['mengajar']->getKey(),
                'nilai' => [
                    $data['member']->getKey() => [
                        $data['components'][0]->getKey() => '95.00',
                        $data['components'][1]->getKey() => '95.00',
                    ],
                ],
            ])
            ->assertRedirect(route('guru-mapel.input-nilai.index', [
                'penugasan' => $data['mengajar']->getKey(),
            ]));

        $this->assertDatabaseHas('rapor', [
            'id' => $rapor->getKey(),
            'status' => 'initial_validation_revoked',
        ]);
        $this->assertNotNull(
            RaporPersetujuanKepsek::query()
                ->where('rapor_id', $rapor->getKey())
                ->firstOrFail()
                ->revoked_at
        );
        $this->assertNotNull(
            RaporSignatureWali::query()
                ->where('rapor_id', $rapor->getKey())
                ->firstOrFail()
                ->revoked_at
        );

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-cetak.show', $data['member']))
            ->assertRedirect(route('wali-kelas.rapor-cetak.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]))
            ->assertSessionHasErrors([
                'rapor' => 'Rapor belum dapat dicetak. Jalankan Validasi Awal Wakakur kembali setelah data rapor diperbarui.',
            ]);
    }

    public function test_wali_cannot_print_a_member_from_an_unassigned_roster(): void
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
        $foreignMember = AnggotaRombel::factory()
            ->for($otherRombel)
            ->for($student)
            ->create();

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.rapor-cetak.show', $foreignMember))
            ->assertNotFound();
    }
}
