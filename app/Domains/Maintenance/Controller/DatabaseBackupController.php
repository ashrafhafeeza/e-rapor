<?php

namespace App\Domains\Maintenance\Controller;

use App\Domains\Maintenance\Exceptions\BackupUnavailableException;
use App\Domains\Maintenance\Services\DatabaseBackupService;
use App\Http\Controllers\Controller;
use App\Models\DatabaseBackup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupController extends Controller
{
    public function index(Request $request, DatabaseBackupService $databaseBackupService): View
    {
        $user = $this->itSupportUser($request);

        return view('Maintenance.backups.index', [
            'user' => $user,
            'backups' => $databaseBackupService->paginate(),
            'backupConfigurationError' => $databaseBackupService->configurationError(),
        ]);
    }

    public function store(Request $request, DatabaseBackupService $databaseBackupService): RedirectResponse
    {
        $user = $this->itSupportUser($request);

        try {
            $databaseBackupService->requestBackup($user);
        } catch (BackupUnavailableException $exception) {
            return to_route('maintenance.backups.index')
                ->withErrors(['backup' => $exception->getMessage()]);
        }

        return to_route('maintenance.backups.index')
            ->with('status', 'Permintaan backup telah masuk ke antrean.');
    }

    public function download(
        Request $request,
        DatabaseBackup $backup,
        DatabaseBackupService $databaseBackupService
    ): StreamedResponse {
        $user = $this->itSupportUser($request);

        return $databaseBackupService->download($backup, $user);
    }

    private function itSupportUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasRole('IT Support Yayasan'), 403);

        return $user;
    }
}
