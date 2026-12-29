<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Input Absensi</h1>
        <p class="small mb-0 text-secondary">Catat rekap kehadiran siswa pada semester aktif di rombel yang Anda ampu.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data absensi yang dimasukkan.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="attendance-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <form method="GET" action="{{ route('wali-kelas.absensi.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-10">
                    <label id="attendance-filter-heading" for="attendance-rombel" class="form-label small fw-semibold">Rombel</label>
                    <select id="attendance-rombel" name="rombel_id" class="form-select" @disabled($rombels->isEmpty())>
                        @forelse ($rombels as $rombel)
                            <option value="{{ $rombel->id }}" @selected((string) $selectedRombel?->id === (string) $rombel->id)>
                                {{ $rombel->kelas->nama_kelas }} · {{ $rombel->nama_rombel }}
                                · {{ $rombel->semester->nama_semester }} {{ $rombel->semester->tahunAjaran->nama_tahun_ajaran }}
                            </option>
                        @empty
                            <option value="">Belum ada rombel aktif yang ditugaskan</option>
                        @endforelse
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-primary" @disabled($rombels->isEmpty())>
                        <i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Tampilkan
                    </button>
                </div>
            </form>

            @if ($selectedRombel)
                <div class="row g-3 mt-2 border-top pt-3">
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Tahun Ajaran</span>
                        <strong>{{ $selectedRombel->semester->tahunAjaran->nama_tahun_ajaran }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Semester</span>
                        <strong>{{ $selectedRombel->semester->nama_semester }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Kelas / Rombel</span>
                        <strong>{{ $selectedRombel->kelas->nama_kelas }} · {{ $selectedRombel->nama_rombel }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Siswa Aktif</span>
                        <strong>{{ number_format($selectedRombel->siswa_aktif_count, 0, ',', '.') }}</strong>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if (! $selectedRombel)
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h6 fw-semibold">Belum ada rombel untuk dicatat</h2>
                <p class="small text-secondary mb-0">Rombel aktif yang ditugaskan kepada Anda akan muncul di sini.</p>
            </div>
        </div>
    @elseif ($members->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h6 fw-semibold">Belum ada siswa aktif di rombel ini</h2>
                <p class="small text-secondary mb-0">Daftar absensi akan tersedia setelah siswa terdaftar pada rombel.</p>
            </div>
        </div>
    @else
        <section class="card border-0 shadow-sm" aria-labelledby="attendance-entry-heading">
            <div class="card-header bg-white border-bottom p-3 p-lg-4">
                <h2 id="attendance-entry-heading" class="h6 fw-semibold mb-1">Rekap Absensi Siswa</h2>
                <p class="small text-secondary mb-0">
                    Isi jumlah sakit, izin, alpa, dan total hadir untuk semester ini. Form ini mengikuti rekap DB, bukan absensi harian.
                </p>
            </div>
            <form method="POST" action="{{ route('wali-kelas.absensi.store') }}">
                @csrf
                <input type="hidden" name="rombel_id" value="{{ $selectedRombel->id }}">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">NIS</th>
                                <th scope="col">Nama Siswa</th>
                                <th scope="col">Sakit</th>
                                <th scope="col">Izin</th>
                                <th scope="col">Alpa</th>
                                <th scope="col">Total Hadir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $index => $member)
                                @php($record = $absensiByMember[$member->id] ?? null)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $member->siswa->nis ?: '—' }}</td>
                                    <th scope="row">{{ $member->siswa->nama }}</th>
                                    @foreach (['sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa', 'total_hadir' => 'Total hadir'] as $field => $label)
                                        <td>
                                            <label for="attendance-{{ $member->id }}-{{ $field }}" class="visually-hidden">
                                                {{ $label }} — {{ $member->siswa->nama }}
                                            </label>
                                            <input
                                                id="attendance-{{ $member->id }}-{{ $field }}"
                                                type="number"
                                                min="0"
                                                max="4294967295"
                                                step="1"
                                                required
                                                name="absensi[{{ $member->id }}][{{ $field }}]"
                                                value="{{ old('absensi.'.$member->id.'.'.$field, $record?->{$field} ?? 0) }}"
                                                class="form-control form-control-sm @error('absensi.'.$member->id.'.'.$field) is-invalid @enderror"
                                                aria-label="{{ $label }} — {{ $member->siswa->nama }}"
                                            >
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white border-top d-flex justify-content-end p-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>Simpan Rekap Absensi
                    </button>
                </div>
            </form>
        </section>
    @endif
</x-it-support-layout>
