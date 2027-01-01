# Domain Administration

Mengelola data master sekolah dan referensi akademik, seperti jenjang, sekolah, guru, siswa, tahun ajaran, semester, kelas, rombel, dan mata pelajaran.

Dashboard IT Support, Yayasan, Admin Jenjang, dan Waka Kurikulum tersedia pada domain ini. Dashboard Yayasan menyajikan statistik agregat lintas sekolah serta tautan baca ke daftar sekolah, guru, dan siswa; pemantauan nilai dan e-Rapor dihitung dari sumber data aktif tanpa membuka route khusus Guru Mapel atau Kepala Sekolah. Dashboard Admin Jenjang membatasi data melalui penugasan aktif `user_jenjang`; statistik hanya dihitung dari sumber yang tersedia dan dalam jenjang tersebut. CRUD sekolah, guru, siswa, tahun ajaran, semester, kelas, dan rombel tersedia sesuai permission serta lingkup jenjang; fitur referensi akademik lain masih bertahap.

## Batasan

- Data master mengikuti model, relasi, dan migration yang aktif.
- Model yang khusus Administration berada di `Models/`; model lintas-domain tetap berada di `app/Models`.
- Penugasan pengguna ke jenjang memakai tabel `user_jenjang`. Sesuai skema sumber, `user_id` unik sehingga satu pengguna hanya memiliki satu jenjang; akses Admin Jenjang harus dibatasi melalui penugasan ini.
- Jabatan adalah master tanggung jawab operasional, terpisah dari role dan permission. Penugasan jabatan kepada pengguna beserta lingkup sekolah/periode bukan bagian dari CRUD master ini.
- Data periode, rombel, kategori mapel, dan mata pelajaran Waka Kurikulum dibatasi pada jenjang aktif yang ditugaskan melalui `user_jenjang`.
- Tahun ajaran dan semester mengikuti sekolah; maksimal satu tahun ajaran aktif per sekolah dan maksimal satu semester aktif pada tahun ajaran aktif.
- Tingkat kelas mengikuti kode jenjang: SD 1–6, SMP 7–9, SMA/SMK 10–12. Nama kelas dan tingkatnya unik pada jenjang yang ditugaskan.
- Rombel baru memilih kelas, tahun ajaran, semester, dan wali kelas. Sekolah diturunkan dari tahun ajaran; semester harus berada dalam tahun tersebut, kelas harus sesuai dengan jenjang sekolah, dan wali kelas harus guru aktif pada sekolah yang sama. Rombel lama tanpa penugasan Wali Kelas tetap dapat diedit tanpa membuat penugasan palsu.
- Pemilihan wali kelas membuat penugasan `user_jabatan` untuk sekolah dan semester rombel. Satu wali kelas tidak boleh ditugaskan ke dua rombel aktif pada semester yang sama; pergantian atau penghapusan rombel menonaktifkan penugasan sebelumnya.
- Konteks kelas/periode/nama rombel tidak dapat diubah dan rombel tidak dapat dihapus setelah memiliki penugasan mata pelajaran di `mapel_rombel`. Data turunan lain tetap harus menjadi pemeriksaan sebelum modul terkait mengizinkan perubahan.
- Kapasitas rombel tetap disimpan dengan nilai awal 36 siswa, tetapi tidak ditampilkan pada form CRUD.
- Penghapusan data periode dan referensi ditolak ketika masih aktif atau telah digunakan oleh data turunan.
- Kategori mapel dimiliki satu jenjang; mata pelajaran mengacu pada kategori dari jenjang yang sama. Kategori tidak dapat dihapus selama masih digunakan, dan mata pelajaran yang sudah ditugaskan tidak dapat dihapus atau dipindahkan kategorinya.
- Lingkup sekolah dan periode harus diterapkan pada query serta otorisasi.
- Domain ini tidak mengambil alih akun login atau penugasan akademik. Domain ini mengelola relasi lingkup pengguna ke satu jenjang melalui `user_jenjang`.

## Struktur

`Models/Jabatan.php`, `Controller/JabatanController.php`, dan `Services/JabatanService.php` menangani CRUD master jabatan (`kode_jabatan`, `nama_jabatan`, `deskripsi`). Periode dikelola oleh `TahunAjaranController`/`TahunAjaranService` dan `SemesterController`/`SemesterService`; struktur kelas dan rombel dikelola oleh `KelasController`/`KelasService` serta `RombelController`/`RombelService`. Kategori mapel dan mata pelajaran dikelola oleh `KategoriMapelController`/`KategoriMapelService` serta `MapelController`/`MapelService`, dengan kategori dan mapel dibatasi pada jenjang aktif Waka Kurikulum. `JenjangAccessService` membatasi akses Admin Jenjang dan Waka Kurikulum melalui jenjang aktif. CRUD Rombel menetapkan Wali Kelas melalui `user_jabatan`; pengelolaan penugasan Guru Mapel tetap menjadi tahap berikutnya. Dashboard Admin Jenjang hanya melihat jenjang dengan penugasan aktifnya, sedangkan dashboard Yayasan menghitung statistik lintas sekolah berdasarkan permission baca yang dimiliki role tersebut. Dashboard IT Support, Yayasan, dan Admin Jenjang ditangani oleh `Controller/DashboardController.php` serta `Services/DashboardService.php`. Route dashboard dan CRUD tetap dilindungi permission; `Routes/web.php` didaftarkan secara eksplisit dari `routes/web.php`, sedangkan `Routes/api.php` tetap berupa kerangka.