<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Prestasi Siswa</h1>
        <p class="small mb-0 text-secondary">Catat dan kelola prestasi siswa aktif dari rombel yang Anda ampu.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data prestasi yang dimasukkan.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="achievement-entry-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="achievement-entry-heading" class="h6 fw-semibold mb-1">Tambah Prestasi Siswa</h2>
            <p class="small text-secondary mb-0">Catatan disimpan mengikuti tabel prestasi pada rancangan DB; tabel tidak memiliki kolom semester.</p>
        </div>
        <div class="card-body p-3 p-lg-4">
            @if ($students->isEmpty())
                <p class="small text-secondary mb-0">Belum ada siswa aktif pada rombel yang ditugaskan kepada Anda.</p>
            @else
            @can('student-records.create')
                <form method="POST" action="{{ route('wali-kelas.prestasi.store') }}" class="row g-3">
                    @csrf
                    <div class="col-12 col-md-6">
                        <label for="achievement-student" class="form-label">Siswa <span class="text-danger">*</span></label>
                        <select id="achievement-student" name="siswa_id" class="form-select" required>
                            <option value="">Pilih siswa</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected((string) old('siswa_id') === (string) $student->id)>
                                    {{ $student->nama }}{{ $student->nis ? ' · '.$student->nis : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="achievement-name" class="form-label">Nama Prestasi <span class="text-danger">*</span></label>
                        <input id="achievement-name" name="nama_prestasi" type="text" maxlength="255" required value="{{ old('nama_prestasi') }}" class="form-control">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="achievement-level" class="form-label">Tingkat <span class="text-danger">*</span></label>
                        <input id="achievement-level" name="tingkat" type="text" maxlength="100" required value="{{ old('tingkat') }}" class="form-control" placeholder="Contoh: Kabupaten">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="achievement-organizer" class="form-label">Penyelenggara</label>
                        <input id="achievement-organizer" name="penyelenggara" type="text" maxlength="255" value="{{ old('penyelenggara') }}" class="form-control">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="achievement-year" class="form-label">Tahun <span class="text-danger">*</span></label>
                        <input id="achievement-year" name="tahun" type="number" min="1901" max="2155" step="1" required value="{{ old('tahun', now()->year) }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label for="achievement-note" class="form-label">Keterangan</label>
                        <textarea id="achievement-note" name="keterangan" rows="2" maxlength="5000" class="form-control">{{ old('keterangan') }}</textarea>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>Simpan Prestasi
                        </button>
                    </div>
                </form>
            @endcan
            @endif
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="achievement-list-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div>
                    <h2 id="achievement-list-heading" class="h6 fw-semibold mb-1">Riwayat Prestasi</h2>
                    <p class="small text-secondary mb-0">Data dibatasi pada siswa aktif di rombel yang Anda ampu.</p>
                </div>
                <span class="badge rounded-pill text-bg-primary">{{ $achievements->total() }} prestasi</span>
            </div>
        </div>
        <div class="card-body p-3 p-lg-4">
            @if ($achievements->isEmpty())
                <div class="py-4 text-center">
                    <h3 class="h6 fw-semibold">Belum ada prestasi siswa</h3>
                    <p class="small text-secondary mb-0">Prestasi yang Anda tambahkan akan muncul di sini.</p>
                </div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($achievements as $achievement)
                        <article class="border rounded-3 p-3">
                            @can('student-records.update')
                                <form method="POST" action="{{ route('wali-kelas.prestasi.update', $achievement) }}" class="row g-3 align-items-end">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="_record_id" value="{{ $achievement->id }}">
                                    <div class="col-12 col-md-6">
                                        <label for="achievement-student-{{ $achievement->id }}" class="form-label small">Siswa</label>
                                        <select id="achievement-student-{{ $achievement->id }}" name="siswa_id" class="form-select form-select-sm" required>
                                            @foreach ($students as $student)
                                                <option value="{{ $student->id }}" @selected((string) $achievement->siswa_id === (string) $student->id)>
                                                    {{ $student->nama }}{{ $student->nis ? ' · '.$student->nis : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="achievement-name-{{ $achievement->id }}" class="form-label small">Nama Prestasi</label>
                                        <input id="achievement-name-{{ $achievement->id }}" name="nama_prestasi" type="text" maxlength="255" required value="{{ $achievement->nama_prestasi }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="achievement-level-{{ $achievement->id }}" class="form-label small">Tingkat</label>
                                        <input id="achievement-level-{{ $achievement->id }}" name="tingkat" type="text" maxlength="100" required value="{{ $achievement->tingkat }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="achievement-organizer-{{ $achievement->id }}" class="form-label small">Penyelenggara</label>
                                        <input id="achievement-organizer-{{ $achievement->id }}" name="penyelenggara" type="text" maxlength="255" value="{{ $achievement->penyelenggara }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-md-2">
                                        <label for="achievement-year-{{ $achievement->id }}" class="form-label small">Tahun</label>
                                        <input id="achievement-year-{{ $achievement->id }}" name="tahun" type="number" min="1901" max="2155" step="1" required value="{{ $achievement->tahun }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-md-4 d-flex gap-2">
                                        <button type="submit" class="btn btn-sm btn-outline-primary flex-grow-1">Simpan Perubahan</button>
                                        @can('student-records.delete')
                                            <button
                                                type="submit"
                                                form="delete-achievement-{{ $achievement->id }}"
                                                class="btn btn-sm btn-outline-danger"
                                                aria-label="Hapus prestasi {{ $achievement->nama_prestasi }}"
                                                onclick="return confirm('Hapus data prestasi ini?')"
                                            >
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        @endcan
                                    </div>
                                    <div class="col-12">
                                        <label for="achievement-note-{{ $achievement->id }}" class="form-label small">Keterangan</label>
                                        <textarea id="achievement-note-{{ $achievement->id }}" name="keterangan" rows="2" maxlength="5000" class="form-control form-control-sm">{{ $achievement->keterangan }}</textarea>
                                    </div>
                                </form>
                                @can('student-records.delete')
                                    <form id="delete-achievement-{{ $achievement->id }}" method="POST" action="{{ route('wali-kelas.prestasi.destroy', $achievement) }}" class="d-none">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                @endcan
                            @else
                                <div class="d-flex flex-column flex-lg-row justify-content-between gap-2">
                                    <strong>{{ $achievement->siswa->nama }}</strong>
                                    <span>{{ $achievement->nama_prestasi }}</span>
                                    <span class="badge text-bg-light">{{ $achievement->tingkat }}</span>
                                    <span>{{ $achievement->tahun }}</span>
                                    <span class="small text-secondary">{{ $achievement->penyelenggara ?: '—' }}</span>
                                    <span class="small text-secondary">{{ $achievement->keterangan ?: '—' }}</span>
                                </div>
                            @endcan
                        </article>
                    @endforeach
                </div>
                <div class="mt-3">{{ $achievements->links() }}</div>
            @endif
        </div>
    </section>
</x-it-support-layout>
