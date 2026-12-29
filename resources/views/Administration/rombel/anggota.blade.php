<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Anggota {{ $rombel->nama_rombel }}</h1>
        <p class="small mb-0 text-secondary">
            {{ $rombel->sekolah->nama_sekolah }} · {{ $rombel->kelas->nama_kelas }} ·
            {{ $rombel->semester->nama_semester }} {{ $rombel->semester->tahunAjaran->nama_tahun_ajaran }}
        </p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali daftar siswa.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Daftar siswa</h2>
                    <p class="small text-secondary mb-0">
                        Pilih siswa aktif dari sekolah ini. Kapasitas rombel {{ $rombel->kapasitas }} siswa.
                    </p>
                </div>
                <a href="{{ route('rombel.index', ['semester_id' => $rombel->semester_id, 'sekolah_id' => $rombel->sekolah_id]) }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali ke Rombel
                </a>
            </div>

            @if ($rombel->status !== 'aktif')
                <div class="alert alert-warning" role="status">Rombel nonaktif. Keanggotaan hanya dapat dilihat.</div>
            @endif

            @if ($students->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-user-graduate" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada siswa tersedia</h3>
                    <p class="small text-secondary mb-0">Tambahkan data siswa aktif pada sekolah ini terlebih dahulu.</p>
                </div>
            @else
                @php
                    $selectedStudentIds = array_map('strval', old('siswa_ids', $currentStudentIds));
                    $currentStudentIds = array_map('strval', $currentStudentIds);
                @endphp
                <form method="POST" action="{{ route('rombel.anggota.update', $rombel) }}">
                    @csrf
                    @method('PUT')
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th scope="col"><span class="visually-hidden">Pilih</span></th>
                                    <th scope="col">Nama Siswa</th>
                                    <th scope="col">NIS</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($students as $student)
                                    @php
                                        $otherMembership = $student->anggotaRombels
                                            ->first(fn ($membership) => (int) $membership->rombel_id !== (int) $rombel->id);
                                        $isAssignedElsewhere = $otherMembership !== null;
                                    @endphp
                                    <tr>
                                        <td>
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="siswa_ids[]"
                                                value="{{ $student->id }}"
                                                @checked(in_array((string) $student->id, $selectedStudentIds, true))
                                                @disabled($isAssignedElsewhere || $rombel->status !== 'aktif')
                                                aria-label="Pilih {{ $student->nama }}"
                                            >
                                        </td>
                                        <td class="fw-semibold">{{ $student->nama }}</td>
                                        <td>{{ $student->nis ?: '—' }}</td>
                                        <td>
                                            @if ($isAssignedElsewhere)
                                                <span class="badge text-bg-warning">Sudah di {{ $otherMembership->rombel->nama_rombel }}</span>
                                            @elseif ($student->status !== 'aktif')
                                                <span class="badge text-bg-secondary">Siswa nonaktif</span>
                                            @elseif (in_array((string) $student->id, $currentStudentIds, true))
                                                <span class="badge text-bg-success">Anggota saat ini</span>
                                            @else
                                                <span class="badge text-bg-light">Belum terdaftar</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="{{ route('rombel.index', ['semester_id' => $rombel->semester_id]) }}" class="btn btn-outline-secondary">Batal</a>
                        @if ($rombel->status === 'aktif')
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>Simpan Anggota
                            </button>
                        @endif
                    </div>
                </form>
            @endif
        </div>
    </section>
</x-it-support-layout>
