# Design System & UI/UX e-Rapor

## 1. Tujuan

UI e-Rapor harus ringkas, konsisten, mudah dipahami oleh pengguna sekolah, dan nyaman dipakai untuk pekerjaan berbasis tabel serta formulir. Pedoman ini mengikuti preferensi tampilan proyek: dashboard modern yang bersih, sidebar sesuai akses, header ringkas, dan sapaan di area konten sebelum kartu statistik.

## 2. Gaya visual

Palet acuan yang pernah digunakan pada halaman CRUD:

| Token | Nilai |
|---|---|
| Primary | `#1e3a5f` |
| Secondary | `#2f5d8c` |
| Background | `#f4f7fb` |
| Surface | `#ffffff` |
| Border | Abu-abu netral |
| Text utama | Abu-abu gelap |

Gunakan token konsisten dan hindari mendefinisikan warna berbeda-beda untuk setiap halaman. Bootstrap 5.3 dan Font Awesome 6.4 dapat digunakan pada halaman yang memang sudah memakai versi tersebut.

## 3. Layout dashboard

```text
┌──────────────────────────────────────────────────────────────┐
│ Sidebar │ Tahun ajaran / semester aktif     Profil pengguna  │
│         ├─────────────────────────────────────────────────────┤
│ Menu    │ Sapaan singkat                                     │
│ sesuai  │ Judul halaman + keterangan                         │
│ akses   │ Filter dan aksi utama                              │
│         │ Kartu ringkasan bila bermanfaat                     │
│         │ Tabel / formulir / konten                           │
└──────────────────────────────────────────────────────────────┘
```

Header jangan terlalu tinggi. Konteks tahun ajaran dan semester ditampilkan ringkas jika relevan. Hindari jam real-time, panel periode yang terlalu besar, dan sapaan yang ditempatkan di bawah kartu.

## 4. Navigasi per role/jabatan

### IT Support Yayasan
- Dashboard
- Data User
- Data Role
- Data Jabatan
- Data Jenjang
- Lihat detail Guru
- Lihat detail Siswa
- Backup (hanya jika fitur tersedia dan diamankan)
- Logout

### Yayasan Monitoring
- Dashboard
- Data Sekolah
- Data Guru
- Data Siswa
- Data Nilai 
- E-Rapor
- Lihat Laporan
- Logout

### Admin Jenjang
- Dashboard
- Jabatan
- Data Guru
- Data Siswa
- Kelola Sekolah 
- Kelola User (akun dalam jenjang yang ditugaskan)
- Kelola Role (penetapan role bawaan untuk akun dalam jenjang yang ditugaskan)
- Profil akun
- Logout

Admin Jenjang tidak otomatis mengelola penugasan akademik; rancangan menempatkan penugasan pada Waka Kurikulum.

### Waka Kurikulum
- Dashboard
- Tahun Ajaran (tersedia)
- Semester (tersedia)
- Kelas dan Rombel (tersedia)
- Mata Pelajaran
- Penugasan Guru Mapel
- Penugasan Wali Kelas
- Kelola Kategori Mapel
- Kelola Pengaturan Rapor
- Kelola Komponen Penilaian
- Standar KKM / KKM penugasan
- Logout

Pengelolaan periode, kelas, dan rombel dibatasi ke seluruh sekolah pada jenjang yang ditugaskan kepada Waka Kurikulum. Fitur akademik lain tetap nonaktif sampai modulnya tersedia.

### Guru Mapel
- Dashboard
- Jadwal atau Penugasan Saya
- Data Siswa pada rombel yang diajar
- Input Nilai
- KKM penugasan jika diizinkan
- Lihat Data Nilai Siswa
- Logout

### Wali Kelas
- Dashboard
- Data Siswa / Anggota Rombel
- Verifikasi Kelengkapan Nilai
- Input Niai Ekskul & Prestasi
- Absensi
- Sikap dan Catatan Wali Kelas
- Rekap Nilai
- Pemeriksaan Rapor
- Cetak Rapor
- Logout

Data yang tampil harus dibatasi ke rombel yang ditugaskan pada semester terkait. Menu di atas adalah rancangan navigasi; tampilkan sebagai fitur aktif hanya bila route dan backend-nya tersedia.

### Kepala Sekolah
- Dashboard
- Lihat Data Rapor
- Rapor Menunggu Validasi
- Riwayat Validasi / Publikasi jika sudah diterapkan
- Logout

## 5. CRUD Role dan checklist permission (Spatie)

Halaman Data Role memakai modal untuk tambah, ubah, dan konfirmasi hapus. Form memuat nama role, deskripsi, serta checkbox permission yang sudah terdaftar; satu role dapat memiliki banyak permission sekaligus. Peta checklist mengikuti `PermissionSeeder` dan `config/domain_registry.php`:

| Domain | Hak akses yang tersedia |
|---|---|
| Lintas domain | `dashboard.view` |
| Autentikasi | Pengguna (`users.view/create/update/delete`); role (`roles.view/create/update/delete/assign-permissions/assign-users`) |
| Administrasi | Jabatan, jenjang, guru, siswa (masing-masing `view/create/update/delete`); tahun ajaran (`academic-years.manage`); semester (`semesters.manage`) |
| Penugasan | Kelola penugasan (`assignments.manage`) |
| Penilaian | Lihat/input/ubah nilai (`grades.view/create/update`) |
| Rapor | Lihat/buat/validasi (`report-cards.view/generate/validate`) |
| Pemeliharaan | Lihat/buat/unduh/pulihkan backup (`backups.view/create/download/restore`) |
| Kehadiran, Keuangan, RPP | Belum ada permission aktif |

Nama permission tidak dibuat dari URL atau label UI. Server hanya menerima ID permission guard `web` yang terdaftar. `roles.assign-permissions` mengatur grants pada definisi role, sedangkan `roles.assign-users` mengatur assignment role ke akun; keduanya terpisah dari izin membuat atau mengubah metadata role. Checklist edit memperlihatkan grants yang terhubung, dan permission baru yang belum dipetakan tetap ditampilkan dalam kelompok khusus. Domain Keuangan sengaja tidak ditampilkan pada checklist sampai rancangan fiturnya siap.

Admin Jenjang hanya mengelola akun dengan penugasan aktif ke jenjangnya. Admin dapat menetapkan role bawaan yang tersedia, tetapi tidak dapat mengubah definisi role atau permission; pengelolaan katalog role dan permission tetap menjadi kewenangan IT Support.

Penghapusan role sistem dan role yang masih memiliki pengguna dicegah di UI dan backend. Status role ditampilkan, tetapi belum dapat diubah dari form ini agar perubahan status tidak memberi kesan bahwa role nonaktif sudah otomatis memblokir pengguna.

**Penting:** permission menjawab “boleh melakukan tindakan apa”, sedangkan scope/policy menjawab “boleh melakukan tindakan itu pada data yang mana”. Contohnya, permission `grades.update` tidak berarti guru dapat mengubah nilai semua rombel; guru tetap dibatasi pada penugasan miliknya.

## 6. Dashboard dan statistik

Dashboard idealnya menampilkan sapaan singkat, nama pengguna, konteks akademik yang relevan, statistik yang benar-benar dihitung dari database, serta aksi utama. Jangan gunakan angka dummy atau menampilkan statistik lintas sekolah kepada pengguna yang hanya berhak melihat satu sekolah atau rombel.

## 7. Formulir CRUD

- Setiap input mempunyai label yang jelas.
- Pesan validasi ditampilkan dekat kolom terkait.
- Dropdown relasi diambil dari database dan difilter sesuai akses.
- Form edit mempertahankan nilai yang sudah ada.
- Kolom wajib ditandai dengan jelas.
- Penghapusan perlu konfirmasi dan harus mempertimbangkan relasi data historis.
- Hindari `alert()` browser untuk pesan rutin jika komponen pesan inline/toast tersedia.

## 7. Tabel

Tabel sebaiknya mendukung pencarian, filter konteks, pagination, status berlabel, dan aksi yang sesuai izin. Tampilkan empty state yang jelas ketika belum ada data. Otorisasi wajib diterapkan di backend; menyembunyikan tombol di Blade saja tidak cukup.

## 8. Input nilai

Tampilkan mata pelajaran, rombel, semester, dan KKM yang relevan. Nilai harus divalidasi di server dan hanya dapat diubah oleh guru pada penugasan yang sah. Indikator tersimpan/belum lengkap hanya ditampilkan jika status tersebut didukung oleh implementasi.

Konfigurasi `komponen_penilaian` tersedia melalui migration dan dapat dikelola per jenjang. Tabel `nilai` dan `detail_nilai` belum tersedia; UI tidak boleh memberi kesan bahwa penyimpanan nilai siswa atau penghitungan nilai akhir telah selesai.

## 9. Wali kelas dan rapor

Sediakan ringkasan kelengkapan nilai, absensi, serta catatan bila data tersedia. Bedakan data belum lengkap, siap diperiksa, dan sudah divalidasi hanya jika status proses itu memang disimpan sistem. Rapor harus mengambil data siswa, rombel, periode, nilai, absensi, dan catatan dari sumber database yang tepat.

Pencetakan PDF, QR code, tanda tangan digital, dan publikasi rapor hanya boleh ditampilkan sebagai fungsi aktif jika telah diimplementasikan. Proses tanda tangan manual setelah cetak merupakan bagian dari alur kerja yang direncanakan.

## 10. Responsivitas dan aksesibilitas

- Jaga kontras teks dan latar.
- Beri label pada setiap input.
- Tombol ikon perlu label yang dapat dipahami.
- Pastikan fokus keyboard terlihat.
- Sidebar dapat diciutkan pada layar kecil.
- Tabel lebar boleh memakai scroll horizontal tanpa merusak layout.

## 11. Checklist sebelum menyelesaikan halaman

1. Gunakan layout/komponen yang sudah ada.
2. Pertahankan route, nama variabel, dan fungsi yang masih digunakan.
3. Pastikan tombol terhubung ke backend yang benar.
4. Uji akses menggunakan lebih dari satu role/jabatan.
5. Uji lingkup data sekolah, semester, dan rombel.
6. Jangan mengubah fitur lain di luar permintaan.
