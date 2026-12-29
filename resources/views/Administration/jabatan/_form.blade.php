<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="kode_jabatan" class="form-label">Kode Jabatan <span class="text-danger">*</span></label>
        <input
            id="kode_jabatan"
            type="text"
            name="kode_jabatan"
            class="form-control @error('kode_jabatan') is-invalid @enderror"
            maxlength="20"
            required
        >
        @error('kode_jabatan')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-8">
        <label for="nama_jabatan" class="form-label">Nama Jabatan <span class="text-danger">*</span></label>
        <input
            id="nama_jabatan"
            type="text"
            name="nama_jabatan"
            class="form-control @error('nama_jabatan') is-invalid @enderror"
            maxlength="255"
            required
        >
        @error('nama_jabatan')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="deskripsi" class="form-label">Deskripsi</label>
        <textarea
            id="deskripsi"
            name="deskripsi"
            rows="4"
            class="form-control @error('deskripsi') is-invalid @enderror"
        ></textarea>
        @error('deskripsi')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
