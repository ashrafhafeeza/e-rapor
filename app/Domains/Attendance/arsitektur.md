# Domain Attendance

Mengelola rekap kehadiran siswa per semester melalui `anggota_rombel_id` dan `semester_id`.

## Batasan

- Wali Kelas hanya dapat mencatat rekap siswa aktif pada rombel yang ditugaskan di periode akademik aktif.
- Kolom rekap mengikuti rancangan tabel `absensi`: `sakit`, `izin`, `alpa`, dan `total_hadir`; domain ini tidak mencatat kehadiran harian.
- Setiap anggota rombel hanya memiliki satu rekap per semester, dan nilai hitungan tidak boleh negatif.
- Data rekap disediakan untuk kebutuhan rapor.

## Struktur

`Controller/WaliKelasAbsensiController.php` dan `Services/WaliKelasAbsensiService.php` menangani input serta penyimpanan rekap. Route web didaftarkan dari `routes/web.php`; tidak ada route API atau tabel absensi harian.