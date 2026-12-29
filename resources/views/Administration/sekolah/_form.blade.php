<div class="row g-3">
    <div class="col-12 col-md-8">
        <label for="school-nama-sekolah" class="form-label">Nama Sekolah <span class="text-danger">*</span></label>
        <input id="school-nama-sekolah" name="nama_sekolah" type="text" maxlength="255" required class="form-control @error('nama_sekolah') is-invalid @enderror">
        @error('nama_sekolah')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="school-npsn" class="form-label">NPSN</label>
        <input id="school-npsn" name="npsn" type="text" maxlength="255" class="form-control @error('npsn') is-invalid @enderror">
        @error('npsn')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="school-alamat" class="form-label">Alamat</label>
        <textarea id="school-alamat" name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror"></textarea>
        @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @foreach (['kelurahan' => 'Kelurahan', 'kecamatan' => 'Kecamatan', 'kabupaten' => 'Kabupaten', 'kota' => 'Kota', 'provinsi' => 'Provinsi'] as $field => $label)
        <div class="col-12 col-md-6">
            <label for="school-{{ $field }}" class="form-label">{{ $label }}</label>
            <input id="school-{{ $field }}" name="{{ $field }}" type="text" maxlength="255" class="form-control @error($field) is-invalid @enderror">
            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endforeach
    <div class="col-12 col-md-4">
        <label for="school-kode-pos" class="form-label">Kode Pos</label>
        <input id="school-kode-pos" name="kode_pos" type="text" maxlength="20" class="form-control @error('kode_pos') is-invalid @enderror">
        @error('kode_pos')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="school-telepon" class="form-label">Telepon</label>
        <input id="school-telepon" name="telepon" type="text" maxlength="30" class="form-control @error('telepon') is-invalid @enderror">
        @error('telepon')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="school-email" class="form-label">Email</label>
        <input id="school-email" name="email" type="email" maxlength="255" class="form-control @error('email') is-invalid @enderror">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-8">
        <label for="school-website" class="form-label">Website</label>
        <input id="school-website" name="website" type="text" maxlength="255" class="form-control @error('website') is-invalid @enderror">
        @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="school-status" class="form-label">Status <span class="text-danger">*</span></label>
        <select id="school-status" name="status" required class="form-select @error('status') is-invalid @enderror">
            <option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option>
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="school-logo" class="form-label">Logo Sekolah</label>
        <input id="school-logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('logo') is-invalid @enderror">
        <div class="form-text">JPG, PNG, atau WEBP; maksimal 2 MB. Logo lama tetap digunakan jika tidak memilih file baru.</div>
        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
