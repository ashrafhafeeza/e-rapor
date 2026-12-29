<?php

namespace Tests\Feature\ReportCard;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assessment\Models\Nilai;
use App\Domains\Assignment\Models\MapelRombel;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Assignment\Models\PenugasanGuru;
use App\Domains\Attendance\Models\Absensi;
use App\Domains\ReportCard\Models\PengaturanRapor;
use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Models\RaporSignatureAwal;
use App\Domains\ReportCard\Services\ReportCardSnapshotBuilder;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class WakakurInitialValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_is_blocked_when_any_required_grade_component_is_missing(): void
    {
        $data = $this->reportCardData('SD');
        $data['grade']->detailNilai()
            ->where('komponen_penilaian_id', $data['components'][1]->getKey())
            ->delete();

        $response = $this->actingAs($data['waka'])
            ->from(route('report-cards.initial-validation.index'))
            ->post(route('report-cards.initial-validation.store', $data['member']));

        $response->assertRedirect(route('report-cards.initial-validation.index'))
            ->assertSessionHasErrors('rapor');
        $response->assertSessionHas('errors', fn (ViewErrorBag $errors): bool => in_array(
            'Nilai Matematika belum lengkap untuk seluruh komponen penilaian.',
            $errors->get('rapor'),
            true
        ));
        $this->assertDatabaseHas('rapor', [
            'anggota_rombel_id' => $data['member']->getKey(),
            'semester_id' => $data['semester']->getKey(),
            'status' => 'draft',
            'content_hash' => null,
        ]);
        $this->assertDatabaseCount('rapor_signature_awal', 0);
    }

    public function test_validation_is_blocked_when_spiritual_attitude_is_incomplete(): void
    {
        $data = $this->reportCardData('SMP');
        $data['rapor']->update(['deskripsi_spiritual' => ' ']);

        $response = $this->actingAs($data['waka'])
            ->from(route('report-cards.initial-validation.index'))
            ->post(route('report-cards.initial-validation.store', $data['member']));

        $response->assertRedirect(route('report-cards.initial-validation.index'))
            ->assertSessionHasErrors('rapor');
        $response->assertSessionHas('errors', fn (ViewErrorBag $errors): bool => in_array(
            'Predikat dan deskripsi Sikap Spiritual belum lengkap.',
            $errors->get('rapor'),
            true
        ));
        $this->assertDatabaseCount('rapor_signature_awal', 0);
    }

    public function test_validation_is_blocked_when_social_attitude_is_incomplete(): void
    {
        $data = $this->reportCardData('SMA');
        $data['rapor']->update([
            'predikat_sosial' => null,
            'deskripsi_sosial' => null,
        ]);

        $response = $this->actingAs($data['waka'])
            ->from(route('report-cards.initial-validation.index'))
            ->post(route('report-cards.initial-validation.store', $data['member']));

        $response->assertRedirect(route('report-cards.initial-validation.index'))
            ->assertSessionHasErrors('rapor');
        $response->assertSessionHas('errors', fn (ViewErrorBag $errors): bool => in_array(
            'Predikat dan deskripsi Sikap Sosial belum lengkap.',
            $errors->get('rapor'),
            true
        ));
        $this->assertDatabaseCount('rapor_signature_awal', 0);
    }

    public function test_validation_is_blocked_when_wali_note_is_missing(): void
    {
        $data = $this->reportCardData('SMK');
        $data['rapor']->update(['catatan_wali' => null]);

        $response = $this->actingAs($data['waka'])
            ->from(route('report-cards.initial-validation.index'))
            ->post(route('report-cards.initial-validation.store', $data['member']));

        $response->assertRedirect(route('report-cards.initial-validation.index'))
            ->assertSessionHasErrors('rapor');
        $response->assertSessionHas('errors', fn (ViewErrorBag $errors): bool => in_array(
            'Catatan Wali Kelas belum diisi.',
            $errors->get('rapor'),
            true
        ));
        $this->assertDatabaseCount('rapor_signature_awal', 0);
    }

    public function test_legacy_snapshot_shape_is_preserved_when_wali_content_is_empty(): void
    {
        $data = $this->reportCardData('SD');
        $data['rapor']->update([
            'predikat_spiritual' => null,
            'deskripsi_spiritual' => null,
            'predikat_sosial' => null,
            'deskripsi_sosial' => null,
            'catatan_wali' => null,
        ]);

        $snapshot = app(ReportCardSnapshotBuilder::class)->build(
            $data['member'],
            $data['rapor']->fresh()
        );

        $this->assertArrayNotHasKey('wali_report', $snapshot);
    }

    public function test_all_supported_levels_receive_a_signed_initial_validation(): void
    {
        $this->travelTo('2026-12-29 00:42:12');

        foreach (['SD', 'SMP', 'SMA', 'SMK'] as $level) {
            $data = $this->reportCardData($level);

            $response = $this->actingAs($data['waka'])
                ->from(route('report-cards.initial-validation.index'))
                ->post(route('report-cards.initial-validation.store', $data['member']));

            $response->assertRedirect(route('report-cards.initial-validation.index'))
                ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.')
                ->assertSessionHas('verifyUrl');

            $rapor = Rapor::query()
                ->where('anggota_rombel_id', $data['member']->getKey())
                ->where('semester_id', $data['semester']->getKey())
                ->firstOrFail();
            $signature = RaporSignatureAwal::query()
                ->where('rapor_id', $rapor->getKey())
                ->firstOrFail();

            $this->assertSame('verified_by_wakakur', $rapor->status);
            $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $rapor->content_hash);
            $this->assertSame((int) $data['waka']->getKey(), (int) $signature->signer_id);
            $this->assertSame('Waka Kurikulum', $signature->signer_role);
            $this->assertNotNull($signature->signed_at);

            $verifyUrl = (string) session('verifyUrl');
            $signedAt = '29-12-2026 07:42:12';
            $response->assertSessionHas('signatureInfo.signed_at', $signedAt);

            $this->get(route('report-cards.initial-validation.index'))
                ->assertOk()
                ->assertSee('Validasi awal diterbitkan')
                ->assertDontSee('Lihat QR')
                ->assertDontSee('QR Signature Awal');

            Auth::logout();

            $this->get($verifyUrl)
                ->assertOk()
                ->assertSee('Validasi Awal Wakakur terverifikasi')
                ->assertSee($data['member']->siswa->nama)
                ->assertSee($signedAt);
        }
    }

    public function test_editing_a_grade_revokes_the_initial_validation_signature(): void
    {
        $data = $this->reportCardData('SMA');

        $response = $this->actingAs($data['waka'])
            ->from(route('report-cards.initial-validation.index'))
            ->post(route('report-cards.initial-validation.store', $data['member']));
        $verifyUrl = (string) session('verifyUrl');

        $this->actingAs($data['teacherUser'])
            ->post(route('guru-mapel.input-nilai.store'), [
                'penugasan' => $data['mengajar']->getKey(),
                'nilai' => [
                    $data['member']->getKey() => [
                        $data['components'][0]->getKey() => '91.00',
                        $data['components'][1]->getKey() => '90.00',
                    ],
                ],
            ])
            ->assertRedirect(route('guru-mapel.input-nilai.index', [
                'penugasan' => $data['mengajar']->getKey(),
            ]));

        $rapor = Rapor::query()->firstOrFail();
        $signature = RaporSignatureAwal::query()->firstOrFail();

        $this->assertSame('initial_validation_revoked', $rapor->status);
        $this->assertNotNull($signature->fresh()->revoked_at);

        Auth::logout();

        $this->get($verifyUrl)
            ->assertOk()
            ->assertSee('Tanda Tangan rapor tidak berlaku');
    }

    public function test_wali_editing_attitude_revokes_the_signature_and_invalidates_its_qr(): void
    {
        $data = $this->reportCardData('SMA');

        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');
        $verifyUrl = (string) session('verifyUrl');
        $signature = RaporSignatureAwal::query()->firstOrFail();

        $this->actingAs($data['wali'])
            ->put(route('wali-kelas.sikap.update', $data['member']), [
                'predikat_spiritual' => 'baik',
                'deskripsi_spiritual' => 'Menunjukkan sikap spiritual yang baik.',
                'predikat_sosial' => 'baik',
                'deskripsi_sosial' => 'Bersikap baik kepada teman.',
                'rombel_id' => $data['rombel']->getKey(),
                '_target' => $data['member']->getKey(),
            ])
            ->assertRedirect(route('wali-kelas.sikap.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]))
            ->assertSessionHas('status', 'Data sikap siswa berhasil diperbarui.');

        $this->assertDatabaseHas('rapor', [
            'id' => $data['rapor']->getKey(),
            'status' => 'initial_validation_revoked',
            'predikat_spiritual' => 'baik',
        ]);
        $this->assertNotNull($signature->fresh()->revoked_at);

        Auth::logout();

        $this->get($verifyUrl)
            ->assertOk()
            ->assertSee('Tanda Tangan rapor tidak berlaku');
    }

    public function test_wali_editing_note_revokes_the_signature_and_invalidates_its_qr(): void
    {
        $data = $this->reportCardData('SMP');

        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');
        $verifyUrl = (string) session('verifyUrl');
        $signature = RaporSignatureAwal::query()->firstOrFail();

        $this->actingAs($data['wali'])
            ->put(route('wali-kelas.catatan-wali.update', $data['member']), [
                'catatan_wali' => 'Perlu pendampingan lebih teratur.',
            ])
            ->assertRedirect(route('wali-kelas.catatan-wali.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]))
            ->assertSessionHas('status', 'Catatan Wali Kelas berhasil diperbarui.');

        $this->assertDatabaseHas('rapor', [
            'id' => $data['rapor']->getKey(),
            'status' => 'initial_validation_revoked',
            'catatan_wali' => 'Perlu pendampingan lebih teratur.',
        ]);
        $this->assertNotNull($signature->fresh()->revoked_at);

        Auth::logout();

        $this->get($verifyUrl)
            ->assertOk()
            ->assertSee('Tanda Tangan rapor tidak berlaku');
    }

    public function test_wakakur_cannot_validate_a_student_from_another_jenjang(): void
    {
        $data = $this->reportCardData('SD');
        $otherJenjang = Jenjang::factory()->create([
            'kode_jenjang' => 'SMP',
            'nama_jenjang' => 'SMP',
        ]);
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

        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $otherMember))
            ->assertNotFound();

        $this->assertDatabaseMissing('rapor', [
            'anggota_rombel_id' => $otherMember->getKey(),
        ]);
    }

    public function test_initial_validation_has_no_wakakur_qr_route(): void
    {
        $data = $this->reportCardData('SD');
        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');

        $this->assertFalse(app('router')->has('report-cards.initial-validation.qr'));
    }

    public function test_users_without_the_wakakur_permission_cannot_open_initial_validation(): void
    {
        $data = $this->reportCardData('SMK');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('report-cards.initial-validation.index'))
            ->assertForbidden();
    }

    public function test_users_without_wali_class_permission_cannot_sign_a_report_for_qr(): void
    {
        $data = $this->reportCardData('SMP');
        $this->actingAs($data['waka'])
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('wali-kelas.rapor-e.sign', $data['member']))
            ->assertForbidden();
    }

    /**
     * @return array{
     *     waka: User,
     *     wali: User,
     *     teacherUser: User,
     *     member: AnggotaRombel,
     *     rombel: Rombel,
     *     semester: Semester,
     *     rapor: Rapor,
     *     grade: Nilai,
     *     mengajar: Mengajar,
     *     components: array{KomponenPenilaian, KomponenPenilaian}
     * }
     */
    private function reportCardData(string $level): array
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);

        $jenjang = Jenjang::factory()->create([
            'kode_jenjang' => $level,
            'nama_jenjang' => $level,
        ]);
        $school = Sekolah::factory()->for($jenjang)->create();
        $year = TahunAjaran::factory()->for($school)->create(['status' => 'aktif']);
        $semester = Semester::factory()->for($year)->create(['status' => 'aktif']);
        $class = Kelas::factory()->for($jenjang)->create();
        $rombel = Rombel::factory()
            ->for($school)
            ->for($class)
            ->for($semester)
            ->create();
        $wali = User::factory()->create();
        $wali->assignRole('Wali Kelas');
        $waliPosition = Jabatan::factory()->for($jenjang)->create([
            'nama_jabatan' => 'Wali Kelas',
        ]);
        $waliAssignment = UserJabatan::factory()
            ->for($wali, 'user')
            ->for($waliPosition, 'jabatan')
            ->for($school)
            ->for($semester)
            ->create();
        $rombel->update(['user_jabatan_id' => $waliAssignment->getKey()]);
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        $teacherUser = User::factory()->create();
        $teacherUser->assignRole('Guru Mapel');
        $teacher = Guru::factory()->for($teacherUser)->for($school)->create();
        $teacherAssignment = PenugasanGuru::factory()
            ->for($teacher)
            ->for($school)
            ->for($semester)
            ->create();
        $category = KategoriMapel::factory()->for($jenjang)->create();
        $mapel = Mapel::factory()->for($category)->create([
            'jenjang_id' => $jenjang->getKey(),
            'nama_mapel' => 'Matematika',
            'status' => 'aktif',
        ]);
        $mapelRombel = MapelRombel::factory()
            ->for($mapel)
            ->for($rombel)
            ->for($semester)
            ->create([
                'nilai_kkm' => '75.00',
                'status_kkm' => 'aktif',
            ]);
        $mengajar = Mengajar::factory()
            ->for($teacherAssignment, 'penugasanGuru')
            ->for($mapelRombel, 'mapelRombel')
            ->create();
        $components = [
            KomponenPenilaian::factory()->for($jenjang)->create([
                'nama_komponen' => 'Tugas',
                'bobot' => '60.00',
            ]),
            KomponenPenilaian::factory()->for($jenjang)->create([
                'nama_komponen' => 'Ujian',
                'bobot' => '40.00',
            ]),
        ];

        $student = Siswa::factory()->for($school)->create([
            'nama' => 'Siswa Validasi '.$level,
            'nis' => 'NIS-'.$level,
        ]);
        $member = AnggotaRombel::factory()
            ->for($rombel)
            ->for($student)
            ->create();
        $grade = Nilai::factory()
            ->for($mengajar, 'mengajar')
            ->for($member, 'anggotaRombel')
            ->create();
        $grade->detailNilai()->createMany([
            ['komponen_penilaian_id' => $components[0]->getKey(), 'nilai' => '80.00'],
            ['komponen_penilaian_id' => $components[1]->getKey(), 'nilai' => '90.00'],
        ]);
        Absensi::factory()
            ->for($member)
            ->for($semester)
            ->create(['total_hadir' => 100]);
        PengaturanRapor::query()->create([
            'sekolah_id' => $school->getKey(),
            'nama_kepala_sekolah' => 'Kepala Sekolah',
            'nip_kepala_sekolah' => '1234567890',
            'tempat_terbit' => 'Bandung',
            'tanggal_terbit' => '2026-12-28',
        ]);
        $rapor = Rapor::query()->create([
            'anggota_rombel_id' => $member->getKey(),
            'semester_id' => $semester->getKey(),
            'status' => 'draft',
            'predikat_spiritual' => 'sangat_baik',
            'deskripsi_spiritual' => 'Menunjukkan sikap spiritual yang sangat baik.',
            'predikat_sosial' => 'baik',
            'deskripsi_sosial' => 'Menunjukkan sikap sosial yang baik.',
            'catatan_wali' => 'Terus pertahankan semangat belajar.',
        ]);

        return compact(
            'waka',
            'wali',
            'teacherUser',
            'member',
            'rombel',
            'semester',
            'rapor',
            'grade',
            'mengajar',
            'components'
        );
    }
}
