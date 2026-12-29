# Domain ReportCard

Mengelola data pendukung rapor, identitas sekolah pada penerbitan, serta data akademik siswa yang menjadi tanggung jawab Wali Kelas.

## Batasan

- Data nilai, kehadiran, catatan, siswa, dan periode harus berasal dari konteks akademik yang sama.
- Pengaturan penerbitan rapor disimpan satu baris per sekolah pada `pengaturan_rapor`, dibatasi oleh jenjang yang ditugaskan, dan mendukung penggantian logo secara aman.
- Nilai ekstrakurikuler dan prestasi Wali Kelas hanya dapat ditulis untuk siswa aktif pada rombel aktif yang ditugaskan di periode aktif.
- Katalog `ekstrakurikuler` bersifat global karena rancangan tabel tidak memiliki `sekolah_id`; Wali Kelas mengelola katalog dan nilai.
- Tabel `nilai_ekstrakurikuler` dan `prestasi` tidak memiliki `semester_id`; data disimpan per siswa sesuai rancangan, tanpa konteks semester.
- Penghapusan ekstrakurikuler yang sudah digunakan pada nilai ditolak agar riwayat tetap terjaga.
- Validasi Awal Wakakur dan persetujuan akhir Kepala Sekolah dicatat sebagai tahapan terpisah.
- Cetak manual tersedia setelah Validasi Awal Wakakur masih berlaku; persetujuan Kepsek tidak menjadi syarat dan tanda tangan dicetak tanpa QR.
- PDF e-Rapor tersedia setelah QR Wali Kelas dan persetujuan QR Kepsek masih cocok dengan hash snapshot; penerbitan terpisah bukan syarat unduh.
- Mata pelajaran disusun berdasarkan kategori dan urutan kelompok Wajib, Umum, lalu Pilihan.
- Status kenaikan kelas dicatat Wali Kelas sebagai Naik atau Tinggal beserta kelas tujuan.
- Nama dan NIP Kepala Sekolah pada pengaturan serta cetak rapor sinkron dengan profil Guru akun yang ditugaskan aktif sebagai Kepsek pada sekolah tersebut.
- Template cetak memakai tata letak A4 portrait, slot identitas/logo konsisten tiap halaman, dan pengesahan tiga kolom dengan QR Wali/Kepsek pada slot tingginya yang sama.

## Struktur

`Controller/WaliKelasEkstrakurikulerController.php` dan `Services/WaliKelasEkstrakurikulerService.php` mengelola katalog serta nilai ekstrakurikuler. `Controller/WaliKelasPrestasiController.php` dan `Services/WaliKelasPrestasiService.php` mengelola prestasi siswa. Keduanya menggunakan `Services/WaliKelasStudentRosterService.php` untuk membatasi siswa berdasarkan `WaliKelasRombelScope`.

`Models/Ekstrakurikuler.php`, `Models/NilaiEkstrakurikuler.php`, dan `Models/Prestasi.php` mengikuti tabel DB; formulir berada pada `resources/views/ReportCard/wali-kelas/`. Akses route menggunakan permission `student-records.view/create/update/delete` dan tetap mensyaratkan role Wali Kelas.

Input Sikap Spiritual dan Sosial serta Catatan Wali Kelas disimpan per anggota rombel dan semester pada `rapor`, dibatasi pada rombel aktif yang ditugaskan kepada Wali Kelas. Sikap memakai predikat Sangat Baik, Baik, Cukup, atau Perlu Bimbingan; deskripsi kedua aspek dan catatan wajib diisi sebelum Validasi Awal.

`Controller/PengaturanRaporController.php` dan `Services/PengaturanRaporService.php` mengelola pengaturan penerbitan. `Services/WaliKelasReportCardPrintService.php` menyusun rapor dari snapshot, kalkulasi nilai yang sama dengan dashboard Wali, alamat sekolah, kategori mapel, absensi, Catatan, status kenaikan kelas, dan nilai ekstrakurikuler. Template cetak menyediakan ruang logo di atas identitas, tabel mapel dengan urutan kelompok Wajib, Umum, dan Pilihan, halaman ekstrakurikuler, rekap kehadiran, dua kartu untuk Catatan Wali dan keputusan kenaikan, serta tanda tangan tiga kolom. Nilai akhir dibulatkan. Kolom Capaian Kompetensi hanya menampilkan predikat dan status KKM karena narasi capaian tidak tersedia pada data aplikasi. Manual Rapor memakai dialog cetak browser dengan tanda tangan Orang Tua/Wali di kiri, Wali Kelas di tengah, dan Kepala Sekolah di kanan; Generate e-Rapor mengunduh PDF A4 per siswa menggunakan Dompdf, dibuat saat diminta tanpa menyimpan salinan. Pada PDF, QR hanya ditampilkan untuk Wali Kelas dan Kepala Sekolah, sedangkan area Orang Tua/Wali tetap kosong. Fase tidak ditampilkan karena tidak tersedia pada data kelas. Prestasi dan ekstrakurikuler tidak dicetak per semester karena tabel sumbernya tidak memiliki `semester_id`.

Validasi Awal Wakakur tersedia pada `/waka/validasi-awal`. `Services/ReportCardSnapshotBuilder.php` mengambil identitas siswa, semester, pengaturan sekolah, rekap absensi, sikap dan catatan Wali Kelas, mapel, komponen, serta nilai sebagai snapshot; `Services/ReportCardCompletenessPolicy.php` menerapkan syarat yang sama untuk jenjang berkode SD, SMP, SMA, dan SMK karena model penilaian aktif memakai komponen per jenjang. Siswa hanya dapat divalidasi bila identitasnya lengkap, rekap absensi tersedia, pengaturan rapor ada, sikap dan catatan Wali Kelas lengkap, seluruh mapel aktif memiliki penugasan, KKM aktif, bobot komponen 100%, dan nilai semua komponen tersedia.

`Services/WakakurInitialValidationService.php` menerbitkan `rapor.status=verified_by_wakakur` di dalam transaksi dengan row lock, SHA-256 `content_hash`, serta token dan HMAC signature internal untuk mencatat Wakakur, peran, dan waktu validasi; Wakakur tidak menerbitkan QR. `Services/WaliKelasReportCardSignatureService.php` menerbitkan QR Wali Kelas setelah validasi awal dan mengikat signature HMAC ke hash rapor. Observer nilai dan konten Wali Kelas mencabut validasi, QR Wali, dan persetujuan Kepsek saat nilai, sikap, atau catatan berubah; endpoint verifikasi membandingkan hash agar perubahan sumber lain tidak lolos.

`Services/KepsekRaporApprovalService.php` menyediakan antrean dan aksi persetujuan minimal untuk role Kepsek, tanpa dashboard Kepsek penuh; dashboard umum role tersebut langsung membuka antrean. Scope mengikuti penugasan jabatan Kepala Sekolah aktif yang cocok dengan sekolah dan semester rapor. Kepsek hanya dapat menyetujui rapor setelah validasi Wakakur dan QR Wali Kelas masih valid. Persetujuan disimpan sebagai riwayat pada `rapor_persetujuan_kepsek` tanpa mengubah status Validasi Awal; setiap perubahan nilai, Sikap, atau Catatan mencabut QR Wali dan persetujuan aktif.

Generate e-Rapor hanya tersedia bagi Wali Kelas pada rombel yang ditugaskan dan setelah Validasi Awal Wakakur, QR Wali Kelas, serta persetujuan Kepsek masih aktif dan cocok dengan hash rapor. Tahap penerbitan e-Rapor yang terpisah tetap dapat dicatat, tetapi tidak mengunci unduhan PDF.