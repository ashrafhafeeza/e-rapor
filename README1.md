# Sistem Informasi e-Rapor Kurikulum Merdeka

Sistem informasi e-Rapor berbasis web untuk mendukung pengelolaan data akademik dan penyusunan rapor peserta didik pada sekolah yang menggunakan Kurikulum Merdeka. Sistem dirancang fleksibel untuk beberapa jenjang pendidikan melalui satu aplikasi dan database relasional, dengan data dibatasi berdasarkan sekolah, jenjang, tahun ajaran, semester, kelas/rombel, dan penugasan pengguna.

> **Catatan:** Dokumentasi ini mengikuti rancangan e-Rapor yang telah dibahas. Nama kolom dan tabel yang belum dipastikan harus diverifikasi terhadap migration dan database aktif sebelum dijadikan acuan implementasi.

## Ruang lingkup

- Pengelolaan akun, role, dan jabatan pengguna.
- Pengelolaan jenjang, sekolah, guru, dan siswa.
- Pengelolaan tahun ajaran, semester, kelas, rombel, dan mata pelajaran.
- Penugasan Guru Mapel dan Wali Kelas.
- Pengelolaan KKM.
- Input nilai, absensi, sikap/catatan wali kelas, pemeriksaan, dan pencetakan rapor sesuai fitur yang diimplementasikan.
- Pengaturan akses sesuai role, jabatan, sekolah, semester, dan penugasan.

Kurikulum selain Kurikulum Merdeka dan kebutuhan di luar cakupan yang disepakati tidak otomatis termasuk ruang lingkup. Finance merupakan kemungkinan domain masa depan, bukan fitur aktif yang harus dibuat sekarang.

## Otorisasi dan struktur kode

Rancangan revisi menggunakan **Spatie Laravel Permission** untuk mengelola role dan permission. Form CRUD Role menyediakan checklist permission yang menjelaskan tindakan yang boleh dilakukan. Permission sebaiknya menggunakan nama stabil seperti `users.view`, `users.create`, `roles.update`, atau `students.delete`, bukan mengandalkan URL mentah sebagai izin. Route menggunakan middleware permission yang sesuai.

Logika bisnis ditempatkan pada **Services** agar controller tetap tipis. Domain DDD memisahkan tanggung jawab bisnis, tetapi tidak otomatis menggantikan middleware/policy sebagai pemeriksaan keamanan.

Sebelum memasang package, cek versi Laravel/PHP dan kompatibilitas versi package. Karena proyek sebelumnya memiliki tabel custom `roles` dan pivot `detail_role`, lakukan audit dan rencana migrasi sebelum menjalankan migration Spatie; jangan langsung menghapus atau menimpa data role yang sudah ada.

## Teknologi

- PHP dan Laravel.
- Blade untuk antarmuka web.
- Bootstrap 5 dan Font Awesome pada halaman yang menggunakannya.
- Database relasional melalui konfigurasi Laravel pada `.env`.
- Git untuk version control.

Versi tepat framework, PHP, dan paket tambahan mengikuti `composer.json`, `composer.lock`, dan lingkungan proyek yang aktif.

## Struktur dokumentasi

```text
e-rapor/
├── README.md
└── docs/
    ├── arsitektur.md
    ├── dsg.md
    ├── schema.md
    └── database.md
```

- [`docs/arsitektur.md`](docs/arsitektur.md): arsitektur aplikasi dan pembagian domain.
- [`docs/dsg.md`](docs/dsg.md): pedoman UI/UX dan navigasi tiap role/jabatan.
- [`docs/schema.md`](docs/schema.md): entitas dan relasi database berdasarkan rancangan.
- [`docs/database.md`](docs/database.md): aturan bisnis, integritas data, dan pedoman migration.

## Instalasi lokal

1. Pastikan PHP dan Composer memenuhi kebutuhan `composer.json`.
2. Jalankan `composer install`.
3. Salin `.env.example` menjadi `.env`, lalu atur koneksi database lokal.
4. Jalankan `php artisan key:generate`.
5. Buat database kosong sesuai konfigurasi `.env`.
6. Periksa migration terlebih dahulu, lalu jalankan `php artisan migrate`.
7. Jika proyek memakai Vite, jalankan `npm install` dan `npm run dev`.
8. Jalankan `php artisan serve`.

Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data penting karena perintah tersebut menghapus tabel sebelum membangunnya kembali.

## Autentikasi dan akses

- Aplikasi tidak menyediakan pendaftaran mandiri pada alur yang dirancang; akun dibuat oleh pihak yang berwenang.
- Login menggunakan username dan password sesuai implementasi autentikasi aktif.
- Akun yang ditandai `must_change_password` harus mengganti password sebelum masuk ke alur dashboard.
- Role, jabatan, dan lingkup penugasan merupakan konsep berbeda.
- Pemeriksaan izin harus dilakukan di backend, bukan hanya dengan menyembunyikan menu.

## Prinsip pemeliharaan

Sebelum mengubah fitur, periksa migration, model, route, middleware, controller, dan Blade terkait. Pertahankan fitur yang sudah berfungsi kecuali perubahan memang diminta. Jika implementasi berubah, perbarui dokumentasi agar tetap sesuai dengan kode aktual.
