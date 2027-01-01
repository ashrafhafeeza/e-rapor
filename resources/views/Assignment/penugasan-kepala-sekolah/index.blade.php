<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Penugasan Kepala Sekolah</h1>
        <p class="small mb-0 text-secondary">Tetapkan satu Kepala Sekolah aktif untuk setiap sekolah dan semester.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->hasAny(['sekolah_id', 'semester_id', 'kepala_sekolah_user_id', 'jabatan_id']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Penugasan belum dapat disimpan.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
        <nav class="nav nav-pills gap-2" aria-label="Jenis penugasan">
            <a class="nav-link" href="{{ route('penugasan-guru.index') }}">Guru Mapel</a>
            <a class="nav-link" href="{{ route('penugasan-wali-kelas.index') }}">Wali Kelas</a>
            <a class="nav-link active" href="{{ route('penugasan-kepala-sekolah.index') }}" aria-current="page">Kepala Sekolah</a>
        </nav>
    </div>

    <section class="card border-0 shadow-sm" aria-labelledby="headmaster-assignment-heading">
        <div class="card-body p-4">
            <div class="mb-3">
                <h2 id="headmaster-assignment-heading" class="h6 fw-semibold mb-1">Sekolah dan periode akademik</h2>
                <p class="small text-secondary mb-0">Data dibatasi pada jenjang yang ditugaskan kepada Anda.</p>
            </div>

            @if ($assignments === [])
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-school" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada sekolah atau semester pada jenjang Anda</h3>
                    <p class="small text-secondary mb-0">Periksa penugasan jenjang, tahun ajaran, dan semester terlebih dahulu.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Sekolah</th>
                                <th scope="col">Periode</th>
                                <th scope="col">Kepala Sekolah aktif</th>
                                <th scope="col">Penugasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assignments as $assignment)
                                @php
                                    $school = $assignment['school'];
                                    $semester = $assignment['semester'];
                                    $currentAssignment = $assignment['activeAssignment'];
                                    $currentHeadmaster = $currentAssignment?->user?->guru?->nama
                                        ?? $currentAssignment?->user?->nama;
                                    $candidates = $assignment['candidates'];
                                @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $school->nama_sekolah }}</td>
                                    <td>
                                        @if ($semester)
                                            {{ $assignment['academicYear']->nama_tahun_ajaran }}
                                            <span class="d-block small text-secondary">{{ $semester->nama_semester }}</span>
                                        @else
                                            <span class="small text-secondary">Belum ada semester</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($currentHeadmaster)
                                            <span class="text-success">{{ $currentHeadmaster }}</span>
                                        @else
                                            <span class="text-warning-emphasis">Belum ditugaskan</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (! $assignment['positionAvailable'])
                                            <p class="small text-danger mb-0">
                                                Master jabatan "Kepala Sekolah" belum tersedia untuk jenjang ini.
                                            </p>
                                        @elseif (! $semester)
                                            <span class="small text-secondary">Tambahkan semester untuk membuat penugasan.</span>
                                        @elseif ($candidates->isEmpty())
                                            <span class="small text-secondary">Belum ada akun Kepsek aktif dengan profil guru di sekolah ini.</span>
                                        @else
                                            <form method="POST" action="{{ route('penugasan-kepala-sekolah.store') }}" class="d-flex flex-column flex-lg-row gap-2">
                                                @csrf
                                                <input type="hidden" name="sekolah_id" value="{{ $school->getKey() }}">
                                                <input type="hidden" name="semester_id" value="{{ $semester->getKey() }}">
                                                <label for="headmaster-{{ $school->getKey() }}-{{ $semester->getKey() }}" class="visually-hidden">
                                                    Pilih Kepala Sekolah untuk {{ $school->nama_sekolah }} — {{ $semester->nama_semester }}
                                                </label>
                                                <select
                                                    id="headmaster-{{ $school->getKey() }}-{{ $semester->getKey() }}"
                                                    name="kepala_sekolah_user_id"
                                                    class="form-select"
                                                    required
                                                >
                                                    <option value="">Pilih Kepala Sekolah</option>
                                                    @foreach ($candidates as $candidate)
                                                        <option
                                                            value="{{ $candidate->user_id }}"
                                                            @selected(
                                                                (
                                                                    old('sekolah_id') !== null
                                                                    && (int) old('sekolah_id') === (int) $school->getKey()
                                                                    && (int) old('semester_id') === (int) $semester->getKey()
                                                                    && (int) old('kepala_sekolah_user_id') === (int) $candidate->user_id
                                                                )
                                                                || (
                                                                    old('sekolah_id') === null
                                                                    && (int) $currentAssignment?->user_id === (int) $candidate->user_id
                                                                )
                                                            )
                                                        >
                                                            {{ trim($candidate->gelar_depan.' '.$candidate->nama.' '.$candidate->gelar_belakang) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-outline-primary flex-shrink-0">
                                                    {{ $currentAssignment ? 'Simpan Perubahan' : 'Tetapkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
</x-it-support-layout>
