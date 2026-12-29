<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Catatan Wali Kelas</h1>
        <p class="small mb-0 text-secondary">Catat perkembangan setiap siswa. Catatan wajib diisi sebelum rapor dapat divalidasi.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali catatan yang dimasukkan.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('ReportCard.wali-kelas.partials.rombel-filter', [
        'route' => 'wali-kelas.catatan-wali.index',
        'rombels' => $rombels,
        'selectedRombel' => $selectedRombel,
    ])

    @if ($selectedRombel === null)
        <div class="alert alert-info" role="status">Belum ada rombel aktif yang ditugaskan kepada Anda pada periode ini.</div>
    @else
        <section class="card border-0 shadow-sm" aria-labelledby="wali-note-list-heading">
            <div class="card-header bg-white border-bottom p-3 p-lg-4">
                <h2 id="wali-note-list-heading" class="h6 fw-semibold mb-1">
                    {{ $selectedRombel->nama_rombel }} · {{ $selectedRombel->kelas->nama_kelas }}
                </h2>
                <p class="small text-secondary mb-0">{{ $selectedRombel->semester->nama_semester }}</p>
            </div>
            <div class="card-body p-3 p-lg-4">
                @if ($members->isEmpty())
                    <div class="py-4 text-center">
                        <h3 class="h6 fw-semibold">Belum ada siswa aktif</h3>
                        <p class="small text-secondary mb-0">Siswa aktif pada rombel ini akan muncul di sini.</p>
                    </div>
                @else
                    <div class="d-grid gap-3">
                        @foreach ($members as $member)
                            @php
                                $rapor = $rapors->get($member->getKey());
                                $hasOldInput = (string) old('_target') === (string) $member->getKey();
                                $canSave = $rapor === null
                                    ? $user->can('student-records.create')
                                    : $user->can('student-records.update');
                            @endphp
                            <article class="border rounded-3 p-3 p-lg-4">
                                <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                                    <div>
                                        <h3 class="h6 fw-semibold mb-1">{{ $member->siswa->nama }}</h3>
                                        <p class="small text-secondary mb-0">
                                            {{ $member->siswa->nis ?: $member->siswa->nisn ?: 'Identitas belum tersedia' }}
                                        </p>
                                    </div>
                                    @if ($rapor?->status === 'verified_by_wakakur')
                                        <span class="badge text-bg-warning align-self-sm-start">QR Validasi Awal aktif; perubahan akan mencabutnya</span>
                                    @elseif ($rapor?->status === 'initial_validation_revoked')
                                        <span class="badge text-bg-secondary align-self-sm-start">Validasi Awal sebelumnya telah dicabut</span>
                                    @endif
                                </div>

                                @if ($canSave)
                                    <form
                                        method="POST"
                                        action="{{ route(
                                            $rapor === null ? 'wali-kelas.catatan-wali.store' : 'wali-kelas.catatan-wali.update',
                                            $member
                                        ) }}"
                                        class="row g-3"
                                    >
                                        @csrf
                                        @if ($rapor !== null)
                                            @method('PUT')
                                        @endif
                                        <input type="hidden" name="_target" value="{{ $member->getKey() }}">
                                        <div class="col-12">
                                            <label for="wali-note-{{ $member->id }}" class="form-label">
                                                Catatan Wali Kelas <span class="text-danger">*</span>
                                            </label>
                                            <textarea
                                                id="wali-note-{{ $member->id }}"
                                                name="catatan_wali"
                                                rows="3"
                                                maxlength="5000"
                                                class="form-control"
                                                required
                                            >{{ $hasOldInput ? old('catatan_wali') : $rapor?->catatan_wali }}</textarea>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="promotion-status-{{ $member->id }}" class="form-label">Status Kenaikan Kelas</label>
                                            <select
                                                id="promotion-status-{{ $member->id }}"
                                                name="status_kenaikan"
                                                class="form-select"
                                            >
                                                <option value="">Belum ditentukan</option>
                                                <option value="naik" @selected(($hasOldInput ? old('status_kenaikan') : $rapor?->status_kenaikan) === 'naik')>Naik Kelas</option>
                                                <option value="tinggal" @selected(($hasOldInput ? old('status_kenaikan') : $rapor?->status_kenaikan) === 'tinggal')>Tinggal Kelas</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="next-class-{{ $member->id }}" class="form-label">Kelas Tujuan</label>
                                            <input
                                                id="next-class-{{ $member->id }}"
                                                name="kelas_tujuan"
                                                type="text"
                                                maxlength="50"
                                                class="form-control"
                                                value="{{ $hasOldInput ? old('kelas_tujuan') : $rapor?->kelas_tujuan }}"
                                                placeholder="Contoh: Kelas 2"
                                            >
                                        </div>
                                        <div class="col-12 d-flex justify-content-end">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>
                                                {{ $rapor === null ? 'Simpan Catatan' : 'Simpan Perubahan' }}
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <p class="small text-secondary mb-0">Anda tidak memiliki izin untuk menyimpan catatan siswa ini.</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
</x-it-support-layout>
