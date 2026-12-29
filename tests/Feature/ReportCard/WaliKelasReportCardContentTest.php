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
use App\Domains\ReportCard\Models\Rapor;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasReportCardContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_can_save_attitude_and_note_for_assigned_students(): void
    {
        $data = $this->waliData();
        $member = $this->createMember($data['rombel'], $data['school'], 'Siswa Sikap');
        $spiritualDescription = '<script>spiritual()</script>';
        $socialDescription = '<img src=x onerror=attack()>';
        $waliNote = '<script>note()</script>';

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.sikap.store', $member), [
                'predikat_spiritual' => 'sangat_baik',
                'deskripsi_spiritual' => $spiritualDescription,
                'predikat_sosial' => 'baik',
                'deskripsi_sosial' => $socialDescription,
                'rombel_id' => $data['rombel']->getKey(),
                'status' => 'verified_by_wakakur',
                'content_hash' => str_repeat('0', 64),
                '_target' => $member->getKey(),
            ])
            ->assertRedirect(route('wali-kelas.sikap.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]))
            ->assertSessionHas('status', 'Data sikap siswa berhasil disimpan.');

        $rapor = Rapor::query()->where('anggota_rombel_id', $member->getKey())->firstOrFail();
        $this->assertDatabaseHas('rapor', [
            'id' => $rapor->getKey(),
            'semester_id' => $data['semester']->getKey(),
            'status' => 'draft',
            'content_hash' => null,
            'predikat_spiritual' => 'sangat_baik',
            'deskripsi_spiritual' => $spiritualDescription,
            'predikat_sosial' => 'baik',
            'deskripsi_sosial' => $socialDescription,
        ]);

        $this->actingAs($data['wali'])
            ->put(route('wali-kelas.catatan-wali.update', $member), [
                'catatan_wali' => $waliNote,
                'status_kenaikan' => 'naik',
                'kelas_tujuan' => 'Kelas 2',
                'rombel_id' => $data['rombel']->getKey(),
                '_target' => $member->getKey(),
            ])
            ->assertRedirect(route('wali-kelas.catatan-wali.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]))
            ->assertSessionHas('status', 'Catatan Wali Kelas berhasil diperbarui.');

        $this->assertDatabaseHas('rapor', [
            'id' => $rapor->getKey(),
            'catatan_wali' => $waliNote,
            'status_kenaikan' => 'naik',
            'kelas_tujuan' => 'Kelas 2',
        ]);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.sikap.index', ['rombel_id' => $data['rombel']->getKey()]))
            ->assertOk()
            ->assertSee('Siswa Sikap')
            ->assertSee('&lt;script&gt;spiritual()&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=attack()&gt;', false)
            ->assertDontSee($spiritualDescription, false)
            ->assertDontSee($socialDescription, false);

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.catatan-wali.index', ['rombel_id' => $data['rombel']->getKey()]))
            ->assertOk()
            ->assertSee('Siswa Sikap')
            ->assertSee('&lt;script&gt;note()&lt;/script&gt;', false)
            ->assertDontSee($waliNote, false);
    }

    public function test_wali_can_save_a_note_before_attitude_is_entered(): void
    {
        $data = $this->waliData();
        $member = $this->createMember($data['rombel'], $data['school'], 'Siswa Catatan Dulu');

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.catatan-wali.store', $member), [
                'catatan_wali' => 'Menunjukkan perkembangan belajar yang baik.',
                'rombel_id' => $data['rombel']->getKey(),
                '_target' => $member->getKey(),
            ])
            ->assertRedirect(route('wali-kelas.catatan-wali.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]));

        $rapor = Rapor::query()->where('anggota_rombel_id', $member->getKey())->firstOrFail();
        $this->assertSame('Menunjukkan perkembangan belajar yang baik.', $rapor->catatan_wali);

        $this->actingAs($data['wali'])
            ->put(route('wali-kelas.sikap.update', $member), [
                'predikat_spiritual' => 'cukup',
                'deskripsi_spiritual' => 'Perlu meningkatkan kedisiplinan dalam beribadah.',
                'predikat_sosial' => 'baik',
                'deskripsi_sosial' => 'Bersikap baik dan menghargai teman.',
                'rombel_id' => $data['rombel']->getKey(),
                '_target' => $member->getKey(),
            ])
            ->assertRedirect(route('wali-kelas.sikap.index', [
                'rombel_id' => $data['rombel']->getKey(),
            ]));

        $this->assertDatabaseHas('rapor', [
            'id' => $rapor->getKey(),
            'catatan_wali' => 'Menunjukkan perkembangan belajar yang baik.',
            'predikat_spiritual' => 'cukup',
            'predikat_sosial' => 'baik',
        ]);
    }

    public function test_invalid_attitude_predicate_and_missing_description_are_rejected(): void
    {
        $data = $this->waliData();
        $member = $this->createMember($data['rombel'], $data['school'], 'Siswa Tidak Lengkap');

        $this->actingAs($data['wali'])
            ->from(route('wali-kelas.sikap.index', ['rombel_id' => $data['rombel']->getKey()]))
            ->post(route('wali-kelas.sikap.store', $member), [
                'predikat_spiritual' => 'istimewa',
                'deskripsi_spiritual' => '',
                'predikat_sosial' => 'istimewa',
                'deskripsi_sosial' => '',
                'rombel_id' => $data['rombel']->getKey(),
                '_target' => $member->getKey(),
            ])
            ->assertSessionHasErrors([
                'predikat_spiritual' => 'Predikat Sikap Spiritual tidak valid.',
                'deskripsi_spiritual' => 'Deskripsi Sikap Spiritual wajib diisi.',
                'predikat_sosial' => 'Predikat Sikap Sosial tidak valid.',
                'deskripsi_sosial' => 'Deskripsi Sikap Sosial wajib diisi.',
            ]);

        $this->assertDatabaseMissing('rapor', [
            'anggota_rombel_id' => $member->getKey(),
            'semester_id' => $data['semester']->getKey(),
        ]);
    }

    public function test_wali_note_is_required(): void
    {
        $data = $this->waliData();
        $member = $this->createMember($data['rombel'], $data['school'], 'Siswa Tanpa Catatan');
        Rapor::query()->create([
            'anggota_rombel_id' => $member->getKey(),
            'semester_id' => $data['semester']->getKey(),
            'status' => 'draft',
            'predikat_spiritual' => 'baik',
            'deskripsi_spiritual' => 'Sikap spiritual baik.',
            'predikat_sosial' => 'baik',
            'deskripsi_sosial' => 'Sikap sosial baik.',
        ]);

        $this->actingAs($data['wali'])
            ->from(route('wali-kelas.catatan-wali.index', ['rombel_id' => $data['rombel']->getKey()]))
            ->put(route('wali-kelas.catatan-wali.update', $member), [
                'catatan_wali' => '',
                'rombel_id' => $data['rombel']->getKey(),
                '_target' => $member->getKey(),
            ])
            ->assertSessionHasErrors([
                'catatan_wali' => 'Catatan Wali Kelas wajib diisi.',
            ]);

        $this->assertDatabaseHas('rapor', [
            'anggota_rombel_id' => $member->getKey(),
            'semester_id' => $data['semester']->getKey(),
            'catatan_wali' => null,
        ]);
    }

    public function test_wali_cannot_access_members_from_another_assigned_roster(): void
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
            ->create([
                'nama_rombel' => '1-B',
                'user_jabatan_id' => $otherAssignment->getKey(),
            ]);
        $foreignMember = $this->createMember($otherRombel, $data['school'], 'Siswa Kelas Lain');

        $this->actingAs($data['wali'])
            ->get(route('wali-kelas.sikap.index', ['rombel_id' => $otherRombel->getKey()]))
            ->assertNotFound();

        $this->actingAs($data['wali'])
            ->post(route('wali-kelas.sikap.store', $foreignMember), [
                'predikat_spiritual' => 'baik',
                'deskripsi_spiritual' => 'Sikap spiritual baik.',
                'predikat_sosial' => 'baik',
                'deskripsi_sosial' => 'Sikap sosial baik.',
                'rombel_id' => $otherRombel->getKey(),
                '_target' => $foreignMember->getKey(),
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('rapor', [
            'anggota_rombel_id' => $foreignMember->getKey(),
        ]);
    }

    public function test_non_wali_with_view_permission_cannot_open_attitude_input(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->givePermissionTo('student-records.view');

        $this->actingAs($waka)
            ->get(route('wali-kelas.sikap.index'))
            ->assertForbidden();
    }

    public function test_wali_dashboard_shows_attitude_and_note_links(): void
    {
        $data = $this->waliData();

        $this->actingAs($data['wali'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Input Sikap')
            ->assertSee('Catatan Wali Kelas')
            ->assertSee('href="'.route('wali-kelas.sikap.index').'"', false)
            ->assertSee('href="'.route('wali-kelas.catatan-wali.index').'"', false);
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
        $jabatan = Jabatan::factory()->for($jenjang)->create([
            'nama_jabatan' => 'Wali Kelas',
        ]);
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
                'user_jabatan_id' => $assignment->getKey(),
            ]);

        return compact('wali', 'school', 'semester', 'kelas', 'rombel', 'jabatan');
    }

    private function createMember(Rombel $rombel, Sekolah $school, string $name): AnggotaRombel
    {
        $student = Siswa::factory()->for($school)->create(['nama' => $name]);

        return AnggotaRombel::factory()
            ->for($rombel)
            ->for($student)
            ->create();
    }
}
