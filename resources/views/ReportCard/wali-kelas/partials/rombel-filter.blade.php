<section class="card border-0 shadow-sm mb-3" aria-labelledby="rombel-filter-heading">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="{{ route($route) }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-8">
                <label id="rombel-filter-heading" for="rombel_id" class="form-label">Rombel aktif</label>
                <select id="rombel_id" name="rombel_id" class="form-select" required>
                    <option value="">Pilih rombel</option>
                    @foreach ($rombels as $rombel)
                        <option value="{{ $rombel->id }}" @selected((string) $selectedRombel?->id === (string) $rombel->id)>
                            {{ $rombel->nama_rombel }} · {{ $rombel->kelas->nama_kelas }} · {{ $rombel->semester->nama_semester }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4 d-grid">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Tampilkan Siswa
                </button>
            </div>
        </form>
    </div>
</section>
