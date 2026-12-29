<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Rapor {{ $snapshot['student']['nama'] }}</title>
        @unless ($isPdf)
            @vite('resources/css/it-support.css')
        @endunless
        <style>
            @page {
                size: A4 portrait;
                margin: 10mm;
            }

            .report-sheet {
                max-width: 900px;
                margin: 2rem auto;
                padding: 2rem;
                background: #fff;
            }

            .report-qr {
                width: 132px;
                height: 132px;
            }

            .report-meta {
                width: 100%;
                border-collapse: collapse;
                font-size: 9pt;
                margin-bottom: 8px;
            }

            .report-meta td {
                padding: 1px 2px;
                vertical-align: top;
            }

            .report-meta .meta-label {
                width: 14%;
                white-space: nowrap;
            }

            .report-meta .meta-value {
                width: 35%;
            }

            .report-identity-header {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 8px;
            }

            .report-identity-header .logo-cell {
                width: 120px;
                height: 96px;
                padding: 4px 12px 4px 4px;
                vertical-align: middle;
                text-align: center;
            }

            .report-identity-header .logo-cell .report-logo {
                max-width: 96px;
                max-height: 96px;
                object-fit: contain;
            }

            .report-identity-header .identity-cell {
                vertical-align: top;
            }

            .report-title {
                border-top: 1px solid #555;
                padding-top: 12px;
                text-align: center;
            }

            .report-note-box {
                min-height: 68px;
                border: 1px solid #555;
                padding: 8px;
            }

            .report-summary-grid {
                width: 100%;
                border-collapse: separate;
                border-spacing: 10px 0;
                table-layout: fixed;
                margin: 0 -10px 12px;
            }

            .report-summary-grid td {
                width: 50%;
                vertical-align: top;
            }

            .report-summary-card {
                min-height: 82px;
                border: 1px solid #555;
                padding: 8px;
            }

            .report-summary-card .promotion-status {
                font-size: 11pt;
                font-weight: bold;
            }

            .report-attendance {
                width: 48%;
                border-collapse: collapse;
                font-size: 9pt;
            }

            .report-attendance td {
                border: 1px solid #555;
                padding: 4px;
            }

            .report-signature-layout {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
                page-break-inside: avoid;
            }

            .report-signature-layout td {
                width: 33.33%;
                padding: 0 8px;
                vertical-align: top;
                text-align: center;
            }

            .report-signature-line {
                height: 70px;
            }

            .report-signature-slot {
                height: 112px;
                display: table;
                width: 100%;
            }

            .report-signature-slot-inner {
                display: table-cell;
                height: 112px;
                vertical-align: middle;
                text-align: center;
            }

            .report-signature-slot-inner .report-qr {
                display: block;
                margin: 0 auto;
            }

            .report-signature-layout .signature-name {
                min-height: 18px;
                font-weight: bold;
            }

            .report-signature-layout .signature-nip {
                min-height: 18px;
            }

            .report-page-break {
                page-break-before: always;
                break-before: page;
            }

            @if ($isPdf)
                @page {
                    margin: 12mm;
                }

                html,
                body {
                    margin: 0;
                    padding: 0;
                    color: #212529;
                    font-family: "DejaVu Sans", sans-serif;
                    font-size: 10pt;
                }

                .report-sheet {
                    width: 100%;
                    max-width: none;
                    margin: 0;
                    padding: 0;
                    border: 0;
                    border-radius: 0;
                    box-shadow: none;
                }

                .report-sheet h1 {
                    font-size: 14pt;
                }

                .report-sheet h2 {
                    font-size: 11pt;
                }

                .report-sheet h3,
                .report-sheet .small {
                    font-size: 9pt;
                }

                .report-sheet .fw-bold,
                .report-sheet .fw-semibold {
                    font-weight: bold;
                }

                .report-sheet .text-uppercase {
                    text-transform: uppercase;
                }

                .report-sheet .text-center {
                    text-align: center;
                }

                .report-sheet .text-secondary {
                    color: #555;
                }

                .report-sheet .d-block {
                    display: block;
                }

                .report-sheet .mb-0 {
                    margin-bottom: 0;
                }

                .report-sheet .mb-1 {
                    margin-bottom: 4px;
                }

                .report-sheet .mb-2 {
                    margin-bottom: 8px;
                }

                .report-sheet .mb-3 {
                    margin-bottom: 12px;
                }

                .report-sheet .mb-4 {
                    margin-bottom: 16px;
                }

                .report-sheet .mb-5 {
                    margin-bottom: 20px;
                }

                .report-sheet .mt-2 {
                    margin-top: 8px;
                }

                .report-sheet .mt-3 {
                    margin-top: 12px;
                }

                .report-sheet .table-responsive {
                    width: 100%;
                }

                .report-sheet .report-table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 9pt;
                }

                .report-sheet .report-table th,
                .report-sheet .report-table td {
                    border: 1px solid #555;
                    padding: 5px;
                    vertical-align: top;
                }

                .report-sheet .table-light th {
                    background-color: #e9ecef;
                }

                .report-sheet .report-meta {
                    margin-bottom: 6px;
                }

                .report-sheet .report-meta .meta-label {
                    width: 13%;
                }

                .report-sheet .report-meta .meta-value {
                    width: 37%;
                }

                .report-sheet .report-note-box {
                    min-height: 48px;
                }

                .report-sheet .report-attendance {
                    width: 48%;
                }

                .report-sheet .report-signature-layout td {
                    padding: 0 6px;
                }

                .report-sheet .report-signature-slot,
                .report-sheet .report-signature-slot-inner {
                    height: 96px;
                }

                .report-sheet tr {
                    page-break-inside: avoid;
                }

                .report-sheet .row {
                    display: table;
                    width: 100%;
                    table-layout: fixed;
                }

                .report-sheet .col-6 {
                    display: table-cell;
                    width: 50%;
                    vertical-align: top;
                }

                .report-sheet .report-qr {
                    width: 96px;
                    height: 96px;
                }
            @endif

            @media print {
                html,
                body {
                    width: 100%;
                    min-height: 100%;
                    margin: 0 !important;
                    background: #fff !important;
                }

                main.container {
                    width: 100% !important;
                    max-width: none !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }

                .print-controls {
                    display: none !important;
                }

                .report-sheet {
                    width: 100%;
                    max-width: none;
                    min-height: 277mm;
                    margin: 0;
                    padding: 0;
                    border: 0 !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                }

                .table-responsive {
                    overflow: visible !important;
                }

                .report-table {
                    width: 100% !important;
                    font-size: 9pt;
                }

                .report-sheet tr {
                    break-inside: avoid;
                    page-break-inside: avoid;
                }

                .report-page-break {
                    page-break-before: always;
                    break-before: page;
                }
            }
        </style>
    </head>
    <body @class(['bg-light' => ! $isPdf])>
        <main @class(['container py-3 py-lg-5' => ! $isPdf])>
            @unless ($isPdf)
                <div class="print-controls d-flex justify-content-between gap-2 mb-3">
                    <a href="{{ route('wali-kelas.rapor-cetak.index', ['rombel_id' => $member->rombel_id]) }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali
                    </a>
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="fa-solid fa-print me-1" aria-hidden="true"></i>Cetak / Simpan PDF
                    </button>
                </div>
            @endunless

            <article class="report-sheet border rounded shadow-sm">
                @php
                    $school = $member->rombel->sekolah;
                    $schoolAddress = collect([
                        $school->alamat,
                        $school->kota ?: $school->kabupaten,
                        $school->provinsi,
                    ])->filter()->implode(', ');
                    $issueDate = \Illuminate\Support\Carbon::parse(
                        $snapshot['settings']['tanggal_terbit'] ?? now()
                    )->locale('id')->translatedFormat('d F Y');
                    $approvalPrincipalName = $approval !== null
                        ? collect([
                            $approval->approver->guru?->gelar_depan,
                            $approval->approver->guru?->nama ?: $approval->approver->nama,
                            $approval->approver->guru?->gelar_belakang,
                        ])->filter()->implode(' ')
                        : ($snapshot['settings']['nama_kepala_sekolah'] ?? 'Kepala Sekolah');
                @endphp

                <table class="report-identity-header" aria-label="Identitas rapor">
                    <tbody>
                        <tr>
                            <td class="logo-cell">
                                @if ($logoUrl !== null)
                                    <img src="{{ $logoUrl }}" class="report-logo" alt="Logo {{ $snapshot['school']['nama'] }}">
                                @endif
                            </td>
                            <td class="identity-cell">
                                <table class="report-meta">
                                    <tbody>
                                        <tr>
                                            <td class="meta-label">Nama</td>
                                            <td>:</td>
                                            <td class="meta-value">{{ $snapshot['student']['nama'] }}</td>
                                            <td class="meta-label">Kelas</td>
                                            <td>:</td>
                                            <td class="meta-value">{{ $snapshot['rombel']['nama_kelas'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="meta-label">NIS/NISN</td>
                                            <td>:</td>
                                            <td class="meta-value">{{ $snapshot['student']['nis'] ?: '—' }} / {{ $snapshot['student']['nisn'] ?: '—' }}</td>
                                            <td class="meta-label">Rombel</td>
                                            <td>:</td>
                                            <td class="meta-value">{{ $snapshot['rombel']['nama'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="meta-label">Nama Sekolah</td>
                                            <td>:</td>
                                            <td class="meta-value">{{ $snapshot['school']['nama'] }}</td>
                                            <td class="meta-label">Semester</td>
                                            <td>:</td>
                                            <td class="meta-value">{{ $snapshot['semester']['nama'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="meta-label">Alamat</td>
                                            <td>:</td>
                                            <td class="meta-value">{{ $schoolAddress ?: '—' }}</td>
                                            <td class="meta-label">Tahun Pelajaran</td>
                                            <td>:</td>
                                            <td class="meta-value">{{ $snapshot['semester']['tahun_ajaran'] }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <h1 class="report-title h5 fw-bold text-uppercase mb-3">Laporan Hasil Belajar</h1>

                <section class="mb-4" aria-labelledby="subject-results-heading">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle report-table">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="text-center">No</th>
                                    <th scope="col">Mata Pelajaran</th>
                                    <th scope="col" class="text-center">Nilai Akhir</th>
                                    <th scope="col">Capaian Kompetensi (Predikat/KKM)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php($activeCategory = null)
                                @foreach ($subjects as $subject)
                                    @if ($activeCategory !== $subject['category'])
                                        <tr>
                                            <th scope="rowgroup" colspan="4">{{ $subject['category'] }}</th>
                                        </tr>
                                        @php($activeCategory = $subject['category'])
                                    @endif
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>{{ $subject['nama'] }}</td>
                                        <td class="text-center">{{ number_format((int) round($subject['final']), 0, ',', '.') }}</td>
                                        <td>
                                            <span class="d-block">Predikat {{ $subject['predicate'] }}</span>
                                            <span>{{ $subject['status'] }} KKM</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="report-page-break mb-4" aria-label="Identitas siswa dan kegiatan ekstrakurikuler">
                    <table class="report-identity-header" aria-label="Identitas rapor halaman kedua">
                        <tbody>
                            <tr>
                                <td class="logo-cell">
                                    @if ($logoUrl !== null)
                                        <img src="{{ $logoUrl }}" class="report-logo" alt="Logo {{ $snapshot['school']['nama'] }}">
                                    @endif
                                </td>
                                <td class="identity-cell">
                                    <table class="report-meta" aria-label="Identitas rapor halaman kedua">
                                        <tbody>
                                            <tr>
                                                <td class="meta-label">Nama</td>
                                                <td>:</td>
                                                <td class="meta-value">{{ $snapshot['student']['nama'] }}</td>
                                                <td class="meta-label">Kelas</td>
                                                <td>:</td>
                                                <td class="meta-value">{{ $snapshot['rombel']['nama_kelas'] }}</td>
                                            </tr>
                                            <tr>
                                                <td class="meta-label">NIS/NISN</td>
                                                <td>:</td>
                                                <td class="meta-value">{{ $snapshot['student']['nis'] ?: '—' }} / {{ $snapshot['student']['nisn'] ?: '—' }}</td>
                                                <td class="meta-label">Rombel</td>
                                                <td>:</td>
                                                <td class="meta-value">{{ $snapshot['rombel']['nama'] }}</td>
                                            </tr>
                                            <tr>
                                                <td class="meta-label">Nama Sekolah</td>
                                                <td>:</td>
                                                <td class="meta-value">{{ $snapshot['school']['nama'] }}</td>
                                                <td class="meta-label">Semester</td>
                                                <td>:</td>
                                                <td class="meta-value">{{ $snapshot['semester']['nama'] }}</td>
                                            </tr>
                                            <tr>
                                                <td class="meta-label">Alamat</td>
                                                <td>:</td>
                                                <td class="meta-value">{{ $schoolAddress ?: '—' }}</td>
                                                <td class="meta-label">Tahun Pelajaran</td>
                                                <td>:</td>
                                                <td class="meta-value">{{ $snapshot['semester']['tahun_ajaran'] }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <section class="mb-4" aria-label="Kegiatan Ekstrakurikuler">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm report-table">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="text-center">No</th>
                                        <th scope="col">Kegiatan Ekstrakurikuler</th>
                                        <th scope="col" class="text-center">Predikat</th>
                                        <th scope="col">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($extracurricularGrades as $index => $grade)
                                        <tr>
                                            <td class="text-center">{{ $index + 1 }}</td>
                                            <td>{{ $grade['nama'] }}</td>
                                            <td class="text-center">{{ $grade['predikat'] }}</td>
                                            <td>{{ $grade['keterangan'] ?: '—' }}</td>
                                        </tr>
                                    @empty
                                        @for ($emptyRow = 0; $emptyRow < 2; $emptyRow++)
                                            <tr>
                                                <td>&nbsp;</td>
                                                <td>&nbsp;</td>
                                                <td>&nbsp;</td>
                                                <td>&nbsp;</td>
                                            </tr>
                                        @endfor
                                    @endforelse
                                    @if (count($extracurricularGrades) === 1)
                                        <tr>
                                            <td>&nbsp;</td>
                                            <td>&nbsp;</td>
                                            <td>&nbsp;</td>
                                            <td>&nbsp;</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </section>
                </section>

                <section class="mb-4" aria-labelledby="attendance-heading">
                    <h2 id="attendance-heading" class="h6 fw-bold text-uppercase mb-2">Rekap Kehadiran</h2>
                    @if ($snapshot['attendance'] !== null)
                        <table class="report-attendance">
                            <tbody>
                                <tr><td>Sakit</td><td>{{ $snapshot['attendance']['sakit'] }} hari</td></tr>
                                <tr><td>Izin</td><td>{{ $snapshot['attendance']['izin'] }} hari</td></tr>
                                <tr><td>Tanpa Keterangan</td><td>{{ $snapshot['attendance']['alpa'] }} hari</td></tr>
                            </tbody>
                        </table>
                    @else
                        <p class="small text-secondary mb-0">Rekap kehadiran belum tersedia.</p>
                    @endif
                </section>

                <table class="report-summary-grid" aria-label="Catatan wali dan status kenaikan kelas">
                    <tbody>
                        <tr>
                            <td>
                                <h2 class="h6 fw-bold text-uppercase mb-2">Catatan Wali Kelas</h2>
                                <div class="report-summary-card">{{ $snapshot['wali_report']['catatan_wali'] ?? '' }}</div>
                            </td>
                            <td>
                                <h2 class="h6 fw-bold text-uppercase mb-2">Keputusan Kelulusan</h2>
                                <div class="report-summary-card">
                                    @if (($snapshot['wali_report']['status_kenaikan'] ?? null) === 'naik')
                                        <p class="promotion-status mb-1">Naik ke kelas</p>
                                        <p class="mb-0">{{ $snapshot['wali_report']['kelas_tujuan'] ?: '—' }}</p>
                                    @elseif (($snapshot['wali_report']['status_kenaikan'] ?? null) === 'tinggal')
                                        <p class="promotion-status mb-1">Tinggal di kelas</p>
                                        <p class="mb-0">{{ $snapshot['rombel']['nama_kelas'] }}</p>
                                    @else
                                        <p class="text-secondary mb-0">Belum ditentukan</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <section class="mt-4" aria-label="Pengesahan rapor">
                    <table class="report-signature-layout">
                        <tbody>
                            <tr>
                                <td>
                                    <p class="small mb-1">Orang Tua/Wali,</p>
                                    <div class="report-signature-slot">
                                        <div class="report-signature-slot-inner">&nbsp;</div>
                                    </div>
                                    <p class="small mb-0">....................................</p>
                                </td>
                                <td>
                                    <p class="small mb-1">Wali Kelas,</p>
                                    <div class="report-signature-slot">
                                        <div class="report-signature-slot-inner">
                                            @if ($isPdf && $waliSignature !== null && $waliQrDataUri !== null)
                                                <img src="{{ $waliQrDataUri }}" class="report-qr" alt="QR verifikasi tanda tangan Wali Kelas">
                                            @endif
                                        </div>
                                    </div>
                                    <p class="small signature-name mb-0"><u>{{ $isPdf && $waliSignature !== null ? $waliSignature->signer->nama : $wali->nama }}</u></p>
                                    <p class="small signature-nip mb-0">NIP. {{ $isPdf && $waliSignature !== null ? ($waliSignature->signer->guru?->nip ?? '—') : ($wali->guru?->nip ?? '—') }}</p>
                                </td>
                                <td>
                                    <p class="small mb-1">
                                        {{ $snapshot['settings']['tempat_terbit'] ?? $school->kota ?? $school->kabupaten ?? $snapshot['school']['nama'] }},
                                        {{ $issueDate }}
                                    </p>
                                    <p class="small mb-1">Kepala Sekolah,</p>
                                    <div class="report-signature-slot">
                                        <div class="report-signature-slot-inner">
                                            @if ($isPdf && $approval !== null && $finalQrDataUri !== null)
                                                <img src="{{ $finalQrDataUri }}" class="report-qr" alt="QR verifikasi tanda tangan Kepala Sekolah">
                                            @endif
                                        </div>
                                    </div>
                                    <p class="small signature-name mb-0"><u>{{ $approvalPrincipalName }}</u></p>
                                    <p class="small signature-nip mb-0">NIP. {{ $isPdf && $approval !== null ? ($approval->approver->guru?->nip ?? $snapshot['settings']['nip_kepala_sekolah'] ?? '—') : ($snapshot['settings']['nip_kepala_sekolah'] ?? '—') }}</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </article>
        </main>
        @if ($autoPrint && ! $isPdf)
            <script>
                window.addEventListener('load', () => window.print(), { once: true });
            </script>
        @endif
    </body>
</html>
