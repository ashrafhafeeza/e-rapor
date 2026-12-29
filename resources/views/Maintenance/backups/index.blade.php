<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Backup Database</h1>
        <p class="small mb-0 text-secondary">Buat dan pantau backup database secara aman.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('backup')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="create-backup-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h2 id="create-backup-heading" class="h6 fw-semibold mb-1">Buat backup baru</h2>
                    <p class="small text-secondary mb-0">
                        File backup disimpan secara private. Hanya role IT Support dengan izin yang sesuai dapat membuat dan mengunduh file .mysql.
                    </p>
                </div>

                @if ($backupConfigurationError === null && $user->can('backups.create'))
                    <form method="POST" action="{{ route('maintenance.backups.store') }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-database me-2" aria-hidden="true"></i>
                            Mulai backup
                        </button>
                    </form>
                @elseif ($backupConfigurationError !== null)
                    <p class="small text-warning-emphasis mb-0">{{ $backupConfigurationError }}</p>
                @endif
            </div>
        </div>
    </section>

    <section aria-labelledby="backup-history-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="backup-history-heading" class="h6 fw-semibold mb-0">Riwayat backup</h2>
            <span class="small text-secondary">{{ $backups->total() }} catatan</span>
        </div>

        <div class="card border-0 shadow-sm">
            @if ($backups->isEmpty())
                <div class="card-body p-4 text-center text-secondary">
                    Belum ada riwayat backup database.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">File</th>
                                <th scope="col">Diminta oleh</th>
                                <th scope="col">Status</th>
                                <th scope="col">Ukuran</th>
                                <th scope="col">Waktu</th>
                                <th scope="col">Unduh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($backups as $backup)
                                <tr>
                                    <td class="fw-medium">{{ $backup->file_name }}</td>
                                    <td>{{ $backup->requestedBy?->nama ?? 'Pengguna tidak tersedia' }}</td>
                                    <td>
                                        <span @class([
                                            'badge rounded-pill',
                                            'text-bg-secondary' => $backup->status === 'queued',
                                            'text-bg-info' => $backup->status === 'running',
                                            'text-bg-success' => $backup->status === 'completed',
                                            'text-bg-danger' => $backup->status === 'failed',
                                        ])>
                                            {{ match ($backup->status) {
                                                'queued' => 'Dalam antrean',
                                                'running' => 'Sedang diproses',
                                                'completed' => 'Selesai',
                                                'failed' => 'Gagal',
                                                default => 'Tidak diketahui',
                                            } }}
                                        </span>
                                        @if ($backup->error_message)
                                            <p class="small text-danger mt-1 mb-0">{{ $backup->error_message }}</p>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $backup->file_size === null ? '-' : number_format($backup->file_size / 1024, 1, ',', '.').' KB' }}
                                    </td>
                                    <td>{{ $backup->created_at->format('d-m-Y H:i') }}</td>
                                    <td>
                                        @if ($backup->status === 'completed' && $user->can('backups.download'))
                                            <a
                                                href="{{ route('maintenance.backups.download', $backup) }}"
                                                class="btn btn-sm btn-outline-primary"
                                            >
                                                <i class="fa-solid fa-download me-1" aria-hidden="true"></i>
                                                Download
                                            </a>
                                        @else
                                            <span class="text-secondary">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="card-body border-top">
                    {{ $backups->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
</x-it-support-layout>
