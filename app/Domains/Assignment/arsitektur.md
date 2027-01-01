# Domain Assignment

Mengelola penugasan Guru Mapel, Wali Kelas, dan Kepala Sekolah berdasarkan sekolah, rombel, dan periode akademik.

## Batasan

- Guru Mapel disimpan melalui `penugasan_guru`, `mapel_rombel`, dan `mengajar`. Penugasan guru berlaku pada sekolah dan semester; relasi mengajar menentukan mata pelajaran dan rombelnya.
- Wali Kelas disimpan melalui `user_jabatan` yang direlasikan dari `rombel.user_jabatan_id`. Pergantian wali kelas menonaktifkan penugasan sebelumnya.
- Kepala Sekolah disimpan pada `user_jabatan` untuk sekolah dan semester terkait. Penugasan hanya menerima akun aktif ber-role `Kepsek` dengan profil guru di sekolah tersebut; pergantian menonaktifkan penugasan aktif sebelumnya dan tidak menghapus riwayat.
- Penugasan Kepala Sekolah mensyaratkan master jabatan bernama persis `Kepala Sekolah` pada jenjang sekolah. Scope sekolah mengikuti `JenjangAccessService`, dan semester harus berasal dari sekolah yang dipilih.
- Tahun ajaran, semester, rombel, guru, mata pelajaran, sekolah, dan jenjang harus saling sesuai. Akses dibatasi oleh permission `assignments.manage` dan jenjang yang ditugaskan.
- Status penugasan Guru Mapel disimpan pada `mengajar`; status `penugasan_guru` dan `mapel_rombel` mengikuti apakah masih ada relasi mengajar aktif.
- Nilai KKM dan `status_kkm` disimpan pada `mapel_rombel`; status KKM terpisah dari status relasi mengajar.
- Relasi `mengajar` dapat diubah atau dihapus jika belum dipakai oleh nilai atau catatan akademik. Jika riwayat sudah ada, perubahan relasi dan penghapusan ditolak; penugasan dapat dinonaktifkan sebagai gantinya. Baris induk tetap dipertahankan.
- Dashboard Wali Kelas berada pada `resources/views/Assignment/wali-kelas/` dan menampilkan konteks tahun ajaran/semester, ringkasan jumlah rombel serta siswa aktif, dan menu sesuai rancangan. Periode dan akses rombel Wali Kelas dibatasi berdasarkan penugasan `user_jabatan` aktif yang cocok dengan sekolah serta semester aktif. Rekap nilai dan verifikasi kelengkapan tersedia sebagai halaman baca; input rekap absensi, ekstrakurikuler, prestasi, sikap, dan catatan tersedia untuk siswa aktif sesuai scope tugas. Menu Manual Rapor menampilkan kesiapan persetujuan per siswa dan hanya membuka cetak setelah Validasi Awal Wakakur serta persetujuan Kepala Sekolah masih berlaku; Generate e-Rapor tetap nonaktif.

## Struktur

`Controller/PenugasanGuruController.php`, `Controller/WaliKelasController.php`, dan `Controller/KepalaSekolahController.php` menangani halaman dan aksi penugasan. Aturan bisnis berada di `Services/PenugasanGuruService.php`, `Services/WaliKelasService.php`, dan `Services/KepalaSekolahService.php`; scope rombel Wali Kelas digunakan oleh ringkasan dashboard serta halaman penilaian. Route web didaftarkan eksplisit dari `routes/web.php`. View disimpan pada `resources/views/Assignment/`.