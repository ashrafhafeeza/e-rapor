# Domain Assessment

Mengelola komponen penilaian, nilai siswa, dan KKM per mata pelajaran, rombel, semester, serta jenjang.

## Batasan

- Guru hanya dapat mengelola nilai pada penugasan yang menjadi kewenangannya.
- Pengaturan KKM menggunakan `mapel_rombel.nilai_kkm` dan `mapel_rombel.status_kkm`; status relasi mengajar tidak ikut berubah.
- Nilai dibatasi 0–100 dengan maksimal dua angka desimal dan konteks mapel/rombel/semester harus konsisten dalam jenjang yang ditugaskan.
- Komponen dan bobot penilaian dikelola per jenjang; nilai siswa tersimpan melalui `nilai` dan `detail_nilai`.
- Wali Kelas hanya dapat membaca rekap nilai dan memverifikasi kelengkapan nilai pada rombel aktif yang ditugaskan pada periode akademik aktif.

## Struktur

Data nilai menggunakan `nilai` per `mengajar` dan anggota rombel, serta `detail_nilai` per komponen penilaian. Nilai akhir dihitung dari bobot komponen dan tidak disimpan terpisah; KKM disimpan pada pasangan mapel/rombel/semester di `mapel_rombel`.

`Controller/KkmController.php` dan `Services/KkmService.php` menangani pengelolaan KKM. `Controller/KomponenPenilaianController.php` dan `Services/KomponenPenilaianService.php` menangani konfigurasi komponen per jenjang. Guru Mapel mengelola nilai hanya pada penugasan aktifnya; Wali Kelas memiliki halaman baca `/wali-kelas/data-nilai` dan `/wali-kelas/verifikasi-nilai` dengan scope rombel yang sama dengan dashboard.
