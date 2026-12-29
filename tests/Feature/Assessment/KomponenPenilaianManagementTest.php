<?php

namespace Tests\Feature\Assessment;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KomponenPenilaianManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_create_update_delete_and_view_components_for_assigned_jenjang(): void
    {
        $jenjang = $this->jenjang('SD');
        $otherJenjang = $this->jenjang('SMP');
        $waka = $this->wakaFor($jenjang);
        $componentName = 'Ulangan Harian <script>alert("x")</script>';

        $this->actingAs($waka)
            ->post(route('komponen-penilaian.store'), [
                'nama_komponen' => $componentName,
                'bobot' => '25.50',
                'keterangan' => 'Penilaian rutin.',
                'jenjang_id' => $otherJenjang->getKey(),
            ])
            ->assertRedirect(route('komponen-penilaian.index'));

        $komponenPenilaian = KomponenPenilaian::query()->firstOrFail();
        $this->assertDatabaseHas('komponen_penilaian', [
            'id' => $komponenPenilaian->id,
            'jenjang_id' => $jenjang->id,
            'nama_komponen' => $componentName,
            'bobot' => '25.50',
        ]);

        $this->actingAs($waka)
            ->get(route('komponen-penilaian.index'))
            ->assertOk()
            ->assertSee('Nama Komponen')
            ->assertSee('Bobot')
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("x")</script>', false);

        $this->actingAs($waka)
            ->put(route('komponen-penilaian.update', $komponenPenilaian), [
                'nama_komponen' => 'Penilaian Tengah Semester',
                'bobot' => '40.00',
                'keterangan' => 'Nilai tengah semester.',
            ])
            ->assertRedirect(route('komponen-penilaian.index'));

        $this->assertDatabaseHas('komponen_penilaian', [
            'id' => $komponenPenilaian->id,
            'nama_komponen' => 'Penilaian Tengah Semester',
            'bobot' => '40.00',
        ]);

        $this->actingAs($waka)
            ->delete(route('komponen-penilaian.destroy', $komponenPenilaian))
            ->assertRedirect(route('komponen-penilaian.index'));

        $this->assertDatabaseMissing('komponen_penilaian', ['id' => $komponenPenilaian->id]);
    }

    public function test_waka_cannot_view_or_change_components_from_another_jenjang(): void
    {
        $assignedJenjang = $this->jenjang('SD');
        $otherJenjang = $this->jenjang('SMP');
        $waka = $this->wakaFor($assignedJenjang);
        $foreignComponent = KomponenPenilaian::factory()->for($otherJenjang)->create([
            'nama_komponen' => 'Komponen Jenjang Lain',
        ]);

        $this->actingAs($waka)
            ->get(route('komponen-penilaian.index'))
            ->assertOk()
            ->assertDontSee('Komponen Jenjang Lain');

        $this->actingAs($waka)
            ->put(route('komponen-penilaian.update', $foreignComponent), [
                'nama_komponen' => 'Perubahan Tidak Sah',
                'bobot' => '50.00',
                'keterangan' => null,
            ])
            ->assertNotFound();

        $this->actingAs($waka)
            ->delete(route('komponen-penilaian.destroy', $foreignComponent))
            ->assertNotFound();

        $this->assertModelExists($foreignComponent);
    }

    public function test_component_names_are_unique_within_each_jenjang(): void
    {
        $jenjang = $this->jenjang('SD');
        $waka = $this->wakaFor($jenjang);
        KomponenPenilaian::factory()->for($jenjang)->create([
            'nama_komponen' => 'Ulangan Harian',
        ]);

        $this->actingAs($waka)
            ->post(route('komponen-penilaian.store'), [
                'nama_komponen' => 'Ulangan Harian',
                'bobot' => '20',
                'keterangan' => null,
            ])
            ->assertSessionHasErrors([
                'nama_komponen' => 'Nama komponen sudah digunakan pada jenjang ini.',
            ]);

        $this->assertDatabaseCount('komponen_penilaian', 1);

        $otherJenjang = $this->jenjang('SMP');
        $otherWaka = $this->wakaFor($otherJenjang);

        $this->actingAs($otherWaka)
            ->post(route('komponen-penilaian.store'), [
                'nama_komponen' => 'Ulangan Harian',
                'bobot' => '20',
                'keterangan' => null,
            ])
            ->assertRedirect(route('komponen-penilaian.index'));

        $this->assertDatabaseCount('komponen_penilaian', 2);
    }

    public function test_component_weight_is_limited_to_one_hundred_and_two_decimal_places(): void
    {
        $jenjang = $this->jenjang('SD');
        $waka = $this->wakaFor($jenjang);

        $this->actingAs($waka)
            ->post(route('komponen-penilaian.store'), [
                'nama_komponen' => 'Bobot Terlalu Besar',
                'bobot' => '100.01',
                'keterangan' => null,
            ])
            ->assertSessionHasErrors([
                'bobot' => 'Bobot harus berada di antara 0 dan 100.',
            ]);

        $this->actingAs($waka)
            ->post(route('komponen-penilaian.store'), [
                'nama_komponen' => 'Bobot Terlalu Presisi',
                'bobot' => '25.123',
                'keterangan' => null,
            ])
            ->assertSessionHasErrors([
                'bobot' => 'Bobot maksimal memiliki 2 angka di belakang koma.',
            ]);

        $this->actingAs($waka)
            ->post(route('komponen-penilaian.store'), [
                'nama_komponen' => 'Bobot Negatif',
                'bobot' => '-0.01',
                'keterangan' => null,
            ])
            ->assertSessionHasErrors([
                'bobot' => 'Bobot harus berada di antara 0 dan 100.',
            ]);

        $this->assertDatabaseCount('komponen_penilaian', 0);
    }

    public function test_component_management_requires_login_and_permission(): void
    {
        $this->get(route('komponen-penilaian.index'))
            ->assertRedirect(route('login'));

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);
        $user = User::factory()->create();
        $user->assignRole('Guru Mapel');

        $this->actingAs($user)
            ->get(route('komponen-penilaian.index'))
            ->assertForbidden();
    }

    private function wakaFor(Jenjang $jenjang): User
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->assignRole('Waka Kurikulum');
        $user->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $user;
    }

    private function jenjang(string $kode): Jenjang
    {
        return Jenjang::factory()->create([
            'kode_jenjang' => $kode,
            'nama_jenjang' => $kode,
        ]);
    }
}
