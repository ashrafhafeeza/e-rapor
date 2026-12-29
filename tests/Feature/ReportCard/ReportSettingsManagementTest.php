<?php

namespace Tests\Feature\ReportCard;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\UserJabatan;
use App\Domains\ReportCard\Models\PengaturanRapor;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportSettingsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_save_report_settings_and_replace_the_school_logo(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $waka = $this->createWakaForJenjang($jenjang);
        $school = Sekolah::factory()->for($jenjang)->create();
        Storage::fake('public');

        $this->actingAs($waka)
            ->put(route('pengaturan-rapor.update', $school), $this->validSettings([
                'logo_rapor' => UploadedFile::fake()->image('logo-lama.png'),
            ]))
            ->assertRedirect(route('pengaturan-rapor.index'));

        $settings = PengaturanRapor::query()->where('sekolah_id', $school->id)->firstOrFail();
        $oldLogoPath = $settings->logo_rapor;

        $this->assertDatabaseHas('pengaturan_rapor', [
            'sekolah_id' => $school->id,
            'nama_kepala_sekolah' => 'Aditya Pratama',
            'nip_kepala_sekolah' => '1219841298',
            'tempat_terbit' => 'Bekasi',
        ]);
        $this->assertSame('2026-10-07', $settings->tanggal_terbit->toDateString());
        Storage::disk('public')->assertExists($oldLogoPath);

        $this->actingAs($waka)
            ->put(route('pengaturan-rapor.update', $school), $this->validSettings())
            ->assertRedirect(route('pengaturan-rapor.index'));

        $settings->refresh();
        $this->assertSame($oldLogoPath, $settings->logo_rapor);
        Storage::disk('public')->assertExists($oldLogoPath);

        $this->actingAs($waka)
            ->put(route('pengaturan-rapor.update', $school), $this->validSettings([
                'nama_kepala_sekolah' => 'Siti Rahma',
                'logo_rapor' => UploadedFile::fake()->image('logo-baru.png'),
            ]))
            ->assertRedirect(route('pengaturan-rapor.index'));

        $settings->refresh();
        $this->assertSame('Siti Rahma', $settings->nama_kepala_sekolah);
        $this->assertDatabaseCount('pengaturan_rapor', 1);
        Storage::disk('public')->assertMissing($oldLogoPath);
        Storage::disk('public')->assertExists($settings->logo_rapor);

        $this->actingAs($waka)
            ->get(route('pengaturan-rapor.index'))
            ->assertOk()
            ->assertSee('Edit Pengaturan Rapor')
            ->assertSee($school->nama_sekolah);
    }

    public function test_report_settings_and_snapshot_use_active_kepsek_profile(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $waka = $this->createWakaForJenjang($jenjang);
        $school = Sekolah::factory()->for($jenjang)->create();

        $kepsek = User::factory()->create();
        $kepsek->assignRole('Kepsek');
        Guru::factory()->for($kepsek)->for($school)->create([
            'nama' => 'Ujang',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'M.Pd.',
            'nip' => '4575686',
        ]);
        $position = Jabatan::factory()->for($jenjang)->create([
            'nama_jabatan' => 'Kepala Sekolah',
        ]);
        UserJabatan::factory()
            ->for($kepsek, 'user')
            ->for($position, 'jabatan')
            ->for($school)
            ->create(['status' => 'aktif']);

        $this->actingAs($waka)
            ->put(route('pengaturan-rapor.update', $school), $this->validSettings([
                'nama_kepala_sekolah' => 'Nama Manual Lama',
                'nip_kepala_sekolah' => '000000',
            ]))
            ->assertRedirect(route('pengaturan-rapor.index'));

        $settings = PengaturanRapor::query()->where('sekolah_id', $school->id)->firstOrFail();
        $this->assertSame('Dr. Ujang M.Pd.', $settings->nama_kepala_sekolah);
        $this->assertSame('4575686', $settings->nip_kepala_sekolah);

        $this->actingAs($waka)
            ->get(route('pengaturan-rapor.index'))
            ->assertOk()
            ->assertSee('Dr. Ujang M.Pd.')
            ->assertSee('4575686')
            ->assertSee('readonly', false);
    }

    public function test_waka_cannot_update_report_settings_for_another_jenjang(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $waka = $this->createWakaForJenjang($jenjang);
        $foreignSchool = Sekolah::factory()->for($otherJenjang)->create();

        $this->actingAs($waka)
            ->put(route('pengaturan-rapor.update', $foreignSchool), $this->validSettings())
            ->assertNotFound();

        $this->assertDatabaseMissing('pengaturan_rapor', ['sekolah_id' => $foreignSchool->id]);
    }

    public function test_report_settings_reject_an_unsupported_logo_without_saving(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $waka = $this->createWakaForJenjang($jenjang);
        $school = Sekolah::factory()->for($jenjang)->create();
        Storage::fake('public');

        $this->actingAs($waka)
            ->put(route('pengaturan-rapor.update', $school), $this->validSettings([
                'logo_rapor' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
            ]))
            ->assertSessionHasErrors('logo_rapor');

        $this->assertDatabaseMissing('pengaturan_rapor', ['sekolah_id' => $school->id]);
        Storage::disk('public')->assertEmpty();
    }

    public function test_users_without_assignment_permission_cannot_open_report_settings(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('pengaturan-rapor.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'nama_kepala_sekolah' => 'Aditya Pratama',
            'nip_kepala_sekolah' => '1219841298',
            'tempat_terbit' => 'Bekasi',
            'tanggal_terbit' => '2026-10-07',
        ], $overrides);
    }

    private function createWakaForJenjang(Jenjang $jenjang): User
    {
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $waka;
    }
}
