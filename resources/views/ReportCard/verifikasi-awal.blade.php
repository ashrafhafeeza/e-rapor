<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Verifikasi Tanda Tangan Rapor</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light">
        <main class="container py-5">
            <section class="card mx-auto border-0 shadow-sm" style="max-width: 42rem">
                <div class="card-body p-4 p-md-5">
                    @php($verifiedSignature = $signature ?? $waliSignature)
                    @if ($verifiedSignature !== null)
                        <p class="small text-uppercase text-success fw-semibold mb-2">Signature valid</p>
                        <h1 class="h4 mb-3">
                            {{ $verifiedSignature->signer_role === 'Wali Kelas' ? 'QR Wali Kelas terverifikasi' : 'Validasi Awal Wakakur terverifikasi' }}
                        </h1>
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Siswa</dt>
                            <dd class="col-sm-8">{{ $verifiedSignature->rapor->anggotaRombel->siswa->nama }}</dd>
                            <dt class="col-sm-4">Semester</dt>
                            <dd class="col-sm-8">{{ $verifiedSignature->rapor->semester->nama_semester }}</dd>
                            <dt class="col-sm-4">Penandatangan</dt>
                            <dd class="col-sm-8">{{ $verifiedSignature->signer->nama }} · {{ $verifiedSignature->signer_role }}</dd>
                            <dt class="col-sm-4">Waktu {{ $verifiedSignature->signer_role === 'Wali Kelas' ? 'tanda tangan' : 'validasi' }}</dt>
                            <dd class="col-sm-8">{{ $verifiedSignature->signed_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }}</dd>
                            @php($approval = $verifiedSignature->rapor->persetujuanKepsek->first())
                            <dt class="col-sm-4">Persetujuan Kepala Sekolah</dt>
                            @if ($approval !== null && hash_equals($verifiedSignature->rapor->content_hash, $approval->content_hash))
                                <dd class="col-sm-8">
                                    Disetujui oleh {{ $approval->approver->nama }} pada
                                    {{ $approval->approved_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }}
                                </dd>
                            @else
                                <dd class="col-sm-8">Belum disetujui</dd>
                            @endif
                        </dl>
                    @else
                        <p class="small text-uppercase text-danger fw-semibold mb-2">Signature tidak valid</p>
                        <h1 class="h4 mb-2">Tanda Tangan rapor tidak berlaku</h1>
                        <p class="text-secondary mb-0">
                            Tanda tangan tidak ditemukan, telah dicabut, atau data rapor berubah setelah validasi.
                        </p>
                    @endif
                </div>
            </section>
        </main>
    </body>
</html>
