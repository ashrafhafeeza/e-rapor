<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Nilai Ekstrakurikuler</h1>
        <p class="small mb-0 text-secondary">Kelola kegiatan ekstrakurikuler dan predikat siswa pada rombel aktif yang Anda ampu.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data yang dimasukkan.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="extracurricular-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                <div>
                    <h2 id="extracurricular-heading" class="h6 fw-semibold mb-1">Katalog Ekstrakurikuler</h2>
                    <p class="small text-secondary mb-0">Katalog mengikuti rancangan DB dan digunakan bersama oleh semua sekolah.</p>
                </div>
                <span class="badge rounded-pill text-bg-primary align-self-sm-start">{{ $activities->count() }} kegiatan</span>
            </div>
        </div>
        <div class="card-body p-3 p-lg-4">
            @can('student-records.create')
                <form method="POST" action="{{ route('wali-kelas.nilai-ekstrakurikuler.ekstrakurikuler.store') }}" class="row g-3 mb-4">
                    @csrf
                    <div class="col-12 col-lg-4">
                        <label for="new-extracurricular-name" class="form-label">Nama Ekstrakurikuler <span class="text-danger">*</span></label>
                        <input id="new-extracurricular-name" name="nama_ekstrakurikuler" type="text" maxlength="255" required value="{{ old('nama_ekstrakurikuler') }}" class="form-control">
                    </div>
                    <div class="col-12 col-lg-3">
                        <label for="new-extracurricular-coach" class="form-label">Pembina</label>
                        <input id="new-extracurricular-coach" name="pembina" type="text" maxlength="255" value="{{ old('pembina') }}" class="form-control">
                    </div>
                    <div class="col-12 col-lg-3">
                        <label for="new-extracurricular-description" class="form-label">Deskripsi</label>
                        <input id="new-extracurricular-description" name="deskripsi" type="text" maxlength="5000" value="{{ old('deskripsi') }}" class="form-control">
                    </div>
                    <div class="col-12 col-lg-2 d-grid align-self-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Kegiatan
                        </button>
                    </div>
                </form>
            @endcan

            @if ($activities->isEmpty())
                <div class="py-4 text-center">
                    <h3 class="h6 fw-semibold">Belum ada kegiatan ekstrakurikuler</h3>
                    <p class="small text-secondary mb-0">Tambahkan kegiatan terlebih dahulu sebelum menginput predikat siswa.</p>
                </div>
            @else
                <div class="d-grid gap-2">
                    @foreach ($activities as $activity)
                        <article class="border rounded-3 p-3">
                            @can('student-records.update')
                                <form method="POST" action="{{ route('wali-kelas.nilai-ekstrakurikuler.ekstrakurikuler.update', $activity) }}" class="row g-2 align-items-end">
                                    @csrf
                                    @method('PUT')
                                    <div class="col-12 col-lg-4">
                                        <label for="activity-name-{{ $activity->id }}" class="form-label small">Nama Ekstrakurikuler</label>
                                        <input id="activity-name-{{ $activity->id }}" name="nama_ekstrakurikuler" type="text" maxlength="255" required value="{{ $activity->nama_ekstrakurikuler }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-lg-3">
                                        <label for="activity-coach-{{ $activity->id }}" class="form-label small">Pembina</label>
                                        <input id="activity-coach-{{ $activity->id }}" name="pembina" type="text" maxlength="255" value="{{ $activity->pembina }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-lg-3">
                                        <label for="activity-description-{{ $activity->id }}" class="form-label small">Deskripsi</label>
                                        <input id="activity-description-{{ $activity->id }}" name="deskripsi" type="text" maxlength="5000" value="{{ $activity->deskripsi }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-lg-2 d-flex gap-2">
                                        <button type="submit" class="btn btn-sm btn-outline-primary flex-grow-1">Simpan</button>
                                        @can('student-records.delete')
                                            <button
                                                type="submit"
                                                form="delete-activity-{{ $activity->id }}"
                                                class="btn btn-sm btn-outline-danger"
                                                aria-label="Hapus {{ $activity->nama_ekstrakurikuler }}"
                                                onclick="return confirm('Hapus kegiatan ekstrakurikuler ini?')"
                                            >
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </form>
                                @can('student-records.delete')
                                    <form id="delete-activity-{{ $activity->id }}" method="POST" action="{{ route('wali-kelas.nilai-ekstrakurikuler.ekstrakurikuler.destroy', $activity) }}" class="d-none">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                @endcan
                            @else
                                <div class="d-flex flex-column flex-lg-row justify-content-between gap-2">
                                    <strong>{{ $activity->nama_ekstrakurikuler }}</strong>
                                    <span class="small text-secondary">{{ $activity->pembina ?: 'Pembina belum diisi' }}</span>
                                    <span class="small text-secondary">{{ $activity->deskripsi ?: '—' }}</span>
                                </div>
                            @endcan
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="extracurricular-grade-entry-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="extracurricular-grade-entry-heading" class="h6 fw-semibold mb-1">Input Nilai Siswa</h2>
            <p class="small text-secondary mb-0">Predikat disimpan sesuai DB. Skema tidak memiliki kolom semester, sehingga catatan melekat pada siswa.</p>
        </div>
        <div class="card-body p-3 p-lg-4">
            @if ($students->isEmpty())
                <p class="small text-secondary mb-0">Belum ada siswa aktif pada rombel yang ditugaskan kepada Anda.</p>
            @elseif ($activities->isEmpty())
                <p class="small text-secondary mb-0">Tambahkan kegiatan ekstrakurikuler sebelum menginput nilai.</p>
            @else
            @can('student-records.create')
                <form method="POST" action="{{ route('wali-kelas.nilai-ekstrakurikuler.nilai.store') }}" class="row g-3">
                    @csrf
                    <div class="col-12 col-md-6">
                        <label for="grade-student" class="form-label">Siswa <span class="text-danger">*</span></label>
                        <select id="grade-student" name="siswa_id" class="form-select" required>
                            <option value="">Pilih siswa</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected((string) old('siswa_id') === (string) $student->id)>
                                    {{ $student->nama }}{{ $student->nis ? ' · '.$student->nis : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="grade-activity" class="form-label">Ekstrakurikuler <span class="text-danger">*</span></label>
                        <select id="grade-activity" name="ekstrakurikuler_id" class="form-select" required>
                            <option value="">Pilih kegiatan</option>
                            @foreach ($activities as $activity)
                                <option value="{{ $activity->id }}" @selected((string) old('ekstrakurikuler_id') === (string) $activity->id)>{{ $activity->nama_ekstrakurikuler }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="grade-predikat" class="form-label">Predikat <span class="text-danger">*</span></label>
                        <input id="grade-predikat" name="predikat" type="text" maxlength="100" required value="{{ old('predikat') }}" class="form-control" placeholder="Contoh: Baik">
                    </div>
                    <div class="col-12 col-md-8">
                        <label for="grade-note" class="form-label">Keterangan</label>
                        <textarea id="grade-note" name="keterangan" rows="2" maxlength="5000" class="form-control">{{ old('keterangan') }}</textarea>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>Simpan Nilai
                        </button>
                    </div>
                </form>
            @endcan
            @endif
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="extracurricular-grade-list-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div>
                    <h2 id="extracurricular-grade-list-heading" class="h6 fw-semibold mb-1">Nilai Ekstrakurikuler Siswa</h2>
                    <p class="small text-secondary mb-0">Hanya menampilkan catatan siswa aktif pada rombel yang Anda ampu.</p>
                </div>
                <span class="badge rounded-pill text-bg-primary">{{ $grades->total() }} catatan</span>
            </div>
        </div>
        <div class="card-body p-3 p-lg-4">
            @if ($grades->isEmpty())
                <div class="py-4 text-center">
                    <h3 class="h6 fw-semibold">Belum ada nilai ekstrakurikuler</h3>
                    <p class="small text-secondary mb-0">Nilai yang Anda input akan muncul di sini.</p>
                </div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($grades as $grade)
                        <article class="border rounded-3 p-3">
                            @can('student-records.update')
                                <form method="POST" action="{{ route('wali-kelas.nilai-ekstrakurikuler.nilai.update', $grade) }}" class="row g-3 align-items-end">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="_record_id" value="{{ $grade->id }}">
                                    <div class="col-12 col-md-5">
                                        <label for="grade-student-{{ $grade->id }}" class="form-label small">Siswa</label>
                                        <select id="grade-student-{{ $grade->id }}" name="siswa_id" class="form-select form-select-sm" required>
                                            @foreach ($students as $student)
                                                <option value="{{ $student->id }}" @selected((string) $grade->siswa_id === (string) $student->id)>
                                                    {{ $student->nama }}{{ $student->nis ? ' · '.$student->nis : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="grade-activity-{{ $grade->id }}" class="form-label small">Ekstrakurikuler</label>
                                        <select id="grade-activity-{{ $grade->id }}" name="ekstrakurikuler_id" class="form-select form-select-sm" required>
                                            @foreach ($activities as $activity)
                                                <option value="{{ $activity->id }}" @selected((string) $grade->ekstrakurikuler_id === (string) $activity->id)>{{ $activity->nama_ekstrakurikuler }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2">
                                        <label for="grade-predikat-{{ $grade->id }}" class="form-label small">Predikat</label>
                                        <input id="grade-predikat-{{ $grade->id }}" name="predikat" type="text" maxlength="100" required value="{{ $grade->predikat }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-md-2 d-flex gap-2">
                                        <button type="submit" class="btn btn-sm btn-outline-primary flex-grow-1">Simpan</button>
                                        @can('student-records.delete')
                                            <button
                                                type="submit"
                                                form="delete-grade-{{ $grade->id }}"
                                                class="btn btn-sm btn-outline-danger"
                                                aria-label="Hapus nilai {{ $grade->siswa->nama }}"
                                                onclick="return confirm('Hapus nilai ekstrakurikuler siswa ini?')"
                                            >
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        @endcan
                                    </div>
                                    <div class="col-12">
                                        <label for="grade-note-{{ $grade->id }}" class="form-label small">Keterangan</label>
                                        <textarea id="grade-note-{{ $grade->id }}" name="keterangan" rows="2" maxlength="5000" class="form-control form-control-sm">{{ $grade->keterangan }}</textarea>
                                    </div>
                                </form>
                                @can('student-records.delete')
                                    <form id="delete-grade-{{ $grade->id }}" method="POST" action="{{ route('wali-kelas.nilai-ekstrakurikuler.nilai.destroy', $grade) }}" class="d-none">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                @endcan
                            @else
                                <div class="d-flex flex-column flex-lg-row justify-content-between gap-2">
                                    <strong>{{ $grade->siswa->nama }}</strong>
                                    <span>{{ $grade->ekstrakurikuler->nama_ekstrakurikuler }}</span>
                                    <span class="badge text-bg-light">{{ $grade->predikat }}</span>
                                    <span class="small text-secondary">{{ $grade->keterangan ?: '—' }}</span>
                                </div>
                            @endcan
                        </article>
                    @endforeach
                </div>
                <div class="mt-3">{{ $grades->links() }}</div>
            @endif
        </div>
    </section>
</x-it-support-layout>
