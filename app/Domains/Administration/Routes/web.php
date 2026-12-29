<?php

use App\Domains\Administration\Controller\AnggotaRombelController;
use App\Domains\Administration\Controller\DashboardController;
use App\Domains\Administration\Controller\GuruController;
use App\Domains\Administration\Controller\JabatanController;
use App\Domains\Administration\Controller\JenjangController;
use App\Domains\Administration\Controller\KategoriMapelController;
use App\Domains\Administration\Controller\KelasController;
use App\Domains\Administration\Controller\MapelController;
use App\Domains\Administration\Controller\RombelController;
use App\Domains\Administration\Controller\SekolahController;
use App\Domains\Administration\Controller\SemesterController;
use App\Domains\Administration\Controller\SiswaController;
use App\Domains\Administration\Controller\TahunAjaranController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', DashboardController::class)
    ->middleware('can:dashboard.view')
    ->name('dashboard');

Route::get('/it-support/jabatan', [JabatanController::class, 'index'])
    ->middleware('can:positions.view')
    ->name('jabatan.index');

Route::post('/it-support/jabatan', [JabatanController::class, 'store'])
    ->middleware(['can:positions.view', 'can:positions.create'])
    ->name('jabatan.store');

Route::put('/it-support/jabatan/{jabatan}', [JabatanController::class, 'update'])
    ->middleware(['can:positions.view', 'can:positions.update'])
    ->name('jabatan.update');

Route::delete('/it-support/jabatan/{jabatan}', [JabatanController::class, 'destroy'])
    ->middleware(['can:positions.view', 'can:positions.delete'])
    ->name('jabatan.destroy');

Route::get('/it-support/sekolah', [SekolahController::class, 'index'])
    ->middleware('can:schools.view')
    ->name('sekolah.index');

Route::post('/it-support/sekolah', [SekolahController::class, 'store'])
    ->middleware(['can:schools.view', 'can:schools.create'])
    ->name('sekolah.store');

Route::put('/it-support/sekolah/{sekolah}', [SekolahController::class, 'update'])
    ->middleware(['can:schools.view', 'can:schools.update'])
    ->name('sekolah.update');

Route::delete('/it-support/sekolah/{sekolah}', [SekolahController::class, 'destroy'])
    ->middleware(['can:schools.view', 'can:schools.delete'])
    ->name('sekolah.destroy');

Route::get('/it-support/guru', [GuruController::class, 'index'])
    ->middleware('can:teachers.view')
    ->name('guru.index');

Route::post('/it-support/guru', [GuruController::class, 'store'])
    ->middleware(['can:teachers.view', 'can:teachers.create'])
    ->name('guru.store');

Route::put('/it-support/guru/{guru}', [GuruController::class, 'update'])
    ->middleware(['can:teachers.view', 'can:teachers.update'])
    ->name('guru.update');

Route::delete('/it-support/guru/{guru}', [GuruController::class, 'destroy'])
    ->middleware(['can:teachers.view', 'can:teachers.delete'])
    ->name('guru.destroy');

Route::get('/it-support/siswa', [SiswaController::class, 'index'])
    ->middleware('can:students.view')
    ->name('siswa.index');

Route::post('/it-support/siswa', [SiswaController::class, 'store'])
    ->middleware(['can:students.view', 'can:students.create'])
    ->name('siswa.store');

Route::put('/it-support/siswa/{siswa}', [SiswaController::class, 'update'])
    ->middleware(['can:students.view', 'can:students.update'])
    ->name('siswa.update');

Route::delete('/it-support/siswa/{siswa}', [SiswaController::class, 'destroy'])
    ->middleware(['can:students.view', 'can:students.delete'])
    ->name('siswa.destroy');

Route::get('/it-support/jenjang', [JenjangController::class, 'index'])
    ->middleware('can:levels.view')
    ->name('jenjang.index');

Route::post('/it-support/jenjang', [JenjangController::class, 'store'])
    ->middleware(['can:levels.view', 'can:levels.create'])
    ->name('jenjang.store');

Route::put('/it-support/jenjang/{jenjang}', [JenjangController::class, 'update'])
    ->middleware(['can:levels.view', 'can:levels.update'])
    ->name('jenjang.update');

Route::delete('/it-support/jenjang/{jenjang}', [JenjangController::class, 'destroy'])
    ->middleware(['can:levels.view', 'can:levels.delete'])
    ->name('jenjang.destroy');

Route::get('/waka/tahun-ajaran', [TahunAjaranController::class, 'index'])
    ->middleware('can:academic-years.manage')
    ->name('tahun-ajaran.index');

Route::post('/waka/tahun-ajaran', [TahunAjaranController::class, 'store'])
    ->middleware('can:academic-years.manage')
    ->name('tahun-ajaran.store');

Route::put('/waka/tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'update'])
    ->middleware('can:academic-years.manage')
    ->name('tahun-ajaran.update');

Route::post('/waka/tahun-ajaran/{tahunAjaran}/activate', [TahunAjaranController::class, 'activate'])
    ->middleware('can:academic-years.manage')
    ->name('tahun-ajaran.activate');

Route::delete('/waka/tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'destroy'])
    ->middleware('can:academic-years.manage')
    ->name('tahun-ajaran.destroy');

Route::get('/waka/semester', [SemesterController::class, 'index'])
    ->middleware('can:semesters.manage')
    ->name('semester.index');

Route::post('/waka/semester', [SemesterController::class, 'store'])
    ->middleware('can:semesters.manage')
    ->name('semester.store');

Route::put('/waka/semester/{semester}', [SemesterController::class, 'update'])
    ->middleware('can:semesters.manage')
    ->name('semester.update');

Route::post('/waka/semester/{semester}/activate', [SemesterController::class, 'activate'])
    ->middleware('can:semesters.manage')
    ->name('semester.activate');

Route::delete('/waka/semester/{semester}', [SemesterController::class, 'destroy'])
    ->middleware('can:semesters.manage')
    ->name('semester.destroy');

Route::get('/waka/kelas', [KelasController::class, 'index'])
    ->middleware('can:classes.manage')
    ->name('kelas.index');

Route::post('/waka/kelas', [KelasController::class, 'store'])
    ->middleware('can:classes.manage')
    ->name('kelas.store');

Route::put('/waka/kelas/{kelas}', [KelasController::class, 'update'])
    ->middleware('can:classes.manage')
    ->name('kelas.update');

Route::delete('/waka/kelas/{kelas}', [KelasController::class, 'destroy'])
    ->middleware('can:classes.manage')
    ->name('kelas.destroy');

Route::get('/waka/rombel', [RombelController::class, 'index'])
    ->middleware('can:rombels.manage')
    ->name('rombel.index');

Route::post('/waka/rombel', [RombelController::class, 'store'])
    ->middleware('can:rombels.manage')
    ->name('rombel.store');

Route::put('/waka/rombel/{rombel}', [RombelController::class, 'update'])
    ->middleware('can:rombels.manage')
    ->name('rombel.update');

Route::delete('/waka/rombel/{rombel}', [RombelController::class, 'destroy'])
    ->middleware('can:rombels.manage')
    ->name('rombel.destroy');

Route::get('/waka/rombel/{rombel}/anggota', [AnggotaRombelController::class, 'index'])
    ->middleware('can:rombels.manage')
    ->name('rombel.anggota.index');

Route::put('/waka/rombel/{rombel}/anggota', [AnggotaRombelController::class, 'update'])
    ->middleware('can:rombels.manage')
    ->name('rombel.anggota.update');

Route::get('/waka/kategori-mapel', [KategoriMapelController::class, 'index'])
    ->middleware('can:subject-categories.manage')
    ->name('kategori-mapel.index');

Route::post('/waka/kategori-mapel', [KategoriMapelController::class, 'store'])
    ->middleware('can:subject-categories.manage')
    ->name('kategori-mapel.store');

Route::put('/waka/kategori-mapel/{kategoriMapel}', [KategoriMapelController::class, 'update'])
    ->middleware('can:subject-categories.manage')
    ->name('kategori-mapel.update');

Route::delete('/waka/kategori-mapel/{kategoriMapel}', [KategoriMapelController::class, 'destroy'])
    ->middleware('can:subject-categories.manage')
    ->name('kategori-mapel.destroy');

Route::get('/waka/mapel', [MapelController::class, 'index'])
    ->middleware('can:subjects.manage')
    ->name('mapel.index');

Route::post('/waka/mapel', [MapelController::class, 'store'])
    ->middleware('can:subjects.manage')
    ->name('mapel.store');

Route::put('/waka/mapel/{mapel}', [MapelController::class, 'update'])
    ->middleware('can:subjects.manage')
    ->name('mapel.update');

Route::delete('/waka/mapel/{mapel}', [MapelController::class, 'destroy'])
    ->middleware('can:subjects.manage')
    ->name('mapel.destroy');
