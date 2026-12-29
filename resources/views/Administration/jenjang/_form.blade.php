<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="kode_jenjang" class="form-label">Kode Jenjang <span class="text-danger">*</span></label>
        <input
            id="kode_jenjang"
            type="text"
            name="kode_jenjang"
            class="form-control @error('kode_jenjang') is-invalid @enderror"
            maxlength="20"
            required
        >
        @error('kode_jenjang')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-8">
        <label for="nama_jenjang" class="form-label">Nama Jenjang <span class="text-danger">*</span></label>
        <input
            id="nama_jenjang"
            type="text"
            name="nama_jenjang"
            class="form-control @error('nama_jenjang') is-invalid @enderror"
            maxlength="255"
            required
        >
        @error('nama_jenjang')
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
