<?php

namespace Tests\Feature;

use App\Domains\Administration\Models\Jenjang;
use App\Models\User;
use Database\Seeders\ItSupportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ItSupportSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_support_seeder_creates_configured_account_and_prerequisite_data(): void
    {
        $username = 'it-support.initial';
        $email = 'it-support.initial@example.test';
        $password = Str::random(48);
        $this->configureCredentials($username, $email, $password);

        $this->seed(ItSupportSeeder::class);

        $user = User::query()->where('username', $username)->firstOrFail();
        $this->assertSame('IT Support Yayasan', $user->nama);
        $this->assertSame($email, $user->email);
        $this->assertSame('aktif', $user->status);
        $this->assertSame(true, $user->must_change_password);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertTrue($user->hasRole('IT Support Yayasan'));
        $this->assertDatabaseCount('users', 1);

        $this->assertDatabaseHas('roles', ['name' => 'IT Support Yayasan']);
        $this->assertDatabaseHas('permissions', ['name' => 'backups.restore']);
        $jenjang = Jenjang::query()->where('kode_jenjang', 'SD')->firstOrFail();
        $this->assertDatabaseHas('kelas', [
            'jenjang_id' => $jenjang->getKey(),
            'tingkat' => 1,
        ]);
    }

    public function test_running_the_seeder_twice_does_not_change_an_existing_account(): void
    {
        $username = 'it-support.repeated';
        $email = 'it-support.repeated@example.test';
        $this->configureCredentials($username, $email, Str::random(48));

        $this->seed(ItSupportSeeder::class);

        $user = User::query()->where('username', $username)->firstOrFail();
        $replacementPassword = Str::random(48);
        $user->update([
            'nama' => 'Data Akun Dipertahankan',
            'email' => 'preserved@example.test',
            'password' => $replacementPassword,
            'status' => 'nonaktif',
            'must_change_password' => false,
        ]);
        $user->refresh();
        $storedPassword = $user->password;

        $this->configureCredentials($username, null, null);
        $this->seed(ItSupportSeeder::class);

        $user->refresh();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Data Akun Dipertahankan', $user->nama);
        $this->assertSame('preserved@example.test', $user->email);
        $this->assertSame('nonaktif', $user->status);
        $this->assertSame(false, $user->must_change_password);
        $this->assertSame($storedPassword, $user->password);
        $this->assertTrue(Hash::check($replacementPassword, $user->password));
    }

    public function test_seeder_fails_clearly_when_a_new_account_has_missing_configuration(): void
    {
        $this->configureCredentials('it-support.incomplete', null, null);

        try {
            $this->seed(ItSupportSeeder::class);
            $this->fail('The seeder should reject incomplete IT Support account configuration.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Cannot create the initial IT Support account. Set the following configuration values: '
                .'IT_SUPPORT_EMAIL, IT_SUPPORT_PASSWORD.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('roles', ['name' => 'IT Support Yayasan']);
        $this->assertDatabaseCount('users', 0);
    }

    private function configureCredentials(?string $username, ?string $email, ?string $password): void
    {
        config()->set('it_support.username', $username);
        config()->set('it_support.email', $email);
        config()->set('it_support.password', $password);
    }
}
