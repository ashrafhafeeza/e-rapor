# Database Schema e-Rapor

## 1. Status dokumen

Dokumen ini memetakan tabel dan relasi yang diketahui dari rancangan e-Rapor. Ini bukan dump schema final. Nama kolom lengkap, tipe data, nullability, index, primary key, dan foreign key harus dikonfirmasi pada migration serta database aktif.

**Penting:** dokumen ini harus dibaca bersama migration dan schema database aktif. Tabel `komponen_penilaian`, `nilai`, dan `detail_nilai` tersedia pada schema aktif. Implementasi penilaian memakai tabel-tabel tersebut untuk menyimpan bobot komponen per jenjang dan skor siswa per penugasan.

## 2. Pengguna dan akses

| Tabel | Fungsi | Informasi yang diketahui |
|---|---|---|
| `users` | Akun pengguna | `nama`, `username`, `email`, `password`, `foto_profil`, `status`, `last_login`, timestamps; `must_change_password` ditambahkan melalui migration menurut rancangan autentikasi |
| `roles` | Master role akses | Detail kolom mengikuti migration |
| `detail_role` | Relasi pengguna-role | Memetakan user dengan role; nama FK dan constraint harus diperiksa |
| `jabatan` | Master jabatan operasional | `id`, `jenjang_id` (nullable untuk data global/lama), `kode_jabatan` (varchar 20), `nama_jabatan`, `deskripsi` (nullable), timestamps; kode unik per jenjang |
| `user_jabatan` | Relasi pengguna-jabatan | Rancangan penugasan per sekolah/semester; kolom final mengikuti migration domain Assignment |

`users` tidak memakai satu `role_id` sebagai satu-satunya representasi role. Role diberikan melalui `detail_role`; jabatan operasional dihubungkan melalui `user_jabatan`.

## 3. Sekolah dan periode akademik

| Tabel | Fungsi | Informasi yang diketahui |
|---|---|---|
| `jenjang` | Master jenjang pendidikan | `id`, `kode_jenjang` (unik, varchar 20), `nama_jenjang`, `deskripsi` (nullable), timestamps |
| `sekolah` | Data sekolah | `jenjang_id`, identitas, alamat, kontak, logo, dan status |
| `guru` | Profil guru | `user_id` unik, `sekolah_id`, NIP/NUPTK, identitas, kontak, foto, pendidikan, status kepegawaian |
| `siswa` | Profil siswa | `sekolah_id`, NIS/NISN, identitas, kontak, orang tua/wali, foto, status, dan `status_santri` opsional |
| `tahun_ajaran` | Master tahun ajaran | Kolom dan aturan status aktif mengikuti migration |
| `semester` | Semester akademik | Relasi ke tahun ajaran dan aturan aktif mengikuti migration |
| `kelas` | Master kelas | `jenjang_id`, `nama_kelas`, `tingkat`, `status`; nama dan tingkat unik pada jenjang |
| `rombel` | Rombongan belajar | Relasi kelas, wali kelas (`user_jabatan`), semester, dan sekolah; kapasitas awal 36 |
| `anggota_rombel` | Keanggotaan siswa pada rombel | Menjadi konteks siswa di rombel untuk data akademik terkait |
| `nilai` | Nilai per siswa dan penugasan mengajar | Pasangan `mengajar_id` dan `anggota_rombel_id` unik; nilai akhir tidak disimpan |
| `detail_nilai` | Nilai untuk setiap komponen | Relasi unik `nilai_id` dan `komponen_penilaian_id`; skor decimal(5,2) |

Migration Administration menyediakan tabel `sekolah`, `guru`, dan `siswa` beserta FK-nya. Profil guru menunjuk sekolah utama langsung lewat `guru.sekolah_id`; penugasan sekolah/semester guru tetap menjadi tanggung jawab domain Assignment.

## 4. Penugasan, KKM, dan Pengaturan Rapor

| Tabel | Fungsi | Informasi yang diketahui |
|---|---|---|
| `mapel_rombel` | Pengaturan mapel pada rombel dan semester | Menyimpan `nilai_kkm`, `status_kkm`, dan `status` relasi mengajar; pasangan mapel/rombel/semester unik |
| `pengaturan_rapor` | Identitas penerbitan rapor per sekolah | `sekolah_id` unik, nama/NIP kepala sekolah, tempat/tanggal terbit, dan logo rapor |
| `komponen_penilaian` | Komponen dan bobot penilaian per jenjang | `jenjang_id` FK, `nama_komponen` unik per jenjang, `bobot` decimal(5,2), dan `keterangan` nullable |

Pengaturan KKM per rombel menggunakan `mapel_rombel`; `standar_kkm` tidak termasuk schema aktif.

## 5. Data akademik

| Area | Kondisi schema aktif |
|---|---|
| Absensi | Belum termasuk tabel aktif yang diverifikasi dalam dokumentasi ini |
| Nilai | `nilai` menyimpan pasangan unik `mengajar_id` dan `anggota_rombel_id`; nilai akhir dihitung dari detail |
| Komponen penilaian | `komponen_penilaian` menyimpan bobot per jenjang; nama komponen unik dalam jenjang |
| Detail nilai | `detail_nilai` menghubungkan nilai induk dan komponen dengan skor decimal(5,2) |
| Sikap/catatan wali kelas | Belum termasuk tabel aktif yang diverifikasi dalam dokumentasi ini |
| Rapor dan validasi rapor | Struktur mengikuti migration aktif; verifikasi perubahan sebelum memakai rancangan konseptual |

Jangan membuat tabel berdasarkan nama perkiraan saja. Periksa migration dan model yang aktif terlebih dahulu.

## 6. Relasi konseptual

```mermaid
erDiagram
    JENJANG ||--o{ SEKOLAH : menaungi
    JENJANG ||--o{ JABATAN : membatasi
    SEKOLAH ||--o{ GURU : memiliki
    SEKOLAH ||--o{ SISWA : memiliki
    USERS ||--o| GURU : akun
    JENJANG ||--o{ KELAS : memiliki
    USERS ||--o{ DETAIL_ROLE : memiliki
    ROLES ||--o{ DETAIL_ROLE : diberikan
    USERS ||--o{ USER_JABATAN : menjalankan
    JABATAN ||--o{ USER_JABATAN : menetapkan
    SEKOLAH ||--o{ USER_JABATAN : lingkup
    TAHUN_AJARAN ||--o{ SEMESTER : memiliki
    KELAS ||--o{ ROMBEL : memiliki
    ROMBEL ||--o{ ANGGOTA_ROMBEL : berisi
    ROMBEL ||--o{ MAPEL_ROMBEL : memiliki_penugasan
```

Diagram bersifat konseptual; nama relasi dan kardinalitas final perlu disesuaikan dengan migration. Diagram ini belum menggambarkan seluruh tabel akademik aktif, termasuk `nilai` dan `detail_nilai`.

## 7. Prinsip relasi

- Gunakan primary key sesuai migration pada tiap tabel.
- Foreign key harus menggunakan tipe yang kompatibel dengan kolom target.
- Pivot perlu constraint unik bila satu kombinasi relasi tidak boleh duplikat.
- Konteks sekolah, semester, rombel, dan anggota rombel harus konsisten pada data akademik.
- Data historis harus tetap bisa dibaca setelah tahun ajaran atau semester berganti.
- Multi-jenjang dikelola melalui relasi jenjang/sekolah dan pembatasan akses; bukan otomatis memakai database terpisah untuk setiap jenjang.

## 8. Verifikasi schema

Periksa folder `database/migrations`, model Eloquent, `php artisan migrate:status`, dan database lokal. Bila dokumen berbeda dari migration aktif, catat schema aktual dan perbarui dokumen. Jangan mengubah database hanya untuk mencocokkan dokumentasi yang belum diverifikasi.
