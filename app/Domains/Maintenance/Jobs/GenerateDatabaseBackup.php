<?php

namespace App\Domains\Maintenance\Jobs;

use App\Domains\Maintenance\Services\DatabaseBackupService;
use App\Models\DatabaseBackup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateDatabaseBackup implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public int $backupId) {}

    public function handle(DatabaseBackupService $databaseBackupService): void
    {
        $databaseBackupService->generate($this->backupId);
    }

    public function failed(?Throwable $exception): void
    {
        DatabaseBackup::query()
            ->whereKey($this->backupId)
            ->where('status', '!=', 'completed')
            ->update([
                'status' => 'failed',
                'error_message' => 'Backup gagal. Periksa log aplikasi.',
                'completed_at' => now(),
            ]);

        Log::error('Database backup job failed.', [
            'database_backup_id' => $this->backupId,
            'exception_class' => $exception === null ? null : $exception::class,
        ]);
    }
}
