<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="guru-user-id" class="form-label">Akun Guru <span class="text-danger">*</span></label>
        <select id="guru-user-id" name="user_id" required class="form-select @error('user_id') is-invalid @enderror">
            <option value="">Pilih akun aktif</option>
            @foreach ($users as $account)
                <option value="{{ $account->id }}" data-guru-profile-id="{{ $account->guru?->id }}">{{ $account->nama }} ({{ $account->username }})</option>
            @endforeach
        </select>
        @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Akun harus memiliki role Guru Mapel, Wali Kelas, Waka Kurikulum, atau Kepsek.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="guru-sekolah-id" class="form-label">Sekolah <span class="text-danger">*</span></label>
        <select id="guru-sekolah-id" name="sekolah_id" required class="form-select @error('sekolah_id') is-invalid @enderror">
            <option value="">Pilih sekolah</option>
            @foreach ($schools as $school)<option value="{{ $school->id }}">{{ $school->nama_sekolah }}</option>@endforeach
        </select>
        @error('sekolah_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-nip" class="form-label">NIP</label><input id="guru-nip" name="nip" type="text" maxlength="255" class="form-control @error('nip') is-invalid @enderror">
        @error('nip')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-nuptk" class="form-label">NUPTK</label><input id="guru-nuptk" name="nuptk" type="text" maxlength="255" class="form-control @error('nuptk') is-invalid @enderror">
        @error('nuptk')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-nama" class="form-label">Nama <span class="text-danger">*</span></label><input id="guru-nama" name="nama" type="text" maxlength="255" required class="form-control @error('nama') is-invalid @enderror">
        @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="guru-gelar-depan" class="form-label">Gelar Depan</label><input id="guru-gelar-depan" name="gelar_depan" type="text" maxlength="100" class="form-control @error('gelar_depan') is-invalid @enderror">
        @error('gelar_depan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="guru-gelar-belakang" class="form-label">Gelar Belakang</label><input id="guru-gelar-belakang" name="gelar_belakang" type="text" maxlength="100" class="form-control @error('gelar_belakang') is-invalid @enderror">
        @error('gelar_belakang')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-jenis-kelamin" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="guru-jenis-kelamin" name="jenis_kelamin" required class="form-select @error('jenis_kelamin') is-invalid @enderror"><option value="">Pilih</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select>
        @error('jenis_kelamin')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-tempat-lahir" class="form-label">Tempat Lahir</label><input id="guru-tempat-lahir" name="tempat_lahir" type="text" maxlength="255" class="form-control @error('tempat_lahir') is-invalid @enderror">
        @error('tempat_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-tanggal-lahir" class="form-label">Tanggal Lahir</label><input id="guru-tanggal-lahir" name="tanggal_lahir" type="date" class="form-control @error('tanggal_lahir') is-invalid @enderror">
        @error('tanggal_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-agama" class="form-label">Agama</label><input id="guru-agama" name="agama" type="text" maxlength="100" class="form-control @error('agama') is-invalid @enderror">
        @error('agama')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-no-hp" class="form-label">No. HP</label><input id="guru-no-hp" name="no_hp" type="text" maxlength="30" class="form-control @error('no_hp') is-invalid @enderror">
        @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="guru-email" class="form-label">Email</label><input id="guru-email" name="email" type="email" maxlength="255" class="form-control @error('email') is-invalid @enderror">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="guru-alamat" class="form-label">Alamat</label><textarea id="guru-alamat" name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror"></textarea>
        @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="guru-pendidikan-terakhir" class="form-label">Pendidikan Terakhir</label><input id="guru-pendidikan-terakhir" name="pendidikan_terakhir" type="text" maxlength="255" class="form-control @error('pendidikan_terakhir') is-invalid @enderror">
        @error('pendidikan_terakhir')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="guru-status-kepegawaian" class="form-label">Status Kepegawaian</label><input id="guru-status-kepegawaian" name="status_kepegawaian" type="text" maxlength="100" class="form-control @error('status_kepegawaian') is-invalid @enderror">
        @error('status_kepegawaian')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="guru-foto" class="form-label">Foto Guru</label><input id="guru-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('foto') is-invalid @enderror">
        <div class="form-text">JPG, PNG, atau WEBP; maksimal 2 MB. Foto lama tetap digunakan jika tidak memilih file baru.</div>
        @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
