<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Detail Rapor</h1>
        <p class="small mb-0 text-secondary">{{ $snapshot['student']['nama'] }} · {{ $snapshot['rombel']['nama'] }}</p>
    </x-slot>

    @php
        $signature = $rapor->signaturesAwal->first();
        $approval = $rapor->persetujuanKepsek->first();
        $approvalIsCurrent = $approval !== null
            && $rapor->content_hash !== null
            && hash_equals($rapor->content_hash, $approval->content_hash);
    @endphp

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('kepsek.report-cards.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Data Rapor
        </a>
        @if ($rapor->status === 'verified_by_wakakur' && $signature !== null && ! $approvalIsCurrent)
            <a href="{{ route('kepsek.report-cards.approvals.index') }}" class="btn btn-sm btn-primary">Buka Validasi Akhir</a>
        @endif
    </div>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="kepsek-report-identity-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="kepsek-report-identity-heading" class="h6 fw-semibold mb-0">Identitas Rapor</h2>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nama siswa</dt>
                <dd class="col-sm-9">{{ $snapshot['student']['nama'] }}</dd>
                <dt class="col-sm-3">NIS / NISN</dt>
                <dd class="col-sm-9">{{ $snapshot['student']['nis'] ?: '—' }} / {{ $snapshot['student']['nisn'] ?: '—' }}</dd>
                <dt class="col-sm-3">Sekolah</dt>
                <dd class="col-sm-9">{{ $snapshot['school']['nama'] }}</dd>
                <dt class="col-sm-3">Kelas / Rombel</dt>
                <dd class="col-sm-9">{{ $snapshot['rombel']['nama_kelas'] }} / {{ $snapshot['rombel']['nama'] }}</dd>
                <dt class="col-sm-3">Semester</dt>
                <dd class="col-sm-9">{{ $snapshot['semester']['nama'] }} · {{ $snapshot['semester']['tahun_ajaran'] }}</dd>
                <dt class="col-sm-3">Validasi Wakakur</dt>
                <dd class="col-sm-9">
                    @if ($signature !== null)
                        {{ $signature->signer->nama }} · {{ $signature->signed_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB
                    @else
                        Belum divalidasi
                    @endif
                </dd>
                <dt class="col-sm-3">Validasi Akhir</dt>
                <dd class="col-sm-9">
                    @if ($approvalIsCurrent)
                        {{ $approval->approver->nama }} · {{ $approval->approved_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB
                    @else
                        Belum disetujui
                    @endif
                </dd>
            </dl>
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="kepsek-report-grades-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="kepsek-report-grades-heading" class="h6 fw-semibold mb-0">Nilai per Mata Pelajaran</h2>
        </div>
        <div class="card-body">
            @forelse ($snapshot['subjects'] as $subject)
                <section class="mb-4" aria-labelledby="subject-{{ $subject['mapel_id'] }}-heading">
                    <h3 id="subject-{{ $subject['mapel_id'] }}-heading" class="h6 fw-semibold">{{ $subject['nama'] }}</h3>
                    @if ($subject['assignments'] === [])
                        <p class="small text-secondary mb-0">Belum ada penugasan atau nilai untuk mata pelajaran ini.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">Komponen</th>
                                        @foreach ($subject['assignments'] as $assignmentIndex => $assignment)
                                            <th scope="col">Penugasan {{ $assignmentIndex + 1 }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($subject['components'] as $component)
                                        <tr>
                                            <th scope="row">{{ $component['nama'] }} ({{ $component['bobot'] }}%)</th>
                                            @foreach ($subject['assignments'] as $assignment)
                                                @php($gradeValues = collect($assignment['grades'])->keyBy('component_id'))
                                                <td>{{ $gradeValues->get($component['id'])['value'] ?? 'Belum diinput' }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @empty
                <p class="text-secondary mb-0">Belum ada mata pelajaran pada rapor ini.</p>
            @endforelse
        </div>
    </section>

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <section class="card h-100 border-0 shadow-sm" aria-labelledby="kepsek-report-attendance-heading">
                <div class="card-header bg-white border-bottom p-3">
                    <h2 id="kepsek-report-attendance-heading" class="h6 fw-semibold mb-0">Rekap Kehadiran</h2>
                </div>
                <div class="card-body">
                    @if ($snapshot['attendance'] !== null)
                        <dl class="row mb-0">
                            <dt class="col-6">Sakit</dt><dd class="col-6">{{ $snapshot['attendance']['sakit'] }}</dd>
                            <dt class="col-6">Izin</dt><dd class="col-6">{{ $snapshot['attendance']['izin'] }}</dd>
                            <dt class="col-6">Alpa</dt><dd class="col-6">{{ $snapshot['attendance']['alpa'] }}</dd>
                            <dt class="col-6">Hadir</dt><dd class="col-6">{{ $snapshot['attendance']['total_hadir'] }}</dd>
                        </dl>
                    @else
                        <p class="text-secondary mb-0">Rekap kehadiran belum tersedia.</p>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-12 col-lg-6">
            <section class="card h-100 border-0 shadow-sm" aria-labelledby="kepsek-report-notes-heading">
                <div class="card-header bg-white border-bottom p-3">
                    <h2 id="kepsek-report-notes-heading" class="h6 fw-semibold mb-0">Sikap dan Catatan Wali Kelas</h2>
                </div>
                <div class="card-body">
                    @if (isset($snapshot['wali_report']))
                        <dl class="mb-0">
                            <dt>Sikap spiritual</dt>
                            <dd>{{ $snapshot['wali_report']['predikat_spiritual'] ?: 'Belum diisi' }} · {{ $snapshot['wali_report']['deskripsi_spiritual'] ?: 'Belum ada deskripsi' }}</dd>
                            <dt>Sikap sosial</dt>
                            <dd>{{ $snapshot['wali_report']['predikat_sosial'] ?: 'Belum diisi' }} · {{ $snapshot['wali_report']['deskripsi_sosial'] ?: 'Belum ada deskripsi' }}</dd>
                            <dt>Catatan Wali Kelas</dt>
                            <dd class="mb-0">{{ $snapshot['wali_report']['catatan_wali'] ?: 'Belum ada catatan' }}</dd>
                        </dl>
                    @else
                        <p class="text-secondary mb-0">Data sikap dan catatan Wali Kelas belum tersedia.</p>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-it-support-layout>
