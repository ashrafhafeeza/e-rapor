<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="siswa-sekolah-id" class="form-label">Sekolah <span class="text-danger">*</span></label>
        <select id="siswa-sekolah-id" name="sekolah_id" required class="form-select @error('sekolah_id') is-invalid @enderror">
            <option value="">Pilih sekolah</option>@foreach ($schools as $school)<option value="{{ $school->id }}">{{ $school->nama_sekolah }}</option>@endforeach
        </select>
        @error('sekolah_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-3">
        <label for="siswa-nis" class="form-label">NIS</label><input id="siswa-nis" name="nis" type="text" maxlength="255" class="form-control @error('nis') is-invalid @enderror">
        @error('nis')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-3">
        <label for="siswa-nisn" class="form-label">NISN</label><input id="siswa-nisn" name="nisn" type="text" maxlength="255" class="form-control @error('nisn') is-invalid @enderror">
        @error('nisn')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-8">
        <label for="siswa-nama" class="form-label">Nama Siswa <span class="text-danger">*</span></label><input id="siswa-nama" name="nama" type="text" maxlength="255" required class="form-control @error('nama') is-invalid @enderror">
        @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="siswa-jenis-kelamin" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="siswa-jenis-kelamin" name="jenis_kelamin" required class="form-select @error('jenis_kelamin') is-invalid @enderror"><option value="">Pilih</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select>
        @error('jenis_kelamin')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="siswa-tempat-lahir" class="form-label">Tempat Lahir</label><input id="siswa-tempat-lahir" name="tempat_lahir" type="text" maxlength="255" class="form-control @error('tempat_lahir') is-invalid @enderror">
        @error('tempat_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="siswa-tanggal-lahir" class="form-label">Tanggal Lahir</label><input id="siswa-tanggal-lahir" name="tanggal_lahir" type="date" class="form-control @error('tanggal_lahir') is-invalid @enderror">
        @error('tanggal_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="siswa-agama" class="form-label">Agama</label><input id="siswa-agama" name="agama" type="text" maxlength="100" class="form-control @error('agama') is-invalid @enderror">
        @error('agama')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="siswa-no-hp" class="form-label">No. HP</label><input id="siswa-no-hp" name="no_hp" type="text" maxlength="30" class="form-control @error('no_hp') is-invalid @enderror">
        @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="siswa-email" class="form-label">Email</label><input id="siswa-email" name="email" type="email" maxlength="255" class="form-control @error('email') is-invalid @enderror">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="siswa-alamat" class="form-label">Alamat</label><textarea id="siswa-alamat" name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror"></textarea>
        @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @foreach (['nama_ayah' => 'Nama Ayah', 'nama_ibu' => 'Nama Ibu', 'nama_wali' => 'Nama Wali', 'pekerjaan_ayah' => 'Pekerjaan Ayah', 'pekerjaan_ibu' => 'Pekerjaan Ibu'] as $field => $label)
        <div class="col-12 col-md-6">
            <label for="siswa-{{ $field }}" class="form-label">{{ $label }}</label><input id="siswa-{{ $field }}" name="{{ $field }}" type="text" maxlength="255" class="form-control @error($field) is-invalid @enderror">
            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endforeach
    <div class="col-12 col-md-6">
        <label for="siswa-status" class="form-label">Status <span class="text-danger">*</span></label>
        <select id="siswa-status" name="status" required class="form-select @error('status') is-invalid @enderror"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="siswa-status-santri" class="form-label">Status Santri</label><input id="siswa-status-santri" name="status_santri" type="text" maxlength="100" class="form-control @error('status_santri') is-invalid @enderror">
        @error('status_santri')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="siswa-foto" class="form-label">Foto Siswa</label><input id="siswa-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('foto') is-invalid @enderror">
        <div class="form-text">JPG, PNG, atau WEBP; maksimal 2 MB. Foto lama tetap digunakan jika tidak memilih file baru.</div>
        @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
