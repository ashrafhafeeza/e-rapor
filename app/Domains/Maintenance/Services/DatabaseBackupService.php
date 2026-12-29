<?php

namespace App\Domains\Maintenance\Services;

use App\Domains\Maintenance\Exceptions\BackupUnavailableException;
use App\Domains\Maintenance\Jobs\GenerateDatabaseBackup;
use App\Models\DatabaseBackup;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class DatabaseBackupService
{
    private const BACKUP_DIRECTORY = 'backups';

    public function paginate(): LengthAwarePaginator
    {
        return DatabaseBackup::query()
            ->with('requestedBy:id,nama')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function configurationError(): ?string
    {
        $connectionName = config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if (! is_array($connection) || ($connection['driver'] ?? null) !== 'mysql') {
            return 'Fitur backup saat ini hanya mendukung koneksi database MySQL.';
        }

        if (is_string($connection['url'] ?? null) && $connection['url'] !== '') {
            return 'Backup saat ini memerlukan konfigurasi MySQL terpisah melalui DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD.';
        }

        $binary = $this->findMysqldumpBinary();

        if ($binary === null) {
            return 'Binary mysqldump tidak ditemukan. Atur MYSQLDUMP_BINARY atau instal mysqldump.';
        }

        if (! is_file($binary) || (DIRECTORY_SEPARATOR !== '\\' && ! is_executable($binary))) {
            return 'File mysqldump tidak ditemukan atau tidak dapat dijalankan.';
        }

        if (! is_string($connection['database'] ?? null) || $connection['database'] === '') {
            return 'Nama database MySQL belum dikonfigurasi.';
        }

        return null;
    }

    public function requestBackup(User $user): DatabaseBackup
    {
        $configurationError = $this->configurationError();

        if ($configurationError !== null) {
            throw new BackupUnavailableException($configurationError);
        }

        $fileName = 'database-backup-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.mysql';
        $backup = DatabaseBackup::query()->create([
            'requested_by' => $user->getKey(),
            'file_name' => $fileName,
            'file_path' => self::BACKUP_DIRECTORY.'/'.$fileName,
            'status' => 'queued',
        ]);

        GenerateDatabaseBackup::dispatch($backup->getKey())
            ->onConnection('maintenance')
            ->onQueue('maintenance');

        Log::info('Database backup queued.', [
            'database_backup_id' => $backup->getKey(),
            'requested_by' => $user->getKey(),
        ]);

        return $backup;
    }

    public function download(DatabaseBackup $backup, User $user): StreamedResponse
    {
        abort_unless($backup->status === 'completed', 404);

        $fileName = $backup->file_name;
        $filePath = self::BACKUP_DIRECTORY.'/'.$fileName;
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (
            $fileName !== basename($fileName)
            || str_contains($fileName, '/')
            || str_contains($fileName, '\\')
            || ! in_array($extension, ['mysql', 'sql'], true)
            || $backup->file_path !== $filePath
        ) {
            Log::warning('Database backup file is unavailable for download.', [
                'database_backup_id' => $backup->getKey(),
                'downloaded_by' => $user->getKey(),
            ]);

            abort(404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($filePath)) {
            Log::warning('Database backup file is unavailable for download.', [
                'database_backup_id' => $backup->getKey(),
                'downloaded_by' => $user->getKey(),
            ]);

            abort(404);
        }

        $downloadName = Str::ascii(pathinfo($fileName, PATHINFO_FILENAME)).'.mysql';

        Log::info('Database backup download requested.', [
            'database_backup_id' => $backup->getKey(),
            'downloaded_by' => $user->getKey(),
        ]);

        return $disk->download($filePath, $downloadName, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function generate(int $backupId): void
    {
        $backup = DatabaseBackup::query()->findOrFail($backupId);
        $configurationError = $this->configurationError();

        if ($configurationError !== null) {
            throw new BackupUnavailableException($configurationError);
        }

        $connectionName = config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if (! is_array($connection)) {
            throw new BackupUnavailableException('Konfigurasi koneksi database tidak tersedia.');
        }

        $binary = $this->findMysqldumpBinary();

        if ($binary === null) {
            throw new BackupUnavailableException('Binary mysqldump tidak ditemukan.');
        }

        $disk = Storage::disk('local');

        $disk->makeDirectory(self::BACKUP_DIRECTORY);

        $backupPath = $disk->path($backup->file_path);
        $optionsPath = null;
        $completed = false;

        $backup->update([
            'status' => 'running',
            'started_at' => now(),
            'error_message' => null,
        ]);

        try {
            $optionsPath = $this->createClientOptionsFile(
                $connection,
                $disk->path(self::BACKUP_DIRECTORY)
            );

            $process = new Process([
                $binary,
                '--defaults-extra-file='.$optionsPath,
                '--single-transaction',
                '--quick',
                '--routines',
                '--triggers',
                '--events',
                '--result-file='.$backupPath,
                $connection['database'],
            ]);
            $process->setTimeout(3600);

            $exitCode = $process->run();
            clearstatcache(true, $backupPath);
            $fileSize = is_file($backupPath) ? filesize($backupPath) : false;

            if ($exitCode !== 0 || $fileSize === false || $fileSize === 0) {
                Log::error('MySQL backup process failed.', [
                    'database_backup_id' => $backup->getKey(),
                    'exit_code' => $exitCode,
                ]);

                throw new RuntimeException('The MySQL backup process failed.');
            }

            $backup->update([
                'status' => 'completed',
                'file_size' => $fileSize,
                'completed_at' => now(),
            ]);

            $completed = true;

            Log::info('Database backup completed.', [
                'database_backup_id' => $backup->getKey(),
                'file_size' => $fileSize,
            ]);
        } finally {
            if ($optionsPath !== null) {
                $this->deleteTemporaryFile($optionsPath, $backup->getKey(), 'MySQL client options');
            }

            if (! $completed) {
                $this->deleteTemporaryFile($backupPath, $backup->getKey(), 'incomplete database backup');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function createClientOptionsFile(array $connection, string $directory): string
    {
        $options = [
            'user' => (string) ($connection['username'] ?? ''),
            'password' => (string) ($connection['password'] ?? ''),
        ];

        $socket = (string) ($connection['unix_socket'] ?? '');

        if ($socket !== '') {
            $options['socket'] = $socket;
        } else {
            $options['host'] = (string) ($connection['host'] ?? '127.0.0.1');
            $options['port'] = (string) ($connection['port'] ?? '3306');
        }

        $contents = "[client]\n";

        foreach ($options as $name => $value) {
            if (str_contains($value, "\0")) {
                throw new RuntimeException('MySQL connection options contain an unsupported value.');
            }

            $escapedValue = strtr($value, [
                '\\' => '\\\\',
                '"' => '\\"',
                "\n" => '\\n',
                "\r" => '\\r',
            ]);
            $contents .= $name.'="'.$escapedValue.'"'.PHP_EOL;
        }

        $path = $directory.DIRECTORY_SEPARATOR.'.mysql-client-'.Str::uuid().'.cnf';
        $file = fopen($path, 'x');

        if ($file === false) {
            throw new RuntimeException('Could not create temporary MySQL client options file.');
        }

        try {
            $writtenBytes = fwrite($file, $contents);
        } finally {
            fclose($file);
        }

        if ($writtenBytes !== strlen($contents)) {
            $this->deleteTemporaryFile($path, null, 'MySQL client options');

            throw new RuntimeException('Could not write temporary MySQL client options file.');
        }

        if (DIRECTORY_SEPARATOR !== '\\' && ! chmod($path, 0600)) {
            $this->deleteTemporaryFile($path, null, 'MySQL client options');

            throw new RuntimeException('Could not secure temporary MySQL client options file.');
        }

        return $path;
    }

    private function deleteTemporaryFile(string $path, ?int $backupId, string $description): void
    {
        if (is_file($path) && ! unlink($path)) {
            Log::critical('Could not remove a temporary database backup file.', [
                'database_backup_id' => $backupId,
                'file_type' => $description,
            ]);
        }
    }

    private function findMysqldumpBinary(): ?string
    {
        $configuredBinary = config('maintenance.backup.mysqldump_binary');

        if (is_string($configuredBinary) && trim($configuredBinary) !== '') {
            return trim($configuredBinary);
        }

        $extraDirectories = DIRECTORY_SEPARATOR === '\\'
            ? ['C:\\xampp\\mysql\\bin']
            : [];

        return (new ExecutableFinder)->find('mysqldump', null, $extraDirectories);
    }
}
