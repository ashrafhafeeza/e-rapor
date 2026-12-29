<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Mapel;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapelManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_manage_categories_and_subjects_for_assigned_jenjang(): void
    {
        $jenjang = $this->jenjang('SD');
        $user = $this->wakaFor($jenjang);

        $this->actingAs($user)->post(route('kategori-mapel.store'), [
            'kode_kategori' => 'UMUM',
            'nama_kategori' => 'Kelompok Umum',
            'deskripsi' => 'Mapel umum.',
            'status' => 'aktif',
        ])->assertRedirect(route('kategori-mapel.index'));

        $kategoriMapel = KategoriMapel::query()->firstOrFail();
        $this->assertDatabaseHas('kategori_mapel', [
            'id' => $kategoriMapel->id,
            'jenjang_id' => $jenjang->id,
            'kode_kategori' => 'UMUM',
        ]);
        $this->actingAs($user)->get(route('kategori-mapel.index'))
            ->assertOk()
            ->assertSee('id="academicFormModal"', false)
            ->assertSee('Kelompok Umum');

        $this->actingAs($user)->put(route('kategori-mapel.update', $kategoriMapel), [
            'kode_kategori' => 'UMUM',
            'nama_kategori' => '<script>Kelompok Umum</script>',
            'deskripsi' => 'Kategori yang diperbarui.',
            'status' => 'aktif',
        ])->assertRedirect(route('kategori-mapel.index'));

        $this->actingAs($user)->get(route('kategori-mapel.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;Kelompok Umum&lt;/script&gt;', false)
            ->assertDontSee('<script>Kelompok Umum</script>', false);

        $this->actingAs($user)->post(route('mapel.store'), [
            'kategori_mapel_id' => $kategoriMapel->id,
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika',
            'deskripsi' => null,
            'status' => 'aktif',
        ])->assertRedirect(route('mapel.index'));

        $mapel = Mapel::query()->firstOrFail();
        $this->assertDatabaseHas('mapel', [
            'id' => $mapel->id,
            'jenjang_id' => $jenjang->id,
            'kategori_mapel_id' => $kategoriMapel->id,
            'kode_mapel' => 'MTK',
        ]);
        $this->actingAs($user)->get(route('mapel.index'))
            ->assertOk()
            ->assertSee('id="academicFormModal"', false)
            ->assertSee('Matematika');

        $this->actingAs($user)->put(route('mapel.update', $mapel), [
            'kategori_mapel_id' => $kategoriMapel->id,
            'kode_mapel' => 'MAT',
            'nama_mapel' => 'Matematika Dasar',
            'status' => 'aktif',
        ])->assertRedirect(route('mapel.index'));

        $this->assertDatabaseHas('mapel', [
            'id' => $mapel->id,
            'kode_mapel' => 'MAT',
            'nama_mapel' => 'Matematika Dasar',
        ]);

        $this->actingAs($user)->delete(route('mapel.destroy', $mapel))
            ->assertRedirect(route('mapel.index'));
        $this->actingAs($user)->delete(route('kategori-mapel.destroy', $kategoriMapel))
            ->assertRedirect(route('kategori-mapel.index'));

        $this->assertDatabaseMissing('mapel', ['id' => $mapel->id]);
        $this->assertDatabaseMissing('kategori_mapel', ['id' => $kategoriMapel->id]);
    }

    public function test_waka_cannot_use_a_category_from_another_jenjang(): void
    {
        $jenjang = $this->jenjang('SD');
        $otherJenjang = $this->jenjang('SMP');
        $user = $this->wakaFor($jenjang);
        $foreignCategory = KategoriMapel::factory()->for($otherJenjang)->create();

        $this->actingAs($user)->post(route('mapel.store'), [
            'kategori_mapel_id' => $foreignCategory->id,
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika',
            'status' => 'aktif',
        ])->assertSessionHasErrors('kategori_mapel_id');

        $this->assertDatabaseCount('mapel', 0);
    }

    public function test_waka_cannot_view_or_change_records_from_another_jenjang(): void
    {
        $jenjang = $this->jenjang('SD');
        $otherJenjang = $this->jenjang('SMP');
        $user = $this->wakaFor($jenjang);
        $foreignCategory = KategoriMapel::factory()->for($otherJenjang)->create();
        $foreignMapel = Mapel::factory()->for($foreignCategory)->create();

        $this->actingAs($user)->get(route('kategori-mapel.index'))
            ->assertOk()
            ->assertDontSee($foreignCategory->nama_kategori);
        $this->actingAs($user)->get(route('mapel.index'))
            ->assertOk()
            ->assertDontSee($foreignMapel->nama_mapel);

        $this->actingAs($user)->put(route('kategori-mapel.update', $foreignCategory), [
            'kode_kategori' => $foreignCategory->kode_kategori,
            'nama_kategori' => 'Kategori Asing',
            'status' => 'aktif',
        ])->assertNotFound();

        $this->actingAs($user)->delete(route('mapel.destroy', $foreignMapel))
            ->assertNotFound();
    }

    public function test_category_cannot_be_deleted_while_a_subject_uses_it(): void
    {
        $jenjang = $this->jenjang('SD');
        $user = $this->wakaFor($jenjang);
        $kategoriMapel = KategoriMapel::factory()->for($jenjang)->create();
        Mapel::factory()->for($kategoriMapel)->create();

        $this->actingAs($user)->delete(route('kategori-mapel.destroy', $kategoriMapel))
            ->assertRedirect(route('kategori-mapel.index'))
            ->assertSessionHasErrors('kategori_mapel');

        $this->assertModelExists($kategoriMapel);
    }

    public function test_category_and_subject_codes_must_be_unique_within_their_jenjang(): void
    {
        $jenjang = $this->jenjang('SD');
        $user = $this->wakaFor($jenjang);
        $kategoriMapel = KategoriMapel::factory()->for($jenjang)->create([
            'kode_kategori' => 'UMUM',
            'nama_kategori' => 'Umum',
        ]);
        $mapel = Mapel::factory()->for($kategoriMapel)->create([
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika',
        ]);

        $this->actingAs($user)->post(route('kategori-mapel.store'), [
            'kode_kategori' => 'UMUM',
            'nama_kategori' => 'Kategori Lain',
            'status' => 'aktif',
        ])->assertSessionHasErrors('kode_kategori');

        $this->actingAs($user)->post(route('mapel.store'), [
            'kategori_mapel_id' => $kategoriMapel->id,
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika Lain',
            'status' => 'aktif',
        ])->assertSessionHasErrors('kode_mapel');

        $this->assertModelExists($mapel);
        $this->assertDatabaseCount('mapel', 1);
    }

    public function test_users_without_subject_management_permission_are_forbidden(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->assignRole('Yayasan');

        $this->actingAs($user)->get(route('kategori-mapel.index'))->assertForbidden();
        $this->actingAs($user)->get(route('mapel.index'))->assertForbidden();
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
