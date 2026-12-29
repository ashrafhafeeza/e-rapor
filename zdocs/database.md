# Aturan Database e-Rapor

## 1. Tujuan dan Ruang Lingkup

Database e-Rapor digunakan untuk menyimpan akun pengguna, data sekolah, data guru dan siswa, struktur kelas, periode akademik, penugasan, penilaian, absensi, rapor, pengaturan rapor, dan log aktivitas.

Sistem menggunakan database relasional bersama untuk mendukung beberapa jenjang pendidikan. Akses data dibatasi berdasarkan kewenangan pengguna, sekolah, semester, penugasan, dan rombongan belajar yang relevan.

Dokumen ini mengacu pada rancangan 34 tabel e-Rapor yang telah ditetapkan. Nama tabel, kolom, tipe data, primary key, foreign key, index, dan constraint final wajib mengikuti migration aktif di repository.

## 2. Prinsip Umum Database

1. Setiap tabel utama menggunakan primary key `id`, sesuai rancangan.
2. Relasi antartabel menggunakan foreign key untuk menjaga integritas referensi.
3. Data akademik harus memiliki konteks sekolah, rombongan belajar, atau semester melalui relasi yang sesuai.
4. Validasi Laravel dan constraint database digunakan bersama untuk mencegah data yang tidak valid.
5. Data historis nilai, absensi, penugasan, dan rapor harus dipertahankan ketika periode akademik berganti.
6. Jangan menambahkan tabel, kolom, atau relasi baru tanpa kebutuhan yang jelas dan keputusan desain.
7. Jangan menganggap constraint sudah aktif hanya karena hubungan antartabel tercantum dalam dokumen.

## 3. Akun, Role, dan Jabatan

### 3.1 Tabel `users`

Tabel `users` menyimpan akun login seluruh pengguna.

Kolom yang tercantum dalam rancangan:
- `id`
- `nama`
- `username`
- `email`
- `password`
- `foto_profil`
- `status`
- `last_login`
- `created_at`
- `updated_at`

Aturan:
- `username` harus unik jika digunakan sebagai identitas login.
- Aturan unik dan nullable pada `email` mengikuti kebutuhan sistem dan migration aktif.
- `password` harus disimpan menggunakan hash Laravel.
- Akun nonaktif tidak boleh mengakses fitur yang dilindungi autentikasi.
- `last_login` diperbarui setelah login berhasil jika mekanismenya sudah diterapkan.
- Pendaftaran publik tidak termasuk dalam alur sistem yang dirancang. Akun dibuat oleh pihak berwenang.
- Pengelolaan akun Admin Jenjang menggunakan penugasan aktif pada `user_jenjang` sebagai batas data; akun baru yang dibuat dari panel tersebut ditautkan otomatis ke jenjang aktif yang sama.

Kolom `must_change_password` tidak tercantum dalam daftar schema di atas. Jika fitur wajib mengganti password saat login pertama masih digunakan, pastikan kolom tersebut benar-benar tersedia pada migration aktif.

### 3.2 Tabel `roles` dan `detail_role`

Tabel `roles` menyimpan daftar role, seperti Super Admin, Guru, dan Yayasan.

Tabel `detail_role` menghubungkan pengguna dengan role melalui `user_id` dan `role_id`.

Aturan:
- Satu pengguna dapat memiliki beberapa role melalui beberapa baris `detail_role`.
- Kombinasi `user_id` dan `role_id` sebaiknya tidak boleh duplikat.
- Role yang berstatus nonaktif tidak boleh digunakan untuk memberikan akses apabila aturan tersebut diterapkan.
- Definisi role dan permission tetap global. Admin Jenjang hanya menetapkan role bawaan yang diizinkan kepada akun yang tertaut ke jenjangnya; Admin tidak mengubah grants permission atau katalog role.
- Tidak perlu menambahkan `role_id` tunggal ke `users` karena rancangan menggunakan tabel penghubung `detail_role`.

Jika Spatie Laravel Permission akan digunakan, struktur `roles` dan `detail_role` harus diperiksa terlebih dahulu. Jangan langsung menjalankan migration bawaan Spatie karena struktur dan relasinya mungkin berbeda dari schema yang sudah ada.

### 3.3 Tabel `jabatan` dan `user_jabatan`

Tabel `jabatan` menyimpan daftar tanggung jawab operasional, seperti Guru Mata Pelajaran, Wali Kelas, Waka Kurikulum, dan Kepala Sekolah. Kolomnya mencakup `id`, `jenjang_id` (nullable untuk data master lama/global), `kode_jabatan` (varchar 20), `nama_jabatan`, `deskripsi` (nullable), serta timestamps. Kode jabatan unik dalam satu jenjang; CRUD Admin Jenjang otomatis menggunakan jenjang aktif yang ditugaskan.

Tabel `user_jabatan` menghubungkan pengguna dengan jabatan serta konteks penugasannya melalui:
- `user_id`
- `jabatan_id`
- `sekolah_id`
- `semester_id`
- `tanggal_mulai`
- `tanggal_selesai`
- `status`

Migration aktif menyediakan kolom di atas dengan `user_id`, `jabatan_id`, `sekolah_id`, dan `semester_id` sebagai foreign key. CRUD rombel membuat penugasan `user_jabatan` untuk Wali Kelas yang dipilih; pengelolaan penugasan guru mapel tetap menjadi tahap domain Assignment.

Aturan:
- Jabatan dan role merupakan konsep berbeda.
- Pengguna dapat mempunyai lebih dari satu jabatan jika memang ditugaskan.
- Jabatan harus sesuai dengan sekolah dan semester yang terkait.
- Status serta rentang tanggal penugasan harus diperiksa sebelum akses operasional diberikan.
- Profil Guru saat ini menyimpan sekolah utama pada `guru.sekolah_id`; penugasan per semester melalui `user_jabatan` tetap menjadi kebutuhan domain Assignment dan tidak disamakan dengan profil guru.

## 4. Sekolah dan Jenjang Pendidikan

### 4.1 Tabel `jenjang` dan `sekolah`

Tabel `jenjang` menyimpan `kode_jenjang` (unik), `nama_jenjang`, dan `deskripsi` (nullable). Kode jenjang dibatasi maksimal 20 karakter.

Tabel `sekolah` memiliki foreign key `jenjang_id` yang menghubungkannya dengan `jenjang`, serta data identitas/alamat, kontak, logo, dan status sekolah. Sekolah tidak dapat dihapus selama masih memiliki profil guru, siswa, tahun ajaran, rombel, atau penugasan.

Aturan:
- Setiap sekolah harus mengacu pada jenjang yang valid.
- Data sekolah disimpan dalam satu database bersama.
- Pengguna yang hanya berwenang pada satu sekolah tidak boleh mengakses data sekolah lain.
- Data guru, siswa, rombel, mata pelajaran, dan data akademik harus mengikuti lingkup sekolah atau jenjang sesuai relasi yang tersedia.
- NPSN, email, dan informasi lain hanya boleh diberi constraint unik apabila aturan bisnis dan kondisi data telah dipastikan.

### 4.2 Tabel `guru` dan `siswa`

Tabel `guru` menghubungkan data profil guru dengan akun melalui `user_id` unik, serta menyimpan sekolah utama melalui `sekolah_id`. Kolom profil meliputi NIP/NUPTK, nama dan gelar, identitas, kontak, foto, pendidikan, serta status kepegawaian.

Tabel `siswa` menyimpan identitas siswa, informasi orang tua atau wali, foto, serta status siswa. Tabel ini terhubung dengan sekolah melalui `sekolah_id`.

Aturan:
- Akun login guru dan data profil guru merupakan data yang berbeda.
- Satu akun hanya boleh memiliki satu profil guru; FK akun dan sekolah mencegah penghapusan data yang masih direferensikan.
- Data siswa harus berada pada lingkup sekolah yang sesuai.
- Operasi Admin Jenjang dibatasi pada sekolah-sekolah dengan `jenjang_id` yang ditugaskan melalui relasi aktif `user_jenjang`; pembatasan dilakukan pada query dan operasi server, bukan hanya menu.
- NIS dan NISN perlu divalidasi sesuai kebutuhan dan kebijakan sekolah.
- `status_santri` bersifat opsional sesuai rancangan.
- Perubahan data identitas tidak boleh merusak relasi siswa dengan riwayat akademiknya.

## 5. Tahun Ajaran dan Semester

Migration aktif menyediakan:
- `tahun_ajaran`: `sekolah_id`, `nama_tahun_ajaran`, `tanggal_mulai`, `tanggal_selesai`, dan `status`.
- `semester`: `tahun_ajaran_id`, `nama_semester`, `tanggal_mulai`, `tanggal_selesai`, dan `status`.

`semester` mengacu pada `tahun_ajaran` melalui `tahun_ajaran_id`; setiap tahun ajaran terkait ke satu sekolah.

Aturan:
- Tahun ajaran dan semester disimpan secara terpisah.
- Rentang tanggal semester harus sesuai dengan tahun ajaran terkait.
- Maksimal satu tahun ajaran aktif per sekolah. Aktivasi tahun ajaran dilakukan dalam transaksi yang mengunci sekolah dan menonaktifkan tahun ajaran sebelumnya beserta semester aktifnya.
- Maksimal satu semester aktif di dalam tahun ajaran aktif. Semester hanya dapat diaktifkan setelah tahun ajaran induknya aktif.
- Penugasan, mata pelajaran per rombel, dan absensi menggunakan konteks semester sesuai foreign key yang tersedia.
- Riwayat semester sebelumnya harus tetap dapat diakses oleh pihak berwenang.
- Perubahan semester aktif tidak boleh memindahkan atau menghapus data historis secara otomatis.
- Tahun ajaran aktif, semester aktif, dan periode yang sudah direferensikan tidak dapat dihapus.

## 6. Kelas, Rombel, dan Keanggotaan Siswa

### 6.1 Tabel `kelas`

Tabel `kelas` mengacu pada `jenjang` melalui `jenjang_id`.

Migration aktif menyediakan `id`, `jenjang_id`, `nama_kelas`, `tingkat`, `status`, dan timestamps. Pasangan `jenjang_id`/`tingkat` dan `jenjang_id`/`nama_kelas` unik. Tingkat standar yang disediakan adalah SD 1–6, SMP 7–9, serta SMA/SMK 10–12.

Aturan:
- Tingkat kelas harus sesuai dengan jenjangnya.
- Nama kelas harus unik dalam jenjangnya.
- Data kelas tidak boleh digunakan lintas jenjang tanpa validasi yang sesuai.

### 6.2 Tabel `rombel`

Migration aktif menyediakan tabel `rombel` dengan relasi ke:
- `sekolah_id`
- `kelas_id`
- `user_jabatan_id`
- `semester_id`

Tabel ini juga menyimpan `nama_rombel`, `kapasitas`, `status`, dan timestamps. Nama rombel unik dalam kombinasi sekolah, kelas, dan semester. Kolom `user_jabatan_id` tetap nullable untuk kompatibilitas data lama, tetapi CRUD rombel mewajibkan Wali Kelas dan membuat penugasan pada sekolah/semester yang sama. Kapasitas baru memakai nilai awal 36 dan tidak diedit dari form ini.

Aturan:
- Rombel harus sesuai dengan sekolah, kelas, dan semester terkait.
- Penugasan Wali Kelas harus mengarah ke profil guru aktif di sekolah yang sama; satu guru tidak boleh menjadi wali kelas pada dua rombel aktif di sekolah/semester yang sama.
- Pergantian atau penghapusan rombel menonaktifkan penugasan wali kelas lama, sehingga rekam penugasannya tetap tersimpan.
- Sekolah diturunkan dari tahun ajaran; semester harus berada pada tahun ajaran yang dipilih, dan kelas harus sesuai dengan jenjang sekolah.
- Konteks kelas/periode/nama rombel tidak dapat diubah dan rombel tidak dapat dihapus selama masih memiliki baris `mapel_rombel`. Modul turunan lain juga wajib menambahkan pemeriksaan sebelum konteks tersebut dikunci.
- Kelas yang masih dipakai rombel tidak dapat dihapus atau dipindahkan tingkat/jenjangnya.

### 6.3 Tabel `anggota_rombel`

Tabel `anggota_rombel` menghubungkan siswa dengan rombel melalui `rombel_id` dan `siswa_id`.

Aturan:
- Siswa hanya boleh dimasukkan ke rombel yang sesuai dengan sekolah dan periode akademiknya.
- Kombinasi `rombel_id` dan `siswa_id` unik; `status` menandai anggota aktif atau nonaktif.
- Siswa hanya dapat memiliki satu anggota rombel aktif dalam satu semester. Pemeriksaan ini dilakukan di service saat Waka menyimpan roster.
- Jumlah anggota aktif tidak boleh melebihi kapasitas rombel.
- Perubahan keanggotaan rombel tidak boleh menghapus nilai, absensi, dan rapor yang sudah terhubung melalui `anggota_rombel_id`.
- Perpindahan siswa harus mempertahankan riwayat akademik sebelumnya.

## 7. Mata Pelajaran dan Penugasan Guru

### 7.1 Tabel `kategori_mapel` dan `mapel`

Tabel `kategori_mapel` menyimpan kategori per jenjang melalui `jenjang_id`, dengan kolom `kode_kategori`, `nama_kategori`, `deskripsi`, dan `status`. Kode serta nama kategori unik dalam satu jenjang.

Tabel `mapel` menghubungkan mata pelajaran dengan `jenjang_id` dan `kategori_mapel_id`, serta menyimpan `kode_mapel`, `nama_mapel`, `deskripsi`, dan `status`. Kode serta nama mapel unik dalam satu jenjang; kategori yang dipilih wajib berasal dari jenjang yang sama.

Aturan:
- Kategori mapel dibatasi ke jenjang yang ditugaskan kepada Waka Kurikulum.
- Mata pelajaran harus sesuai dengan jenjang dan kategori yang terkait.
- Mata pelajaran yang tidak aktif tidak boleh digunakan untuk penugasan baru jika aturan tersebut diterapkan.
- Kode mata pelajaran perlu divalidasi sesuai kebijakan penamaan yang ditetapkan.

### 7.2 Tabel `penugasan_guru`

Tabel ini menghubungkan guru dengan sekolah dan semester melalui `guru_id`, `sekolah_id`, dan `semester_id`.

Implementasi menggunakan satu baris unik untuk kombinasi guru, sekolah, dan semester. Tanggal mulai serta selesai mengikuti periode semester; `status` menandai apakah masih ada penugasan mengajar aktif.

Aturan:
- Penugasan harus mengacu pada guru, sekolah, dan semester yang valid.
- Tanggal mulai, tanggal selesai, dan status harus sesuai dengan masa penugasan.
- Baris `penugasan_guru` dipertahankan sebagai riwayat guru per sekolah dan semester; penghapusan dilakukan pada relasi `mengajar`, bukan pada baris induk ini.

### 7.3 Tabel `mapel_rombel` dan `mengajar`

Tabel `mapel_rombel` menghubungkan mata pelajaran dengan rombel dan semester. Tabel ini menyimpan `nilai_kkm`, `status` relasi penugasan, dan `status_kkm` untuk status pengaturan KKM.

Tabel `mengajar` menghubungkan `penugasan_guru_id` dengan `mapel_rombel_id`.

Implementasi membuat kombinasi mata pelajaran, rombel, dan semester unik pada `mapel_rombel`, sedangkan kombinasi penugasan guru dan `mapel_rombel` unik pada `mengajar`. `nilai_kkm` dapat belum diisi saat penugasan dibuat; pengaturan KKM tetap menjadi alur terpisah.

Aturan:
- Kombinasi mata pelajaran, rombel, dan semester harus valid.
- Pengaturan KKM menggunakan pasangan mata pelajaran, rombel, dan semester yang unik pada `mapel_rombel`; status KKM tidak mengubah status relasi mengajar.
- Guru Mapel dapat mengubah KKM hanya melalui relasi `mengajar` miliknya. Nilai tersebut disimpan pada `mapel_rombel.nilai_kkm`, sehingga tetap menjadi nilai yang digunakan Waka untuk pasangan mapel/rombel/semester yang sama.
- Penugasan mengajar harus menghubungkan guru dengan mata pelajaran dan rombel yang memang menjadi kewenangannya.
- Guru tidak boleh memasukkan atau mengubah nilai di luar penugasan mengajarnya.
- Kombinasi `penugasan_guru_id` dan `mapel_rombel_id` perlu diperiksa untuk mencegah relasi mengajar yang duplikat.
- Penugasan mengajar dapat diubah atau dihapus selama belum dipakai oleh `nilai` atau `catatan_nilai`; jika sudah memiliki riwayat akademik, perubahan relasi dan penghapusan harus ditolak dan status dapat dinonaktifkan sebagai gantinya.
- Setelah relasi mengajar dihapus, baris induk `penugasan_guru` dan `mapel_rombel` tetap disimpan, dengan status mengikuti apakah masih memiliki relasi mengajar aktif.

## 8. KKM dan Komponen Penilaian

### 8.1 KKM

KKM per mata pelajaran, rombel, dan semester disimpan dalam `mapel_rombel.nilai_kkm`. Status pengaturannya disimpan terpisah pada `mapel_rombel.status_kkm`; kolom `mapel_rombel.status` tetap mengikuti relasi mengajar. Tabel `standar_kkm` tidak tercantum dalam daftar 34 tabel dan tidak digunakan untuk pengaturan KKM per rombel.

Aturan:
- Nilai KKM harus berada pada rentang 0–100 dengan maksimal dua angka desimal.
- KKM yang digunakan untuk validasi nilai harus berasal dari mata pelajaran dan rombel yang sedang dikelola.
- `status_kkm` hanya menerima `aktif` atau `nonaktif` dan tidak boleh mengubah status penugasan guru.
- Perubahan KKM tidak boleh mengubah nilai siswa secara otomatis.
- Jika nantinya dibutuhkan KKM standar per jenjang, perubahan struktur harus didokumentasikan dan disetujui terlebih dahulu.

### 8.2 Tabel `komponen_penilaian`

Tabel migration `komponen_penilaian` menyimpan `id`, `jenjang_id` (FK ke `jenjang`), `nama_komponen` (varchar 100), `bobot` (decimal 5,2), `keterangan` (nullable text), dan timestamps. Nama komponen unik per jenjang.

Aturan:
- Komponen penilaian harus sesuai dengan jenjang yang ditentukan.
- Bobot harus berada pada rentang 0–100 dengan maksimal dua angka desimal.
- Bobot seluruh komponen pada satu jenjang harus berjumlah tepat 100% sebelum nilai disimpan.
- Nilai akhir dihitung dengan rumus `Σ(nilai komponen × bobot / 100)` dan hanya ditampilkan setelah seluruh komponen memiliki nilai.
- Komponen yang sudah dipakai pada `detail_nilai` tidak boleh diubah atau dihapus agar nilai historis tidak berubah.
- CRUD konfigurasi komponen dan penyimpanan nilai siswa per komponen sudah tersedia.

### 8.3 Tabel `catatan_nilai`

Tabel ini memiliki relasi `mengajar_id` dan menyimpan `predikat`, `rentang_nilai`, serta `catatan`.

Aturan:
- Data catatan atau predikat harus mengacu pada konteks mengajar yang valid.
- Rentang nilai harus konsisten dan tidak saling bertentangan.
- Rumus atau aturan penentuan predikat harus ditetapkan di satu tempat agar hasilnya sama pada halaman nilai dan rapor.

**Pemeriksaan desain:** `catatan_nilai` merupakan rancangan konseptual dan belum tersedia pada schema aktif. Tabel aktif `nilai` tidak memiliki `catatan_nilai_id`; bila referensi rentang predikat per kegiatan mengajar dibutuhkan, relasi dan migration harus dirancang serta disetujui terlebih dahulu.

Predikat pada halaman Guru Mapel saat ini diturunkan dari nilai akhir, bukan disimpan sebagai kolom pada tabel `nilai`. Aturan predikat yang menjadi standar rapor masih perlu ditetapkan sebelum dipakai lintas domain.

## 9. Nilai dan Detail Nilai

### 9.1 Tabel `nilai`

Tabel `nilai` menyimpan relasi `mengajar_id` dan `anggota_rombel_id`, dengan satu baris unik untuk setiap pasangan.

Kolom `nilai_akhir` dan `predikat` tidak tercantum karena direncanakan dihitung dari data `detail_nilai`.

Aturan:
- Nilai hanya boleh dibuat untuk siswa yang menjadi anggota rombel terkait dan berada dalam lingkup mata pelajaran yang diajar.
- Relasi `mengajar_id` dan `anggota_rombel_id` harus diperiksa agar keduanya benar-benar merujuk pada rombel dan semester yang sama.
- Kombinasi `mengajar_id` dan `anggota_rombel_id` unik.
- Nilai akhir dihitung dari `detail_nilai` sesuai bobot komponen dan tidak disimpan pada tabel `nilai`.
- Saat ini guru hanya dapat mengubah nilai siswa yang masih berstatus anggota aktif; nilai siswa yang keluar dari rombel tetap terlihat sebagai riwayat baca-saja.

### 9.2 Tabel `detail_nilai`

Tabel ini menghubungkan `nilai_id` dengan `komponen_penilaian_id` dan menyimpan nilai komponen pada kolom `nilai`.

Aturan:
- Setiap detail nilai harus mengacu pada data induk nilai dan komponen penilaian yang valid.
- Nilai komponen harus divalidasi di server sesuai rentang yang ditetapkan.
- Kombinasi `nilai_id` dan `komponen_penilaian_id` memiliki unique constraint pada migration aktif.
- Penyimpanan nilai induk beserta seluruh detailnya harus menggunakan transaksi database agar tidak tersimpan sebagian.
- Rumus nilai akhir harus memperhitungkan bobot komponen sesuai aturan penilaian yang digunakan.

## 10. Absensi

Tabel `absensi` menyimpan rekap kehadiran dengan kolom:
- `anggota_rombel_id`
- `semester_id`
- `sakit`
- `izin`
- `alpa`
- `total_hadir`

Aturan:
- Rekap absensi harus terkait dengan siswa melalui `anggota_rombel_id` dan semester yang benar.
- Pastikan semester absensi sesuai dengan semester rombel tempat siswa terdaftar.
- Jumlah sakit, izin, alpa, dan total hadir harus divalidasi sebagai bilangan yang tidak negatif.
- Migration aktif menerapkan unique constraint pada kombinasi `anggota_rombel_id` dan `semester_id`, sehingga satu siswa memiliki paling banyak satu rekap absensi per semester.
- Jika rekap kehadiran dihitung dari data lain, tentukan sumber perhitungannya secara konsisten.
- Rancangan ini menyimpan rekap absensi, bukan rincian kehadiran harian. Jangan mengasumsikan adanya tabel absensi harian karena tabel tersebut tidak tercantum dalam daftar schema.

## 11. Ekstrakurikuler dan Prestasi

### 11.1 Tabel `ekstrakurikuler`

Tabel ini menyimpan `id`, `nama_ekstrakurikuler`, `pembina`, `deskripsi`, serta timestamps. Sesuai daftar tabel, katalog ini tidak memiliki `sekolah_id` dan digunakan bersama.

### 11.2 Tabel `nilai_ekstrakurikuler`

Tabel ini menyimpan `id`, `siswa_id`, `ekstrakurikuler_id`, `predikat`, `keterangan`, serta timestamps.

Aturan:
- Siswa dan kegiatan ekstrakurikuler harus valid.
- Wali Kelas hanya dapat mengelola nilai siswa aktif pada rombel aktif yang menjadi penugasannya.
- Predikat berupa teks sesuai schema; daftar nilai baku belum ditetapkan.
- Foreign key membatasi penghapusan siswa atau kegiatan yang masih mempunyai nilai.
- Tabel tidak memiliki `semester_id`; nilai melekat pada siswa dan ekstrakurikuler, bukan pada semester.

### 11.3 Tabel `prestasi`

Tabel ini menyimpan `id`, `siswa_id`, `nama_prestasi`, `tingkat`, `penyelenggara`, `tahun`, `keterangan`, serta timestamps.

Aturan:
- Prestasi harus terhubung dengan siswa yang valid.
- Wali Kelas hanya dapat mengelola prestasi siswa aktif pada rombel aktif yang menjadi penugasannya.
- Tahun divalidasi pada rentang 1901–2155 dan tingkat disimpan sebagai teks.
- Tabel tidak memiliki `semester_id`; pencatatan prestasi tidak dibatasi per semester.

## 12. Rapor dan Validasi

### 12.1 Tabel `rapor`

Tabel `rapor` menghubungkan rapor dengan siswa melalui `anggota_rombel_id`, serta menyimpan `tanggal_terbit` dan `status`.

Aturan:
- Rapor harus mengacu pada anggota rombel yang valid.
- Data nilai dan absensi yang ditampilkan harus sesuai dengan siswa dan periode akademik yang sama.
- Kombinasi `anggota_rombel_id` perlu diperiksa untuk memastikan apakah satu anggota rombel hanya boleh mempunyai satu rapor.
- Perubahan status rapor harus mengikuti alur kerja yang ditetapkan.
- Rapor yang telah divalidasi atau diterbitkan tidak boleh diubah tanpa prosedur yang jelas.

### 12.2 Tabel `detail_rapor`

Tabel ini menghubungkan `rapor_id` dengan `nilai_id`.

Aturan:
- Nilai yang dimasukkan ke dalam rapor harus benar-benar milik siswa dan konteks akademik yang sama dengan rapor.
- Kombinasi `rapor_id` dan `nilai_id` sebaiknya unik jika satu nilai hanya boleh ditampilkan satu kali dalam satu rapor.
- Data detail rapor harus konsisten dengan data nilai sumbernya.

### 12.3 Tabel `sikap` dan `catatan_wali_kelas`

Tabel `sikap` menyimpan informasi `spiritual` dan `sosial` yang terkait dengan `rapor_id`.

Tabel `catatan_wali_kelas` menyimpan `catatan` yang terkait dengan `rapor_id`.

Aturan:
- Sikap dan catatan wali kelas harus mengacu pada rapor yang valid.
- Data hanya boleh diubah oleh pengguna yang memiliki kewenangan sesuai rombel dan periode terkait.
- Jika setiap rapor hanya memiliki satu data sikap dan satu catatan wali kelas, `rapor_id` sebaiknya diberi unique constraint pada masing-masing tabel.
- Pastikan bentuk data sikap sesuai kebutuhan penilaian yang dipakai sistem.

### 12.4 Tabel `validasi_rapor`

Tabel ini menghubungkan rapor dengan pihak pemeriksa melalui `rapor_id` dan `user_jabatan_id`, serta menyimpan tanggal validasi, catatan revisi, dan status.

Aturan:
- Pemeriksa harus memiliki jabatan yang sesuai dengan tahap validasi.
- Status validasi harus mengikuti alur persetujuan yang ditetapkan.
- Riwayat validasi dan revisi harus dipertahankan jika dibutuhkan sebagai audit.
- Perubahan status harus dilakukan di server dan tidak cukup hanya dengan menyembunyikan tombol di tampilan.

## 13. Pengaturan Rapor dan Log Aktivitas

### 13.1 Tabel `pengaturan_rapor`

Tabel ini menyimpan satu pengaturan penerbitan rapor per sekolah melalui `sekolah_id` yang unik, termasuk `nama_kepala_sekolah`, `nip_kepala_sekolah`, `tempat_terbit`, `tanggal_terbit`, dan `logo_rapor`.

Aturan:
- Pengaturan harus terkait dengan sekolah yang benar.
- Perubahan hanya boleh dilakukan pengguna yang memiliki kewenangan pada jenjang sekolah tersebut.
- Logo rapor menerima JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB; penggantian logo tidak boleh menghapus file lama sebelum perubahan database berhasil.
- Perubahan pengaturan tidak boleh secara tidak sengaja mengubah pengaturan sekolah lain.
- Setiap sekolah hanya memiliki satu baris pengaturan rapor.

### 13.2 Tabel `log_aktivitas`

Tabel ini menyimpan `user_id`, aktivitas, alamat IP, user agent, dan waktu aktivitas.

Aturan:
- Log aktivitas digunakan untuk membantu audit tindakan penting.
- `user_id` harus merujuk pada pengguna yang valid apabila foreign key diterapkan.
- Hindari menyimpan password, token, atau informasi rahasia dalam log.
- Akses ke log harus dibatasi kepada pihak yang berwenang.
- Log yang digunakan untuk audit tidak boleh mudah diubah oleh pengguna biasa.

## 14. Transaksi, Foreign Key, dan Penghapusan Data

Gunakan transaksi database saat satu proses harus mengubah beberapa tabel secara bersamaan. Contohnya:
- Menyimpan data induk `nilai` dan beberapa baris `detail_nilai`.
- Membuat atau memperbarui rapor beserta detail yang diperlukan.
- Memproses perubahan data akademik yang melibatkan beberapa relasi.

Aturan:
- Foreign key harus mengacu pada primary key yang benar.
- Tentukan perilaku penghapusan berdasarkan kebutuhan relasi: `restrict`, `cascade`, `set null`, atau soft delete.
- Jangan menggunakan cascade delete untuk data yang dapat menghapus riwayat akademik penting tanpa pertimbangan.
- Jangan menghapus data historis hanya untuk membersihkan pilihan dropdown.
- Validasi Laravel dan constraint database harus saling melengkapi.
- Tambahkan index berdasarkan pola pencarian dan join yang benar-benar digunakan.

## 15. Keamanan dan Batasan Data

1. Semua operasi baca, tambah, ubah, dan hapus harus melalui pemeriksaan otorisasi di server.
2. Pengguna tidak boleh dipercaya hanya berdasarkan ID yang dikirim dari form atau URL.
3. Periksa kewenangan berdasarkan role, jabatan, sekolah, semester, penugasan mengajar, dan rombel sesuai kebutuhan proses.
4. Guru Mapel hanya boleh mengelola nilai pada penugasan yang menjadi tanggung jawabnya.
5. Wali Kelas hanya boleh mengelola data siswa dan proses rapor untuk rombel yang ditugaskan kepadanya.
6. Pengguna yang berwenang lintas sekolah tetap harus mengikuti kebijakan akses yang eksplisit.
7. Backup, ekspor data, dan informasi siswa harus dibatasi berdasarkan kewenangan.
8. Jangan menyimpan file `.env`, password, token, atau kredensial database di repository.

## 16. Backup dan Pemulihan

- Backup hanya boleh dijalankan oleh pengguna yang berwenang.
- File backup harus disimpan pada lokasi dengan akses terbatas.
- Proses pemulihan harus diuji secara berkala.
- Jangan menganggap backup otomatis sudah tersedia sebelum kode, konfigurasi, dan mekanismenya diverifikasi.
- Operasi backup dan restore tidak boleh mengungkapkan kredensial atau data sensitif kepada pengguna yang tidak berwenang.

## 17. Pedoman Perubahan Migration

Sebelum mengubah struktur database:

1. Periksa migration yang sudah ada dan status migration yang telah dijalankan.
2. Periksa model, relasi Eloquent, controller, service, validasi, dan query yang memakai tabel terkait.
3. Periksa tipe data, nullable, default, primary key, foreign key, index, unique constraint, dan perilaku penghapusan.
4. Pertimbangkan data lama dan jalur rollback.
5. Uji perubahan di lingkungan pengembangan.
6. Selaraskan implementasi dan dokumentasi setelah perubahan disetujui.
7. Jangan menjalankan `migrate:fresh` pada database yang berisi data penting.

## 18. Daftar Pemeriksaan Sebelum Dokumentasi Dinyatakan Final

Hal-hal berikut harus diverifikasi dengan migration dan kode repository:

- [ ] Seluruh 34 tabel dalam rancangan sudah dibandingkan dengan tabel yang benar-benar tersedia.
- [ ] Struktur `users`, termasuk keberadaan `must_change_password` jika fitur tersebut digunakan.
- [ ] Relasi `roles`, `detail_role`, serta kompatibilitasnya jika Spatie Laravel Permission digunakan.
- [ ] Foreign key dan aturan unik pada `guru`, `siswa`, `rombel`, dan `anggota_rombel`.
- [ ] Konsistensi `penugasan_guru`, `mapel_rombel`, dan `mengajar`.
- [ ] Rumus nilai akhir, bobot komponen, dan penentuan predikat.
- [ ] Konsistensi semester pada nilai, absensi, ekstrakurikuler, prestasi, dan rapor.
- [ ] Constraint unik yang diperlukan untuk mencegah data ganda.
- [ ] Perilaku penghapusan dan perlindungan data historis.
- [ ] Status implementasi validasi rapor, cetak PDF, tanda tangan QR, backup, dan restore.

## 19. Penutup

Dokumen ini menjadi pedoman aturan database e-Rapor berdasarkan rancangan 34 tabel yang telah ditetapkan. Implementasi akhir harus mengikuti migration aktif dan relasi yang benar-benar digunakan dalam repository. Perubahan schema harus dilakukan secara terencana agar integritas data, keamanan akses, serta riwayat akademik tetap terjaga.