<?php

namespace Tests\Feature\Maintenance;

use App\Domains\Maintenance\Jobs\GenerateDatabaseBackup;
use App\Domains\Maintenance\Services\DatabaseBackupService;
use App\Models\DatabaseBackup;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_support_can_view_backup_history(): void
    {
        $user = $this->createItSupportUser();

        $response = $this->actingAs($user)->get(route('maintenance.backups.index'));

        $response->assertOk()
            ->assertViewIs('Maintenance.backups.index')
            ->assertSee('Backup Database')
            ->assertSee('Riwayat backup')
            ->assertSee('Belum ada riwayat backup database.');
    }

    public function test_backup_history_displays_completed_backups_without_exposing_file_paths(): void
    {
        $user = $this->createItSupportUser();
        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => 'database-backup-test.sql',
            'file_path' => 'backups/database-backup-test.sql',
            'status' => 'completed',
            'file_size' => 1024,
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('maintenance.backups.index'));

        $response->assertOk()
            ->assertSee('database-backup-test.sql')
            ->assertSee('Selesai')
            ->assertSee('1,0 KB')
            ->assertSee(route('maintenance.backups.download', $backup))
            ->assertDontSee('backups/database-backup-test.sql');
    }

    public function test_it_support_can_download_completed_backup_as_a_mysql_file(): void
    {
        $user = $this->createItSupportUser();
        Storage::fake('local');
        Storage::disk('local')->put('backups/database-backup-test.sql', 'mysqldump contents');

        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => 'database-backup-test.sql',
            'file_path' => 'backups/database-backup-test.sql',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)
            ->get(route('maintenance.backups.download', $backup));

        $response->assertDownload('database-backup-test.mysql');
        $this->assertSame('mysqldump contents', $response->streamedContent());
    }

    public function test_user_without_backup_download_permission_is_forbidden(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo('backups.view');

        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => 'database-backup-test.mysql',
            'file_path' => 'backups/database-backup-test.mysql',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('maintenance.backups.download', $backup))
            ->assertForbidden();
    }

    public function test_queued_backup_cannot_be_downloaded(): void
    {
        $user = $this->createItSupportUser();
        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => 'database-backup-test.mysql',
            'file_path' => 'backups/database-backup-test.mysql',
            'status' => 'queued',
        ]);

        $this->actingAs($user)
            ->get(route('maintenance.backups.download', $backup))
            ->assertNotFound();
    }

    public function test_completed_backup_with_missing_file_cannot_be_downloaded(): void
    {
        $user = $this->createItSupportUser();
        Storage::fake('local');

        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => 'database-backup-test.mysql',
            'file_path' => 'backups/database-backup-test.mysql',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('maintenance.backups.download', $backup))
            ->assertNotFound();
    }

    public function test_backup_path_outside_backup_directory_cannot_be_downloaded(): void
    {
        $user = $this->createItSupportUser();
        Storage::fake('local');
        Storage::disk('local')->put('other-file.txt', 'private contents');

        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => '../other-file.txt',
            'file_path' => 'backups/../other-file.txt',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('maintenance.backups.download', $backup))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login_for_backup_download(): void
    {
        $user = User::factory()->create();
        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => 'database-backup-test.mysql',
            'file_path' => 'backups/database-backup-test.mysql',
            'status' => 'completed',
        ]);

        $this->get(route('maintenance.backups.download', $backup))
            ->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_to_login_for_backup_history(): void
    {
        $this->get(route('maintenance.backups.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_backup_view_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('maintenance.backups.index'))
            ->assertForbidden();
    }

    public function test_user_without_backup_create_permission_cannot_request_backup(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->givePermissionTo('backups.view');

        $this->actingAs($user)
            ->post(route('maintenance.backups.store'))
            ->assertForbidden();
    }

    public function test_non_it_support_user_cannot_request_backup_even_with_permissions(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo(['backups.view', 'backups.create']);

        $this->actingAs($user)
            ->post(route('maintenance.backups.store'))
            ->assertForbidden();

        $this->assertDatabaseCount('database_backups', 0);
    }

    public function test_non_it_support_user_cannot_download_backup_even_with_permissions(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo(['backups.view', 'backups.download']);
        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => 'database-backup-test.mysql',
            'file_path' => 'backups/database-backup-test.mysql',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('maintenance.backups.download', $backup))
            ->assertForbidden();
    }

    public function test_backup_request_is_rejected_when_mysqldump_path_is_invalid(): void
    {
        $user = $this->createItSupportUser();
        config([
            'database.connections.'.config('database.default').'.driver' => 'mysql',
            'maintenance.backup.mysqldump_binary' => 'C:\\missing\\mysqldump.exe',
        ]);

        $response = $this->actingAs($user)
            ->from(route('maintenance.backups.index'))
            ->post(route('maintenance.backups.store'));

        $response->assertRedirect(route('maintenance.backups.index'))
            ->assertSessionHasErrors('backup');

        $this->assertDatabaseCount('database_backups', 0);
    }

    public function test_backup_finds_mysqldump_on_path_when_no_path_is_configured(): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'backup-binary-'.uniqid();
        mkdir($directory);

        $binaryName = DIRECTORY_SEPARATOR === '\\' ? 'mysqldump.exe' : 'mysqldump';
        $binaryPath = $directory.DIRECTORY_SEPARATOR.$binaryName;
        file_put_contents($binaryPath, '');

        if (DIRECTORY_SEPARATOR !== '\\') {
            chmod($binaryPath, 0700);
        }

        $originalPath = getenv('PATH');
        putenv('PATH='.$directory);

        config([
            'database.connections.'.config('database.default').'.driver' => 'mysql',
            'database.connections.'.config('database.default').'.url' => null,
            'maintenance.backup.mysqldump_binary' => null,
        ]);

        try {
            $this->assertNull(app(DatabaseBackupService::class)->configurationError());
        } finally {
            if ($originalPath === false) {
                putenv('PATH');
            } else {
                putenv('PATH='.$originalPath);
            }

            unlink($binaryPath);
            rmdir($directory);
        }
    }

    public function test_it_support_can_queue_a_backup(): void
    {
        $user = $this->createItSupportUser();
        Bus::fake();

        config([
            'database.connections.'.config('database.default').'.driver' => 'mysql',
            'maintenance.backup.mysqldump_binary' => PHP_BINARY,
        ]);

        $response = $this->actingAs($user)
            ->post(route('maintenance.backups.store'));

        $response->assertRedirect(route('maintenance.backups.index'))
            ->assertSessionHas('status', 'Permintaan backup telah masuk ke antrean.');

        $backup = DatabaseBackup::query()->firstOrFail();
        $this->assertSame('queued', $backup->status);
        $this->assertSame($user->getKey(), $backup->requested_by);
        $this->assertSame('mysql', pathinfo($backup->file_name, PATHINFO_EXTENSION));

        Bus::assertDispatched(GenerateDatabaseBackup::class, function (GenerateDatabaseBackup $job) use ($backup): bool {
            return $job->backupId === $backup->getKey()
                && $job->connection === 'maintenance'
                && $job->queue === 'maintenance';
        });
    }

    public function test_failed_backup_is_marked_failed_and_temporary_files_are_removed(): void
    {
        $user = $this->createItSupportUser();
        Storage::fake('local');
        config([
            'database.connections.'.config('database.default').'.driver' => 'mysql',
            'maintenance.backup.mysqldump_binary' => PHP_BINARY,
        ]);

        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => 'database-backup-test.sql',
            'file_path' => 'backups/database-backup-test.sql',
            'status' => 'queued',
        ]);

        try {
            app(DatabaseBackupService::class)->generate($backup->getKey());
            $this->fail('The non-mysqldump executable should fail the backup process.');
        } catch (RuntimeException) {
            $backupJob = new GenerateDatabaseBackup($backup->getKey());
            $backupJob->failed(new RuntimeException('Backup process failed.'));
        }

        $this->assertSame('failed', $backup->refresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles('backups'));
    }

    private function createItSupportUser(): User
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->assignRole('IT Support Yayasan');

        return $user;
    }
}
