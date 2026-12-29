<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Verifikasi QR Validasi Akhir</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light">
        <main class="container py-5">
            <section class="card mx-auto border-0 shadow-sm" style="max-width: 42rem">
                <div class="card-body p-4 p-md-5">
                    @if ($approval !== null)
                        <p class="small text-uppercase text-success fw-semibold mb-2">Signature valid</p>
                        <h1 class="h4 mb-3">QR Validasi Akhir terverifikasi</h1>
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Siswa</dt>
                            <dd class="col-sm-8">{{ $approval->rapor->anggotaRombel->siswa->nama }}</dd>
                            <dt class="col-sm-4">Semester</dt>
                            <dd class="col-sm-8">{{ $approval->rapor->semester->nama_semester }}</dd>
                            <dt class="col-sm-4">Penandatangan</dt>
                            <dd class="col-sm-8">{{ $approval->approver->nama }} · {{ $approval->approver_role }}</dd>
                            <dt class="col-sm-4">Waktu persetujuan</dt>
                            <dd class="col-sm-8">{{ $approval->approved_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }}</dd>
                        </dl>
                    @else
                        <p class="small text-uppercase text-danger fw-semibold mb-2">Signature tidak valid</p>
                        <h1 class="h4 mb-2">QR Validasi Akhir tidak berlaku</h1>
                        <p class="text-secondary mb-0">
                            Persetujuan tidak ditemukan, telah dicabut, atau data rapor berubah setelah persetujuan.
                        </p>
                    @endif
                </div>
            </section>
        </main>
    </body>
</html>
