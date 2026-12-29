<?php

namespace Tests\Feature\ReportCard\Concerns;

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
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;

trait CreatesReportCardWorkflow
{
    /**
     * @return array{
     *     waka: User,
     *     wali: User,
     *     kepsek: User,
     *     teacher: User,
     *     member: AnggotaRombel,
     *     school: Sekolah,
     *     semester: Semester,
     *     rombel: Rombel,
     *     rapor: Rapor,
     *     grade: Nilai,
     *     mengajar: Mengajar,
     *     components: array{KomponenPenilaian, KomponenPenilaian}
     * }
     */
    protected function createReportCardWorkflowData(): array
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);

        $jenjang = Jenjang::factory()->create([
            'kode_jenjang' => 'SMP',
            'nama_jenjang' => 'SMP',
        ]);
        $school = Sekolah::factory()->for($jenjang)->create();
        $year = TahunAjaran::factory()->for($school)->create(['status' => 'aktif']);
        $semester = Semester::factory()->for($year)->create(['status' => 'aktif']);
        $kelas = Kelas::factory()->for($jenjang)->create();
        $wali = User::factory()->create();
        $wali->assignRole('Wali Kelas');
        Guru::factory()->for($wali)->for($school)->create([
            'nama' => $wali->nama,
            'nip' => '198001012026011003',
        ]);
        $waliPosition = Jabatan::factory()->for($jenjang)->create([
            'nama_jabatan' => 'Wali Kelas',
        ]);
        $waliAssignment = UserJabatan::factory()
            ->for($wali, 'user')
            ->for($waliPosition, 'jabatan')
            ->for($school)
            ->for($semester)
            ->create();
        $rombel = Rombel::factory()
            ->for($school)
            ->for($kelas)
            ->for($semester)
            ->create([
                'nama_rombel' => '8-A',
                'user_jabatan_id' => $waliAssignment->getKey(),
            ]);

        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);
        Guru::factory()->for($waka)->for($school)->create([
            'nama' => 'Waka Kurikulum',
            'nip' => '198001012026011001',
        ]);

        $kepsek = User::factory()->create();
        $kepsek->assignRole('Kepsek');
        Guru::factory()->for($kepsek)->for($school)->create([
            'nama' => 'Kepala Sekolah',
            'nip' => '197001012026011002',
        ]);
        $kepsekPosition = Jabatan::factory()->for($jenjang)->create([
            'nama_jabatan' => 'Kepala Sekolah',
        ]);
        UserJabatan::factory()
            ->for($kepsek, 'user')
            ->for($kepsekPosition, 'jabatan')
            ->for($school)
            ->for($semester)
            ->create();

        $teacher = User::factory()->create();
        $teacher->assignRole('Guru Mapel');
        $guru = Guru::factory()->for($teacher)->for($school)->create();
        $teacherAssignment = PenugasanGuru::factory()
            ->for($guru)
            ->for($school)
            ->for($semester)
            ->create();
        $category = KategoriMapel::factory()->for($jenjang)->create([
            'nama_kategori' => 'Wajib',
            'kode_kategori' => 'WAJIB',
        ]);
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
            'nama' => 'Siswa Cetak Rapor',
            'nis' => 'SMP-001',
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
            'status_kenaikan' => 'naik',
            'kelas_tujuan' => 'Kelas 9',
        ]);

        return compact(
            'waka',
            'wali',
            'kepsek',
            'teacher',
            'member',
            'school',
            'semester',
            'rombel',
            'rapor',
            'grade',
            'mengajar',
            'components'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function validateAndApproveReportCard(array $data): Rapor
    {
        $this->actingAs($data['waka'])
            ->from(route('report-cards.initial-validation.index'))
            ->post(route('report-cards.initial-validation.store', $data['member']))
            ->assertRedirect(route('report-cards.initial-validation.index'))
            ->assertSessionHas('status', 'Validasi Awal berhasil diterbitkan.');

        $rapor = Rapor::query()
            ->where('anggota_rombel_id', $data['member']->getKey())
            ->where('semester_id', $data['semester']->getKey())
            ->firstOrFail();

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.rapor-e.sign', $data['member']))
            ->assertRedirect(route('wali-kelas.rapor-e.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]))
            ->assertSessionHas('status', 'QR tanda tangan Wali Kelas berhasil diterbitkan.');

        $this->actingAs($data['kepsek'])
            ->post(route('kepsek.report-cards.approvals.store', $rapor))
            ->assertRedirect(route('kepsek.report-cards.approvals.index'))
            ->assertSessionHas('status', 'Rapor berhasil disetujui Kepala Sekolah.');

        return $rapor->fresh();
    }
}
