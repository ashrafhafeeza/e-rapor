# Arsitektur Sistem e-Rapor

## 1. Gambaran Umum

Sistem e-Rapor Kurikulum Merdeka merupakan aplikasi berbasis web yang dikembangkan menggunakan Laravel dengan Blade sebagai teknologi antarmuka pengguna. Sistem dirancang untuk mendukung pengelolaan data akademik, penilaian, kehadiran, dan penyusunan rapor pada beberapa jenjang pendidikan, yaitu SD, SMP, SMA, dan SMK.

Arsitektur sistem menggunakan pendekatan **Modular Monolith dengan pembagian domain berdasarkan prinsip Domain-Driven Design (DDD)**. Seluruh domain berada dalam satu aplikasi Laravel dan menggunakan satu database relasional yang sama. Setiap domain memiliki tanggung jawab bisnis tertentu agar kode lebih terorganisasi, mudah dikembangkan, dan lebih mudah dipelihara.

DDD digunakan untuk memisahkan tanggung jawab bisnis, bukan untuk menjadikan setiap domain sebagai microservice atau database terpisah.

Sistem dirancang menggunakan Laravel Breeze sebagai fondasi autentikasi dan Spatie Laravel Permission untuk pengelolaan role serta permission. Logika bisnis ditempatkan pada Services, sedangkan Controller menangani koordinasi request dan response. Route dikelompokkan berdasarkan domain, sementara View disusun berdasarkan domain dan fitur yang dikelolanya.

Dokumen ini menjelaskan arsitektur target sistem. Struktur folder dan fitur yang direncanakan perlu disesuaikan dengan implementasi aktual pada repository e-Rapor.

## 2. Tujuan Arsitektur

Arsitektur sistem dirancang untuk mencapai tujuan berikut:

1. Memisahkan tanggung jawab sistem berdasarkan domain bisnis.
2. Memisahkan logika bisnis, pengelolaan request, akses data, dan tampilan.
3. Mempermudah pengembangan fitur tanpa mengganggu domain lain.
4. Mengatur autentikasi, role, dan permission secara terstruktur.
5. Membatasi akses berdasarkan hak pengguna, sekolah, periode akademik, rombel, dan penugasan.
6. Menjaga konsistensi data akademik dan riwayatnya.
7. Mendukung pengembangan bertahap sesuai kebutuhan sistem.
8. Menyediakan dokumentasi arsitektur untuk setiap domain.

## 3. Prinsip Arsitektur

### 3.1 Modular Monolith

Sistem dijalankan sebagai satu aplikasi Laravel dengan pembagian modul berdasarkan domain. Domain tidak dijalankan sebagai aplikasi terpisah dan tetap dapat menggunakan infrastruktur Laravel yang sama.

### 3.2 Domain-Driven Design

Setiap domain memiliki tanggung jawab bisnis yang jelas. Hubungan antardomain dibuat berdasarkan kebutuhan bisnis dan tidak boleh menyebabkan seluruh logika aplikasi tercampur dalam satu komponen.

### 3.3 Separation of Concerns

Controller, Services, Routes, validasi, akses data, dan View memiliki tanggung jawab masing-masing. Setiap komponen hanya menangani proses yang sesuai dengan perannya.

### 3.4 Single Source of Truth

Data master yang sama harus menggunakan sumber data yang konsisten. Data pengguna, identitas guru, identitas siswa, dan penugasan akademik dibedakan berdasarkan tanggung jawabnya.

### 3.5 Access Control

Akses sistem dikendalikan menggunakan autentikasi, role, permission, dan pemeriksaan lingkup data. Menyembunyikan menu pada View tidak cukup untuk melindungi endpoint atau data.

### 3.6 Data Integrity

Relasi database, foreign key, validasi, serta transaksi digunakan sesuai kebutuhan untuk menjaga konsistensi data.

### 3.7 Incremental Development

Struktur target tidak mengharuskan seluruh folder atau fitur dibuat sekaligus. Implementasi dilakukan secara bertahap dan tetap mempertahankan fitur yang sudah berjalan.

## 4. Domain Sistem

Sistem e-Rapor dirancang memiliki tujuh domain, yaitu Authentication, Administration, Assignment, Assessment, Attendance, ReportCard, dan Finance. Domain Finance disiapkan sebagai kemungkinan pengembangan di masa depan dan tidak termasuk ruang lingkup implementasi e-Rapor saat ini.

### 4.1 Authentication

**Tujuan:** Mengelola autentikasi pengguna, akun, profil, role, dan permission.

Tanggung jawab domain:

- Menangani proses login dan logout.
- Mendukung alur perubahan password sesuai kebijakan sistem.
- Mengelola data akun pengguna.
- Mengelola role dan permission menggunakan Spatie Laravel Permission.
- Mengelola akun, role, dan permission; master jabatan operasional dikelola domain Administration dan tidak disamakan dengan role.
- Membatasi pengelolaan akun Admin Jenjang ke penugasan aktif pada `user_jenjang`; Admin Jenjang hanya dapat menetapkan role bawaan yang diizinkan untuk akun di jenjangnya.
- Menjaga katalog role dan grants permission tetap global serta dikelola IT Support; assignment role per jenjang tidak mengubah definisi role atau permission.
- Menyediakan mekanisme pemeriksaan hak akses melalui integrasi middleware, policy, atau mekanisme otorisasi Laravel.

Domain ini menggunakan Laravel Breeze sebagai fondasi autentikasi. Sistem tidak menyediakan registrasi publik karena akun dibuat oleh pihak yang berwenang.

Penugasan jabatan kepada pengguna mengikuti relasi dan konteks data yang dirancang. CRUD katalog jabatan berada di domain Administration; role dan permission tetap dikelola oleh Authentication.

### 4.2 Administration

**Tujuan:** Mengelola data master dan referensi yang dibutuhkan dalam proses akademik.

Tanggung jawab domain:

- Mengelola data jenjang dan sekolah sesuai kewenangan.
- Mengelola master jabatan operasional dalam lingkup jenjang.
- Mengelola data guru dan siswa.
- Mengelola tahun ajaran dan semester.
- Mengelola kelas dan rombongan belajar.
- Mengelola mata pelajaran dan data referensi akademik lain sesuai ruang lingkup sistem.
- Menjaga konsistensi data master yang digunakan domain lain.

Data guru dan siswa dikelola dalam domain Administration selama tanggung jawabnya masih berupa pengelolaan data master. Domain Teacher dan Student belum perlu dipisahkan sebagai domain tersendiri jika belum memiliki aturan bisnis yang memerlukan pemisahan tersebut.

Data guru tidak disamakan dengan akun login. Profil guru terhubung ke satu akun dan satu sekolah utama; penugasan guru per semester tetap menjadi bagian domain Assignment.

### 4.3 Assignment

**Tujuan:** Mengelola penugasan tenaga pendidik dalam kegiatan akademik.

Tanggung jawab domain:

- Mengelola penugasan Guru Mata Pelajaran.
- Mengelola penugasan Wali Kelas.
- Menghubungkan guru dengan mata pelajaran, rombel, sekolah, dan periode akademik sesuai rancangan database.
- Memastikan penugasan mengikuti kewenangan Waka Kurikulum.
- Menyediakan informasi penugasan untuk domain Assessment, Attendance, dan ReportCard.

Penugasan harus menggunakan konteks sekolah dan periode akademik yang sesuai. Guru hanya dapat mengakses penugasan yang menjadi kewenangannya.

### 4.4 Assessment

**Tujuan:** Mengelola proses penilaian hasil belajar siswa.

Tanggung jawab domain:

- Menyediakan proses input dan perubahan nilai.
- Memvalidasi nilai berdasarkan aturan penilaian yang berlaku.
- Memeriksa kesesuaian penugasan guru dengan mata pelajaran dan rombel.
- Mengelola penggunaan Kriteria Ketercapaian Tujuan Pembelajaran (KKTP) atau KKM sesuai ketentuan kurikulum dan rancangan sistem yang disepakati.
- Menyediakan data penilaian untuk proses penyusunan rapor.
- Menyediakan rekap nilai dan verifikasi kelengkapan nilai untuk Wali Kelas pada rombel yang ditugaskan.

Data nilai menggunakan `nilai` per `mengajar` dan anggota rombel, serta `detail_nilai` per komponen penilaian. Nilai akhir dihitung dari bobot komponen dan tidak disimpan terpisah; KKM disimpan pada pasangan mapel/rombel/semester di `mapel_rombel`.

Implementasi Guru Mapel menyediakan halaman terpisah di `/guru-mapel/jadwal`, `/guru-mapel/data-siswa`, `/guru-mapel/input-nilai`, `/guru-mapel/data-nilai`, dan `/guru-mapel/kkm`; nilai hanya dapat dikelola pada penugasan aktif milik guru. Wali Kelas memiliki halaman baca di `/wali-kelas/data-nilai` dan `/wali-kelas/verifikasi-nilai`, dibatasi pada rombel aktif miliknya di periode akademik aktif. Kelengkapan diverifikasi dengan memastikan seluruh komponen penilaian memiliki detail nilai.

### 4.5 Attendance

**Tujuan:** Mengelola kehadiran siswa dalam konteks rombongan belajar.

Tanggung jawab domain:

- Menyediakan proses pencatatan dan pengelolaan kehadiran.
- Menghubungkan catatan kehadiran dengan siswa dalam rombel yang sesuai.
- Memvalidasi kewenangan pengguna yang mencatat atau mengubah kehadiran.
- Menyediakan rekapitulasi kehadiran untuk kebutuhan akademik.
- Menyediakan data kehadiran yang diperlukan domain ReportCard.

Wali Kelas menginput rekap semester (`sakit`, `izin`, `alpa`, `total_hadir`) untuk siswa aktif pada rombel yang ditugaskan. Sistem tidak mencatat absensi harian; rekap terhubung ke `anggota_rombel_id` dan `semester_id` sesuai daftar tabel.

### 4.6 ReportCard

**Tujuan:** Mengelola penyusunan dan penyajian rapor siswa.

Tanggung jawab domain:

- Menggabungkan data penilaian, kehadiran, serta catatan wali kelas.
- Memeriksa kelengkapan data yang diperlukan untuk rapor.
- Mendukung proses pemeriksaan oleh Wali Kelas.
- Mendukung validasi oleh Kepala Sekolah sesuai alur yang ditetapkan.
- Menyediakan proses penyajian dan pencetakan rapor.
- Menjaga kesesuaian rapor dengan siswa, rombel, dan periode akademik yang benar.
- Mengelola nilai ekstrakurikuler serta prestasi siswa yang menjadi tanggung jawab Wali Kelas.

Wali Kelas dapat mengelola katalog global ekstrakurikuler, nilai ekstrakurikuler, dan prestasi siswa aktif pada rombel aktif yang ditugaskan. Catatan ekstrakurikuler dan prestasi mengikuti rancangan tabel yang tidak menyediakan `semester_id`. Data siswa dibatasi melalui `WaliKelasRombelScope`; akses tulis dilindungi permission `student-records.*`.

Alur bisnis yang direncanakan adalah Guru Mata Pelajaran mengisi nilai, Wali Kelas memeriksa kelengkapan dan mengelola data pendukung rapor, Kepala Sekolah melakukan validasi sesuai kewenangannya, kemudian rapor disiapkan untuk dicetak.

Fitur publikasi, PDF, QR code, atau tanda tangan digital hanya dianggap tersedia apabila benar-benar telah diimplementasikan. Pencetakan manual tetap dapat digunakan sesuai kebutuhan sistem.

### 4.7 Finance

**Tujuan:** Menjadi domain potensial untuk pengembangan di masa depan.

Domain Finance bukan bagian dari ruang lingkup implementasi e-Rapor saat ini. Keberadaannya dalam dokumentasi hanya menunjukkan kemungkinan pengembangan sistem pada tahap berikutnya.

Tidak ada kewajiban untuk membuat tabel, controller, service, route, atau halaman keuangan pada tahap implementasi sekarang.

## 5. Hubungan Antar-Domain

Hubungan antar-domain ditentukan oleh kebutuhan bisnis dan data yang digunakan bersama.

- Authentication menyediakan identitas akun dan informasi hak akses.
- Administration menyediakan data master sekolah, guru, siswa, dan referensi akademik.
- Assignment menggunakan data Administration untuk membentuk penugasan.
- Assessment menggunakan informasi siswa, rombel, periode, dan penugasan untuk mengelola nilai.
- Attendance menggunakan identitas siswa serta konteks rombel untuk mencatat kehadiran.
- ReportCard menggunakan data dari Administration, Assignment, Assessment, dan Attendance untuk menyusun rapor.
- Finance disiapkan sebagai domain masa depan dan tidak terlibat dalam alur utama implementasi saat ini.

### Diagram hubungan domain

```mermaid
flowchart TD
    AUTH[Authentication]
    ADM[Administration]
    ASG[Assignment]
    ASM[Assessment]
    ATT[Attendance]
    RC[ReportCard]
    FIN[Finance - Masa Depan]

    AUTH --> ADM
    ADM --> ASG
    ASG --> ASM
    ASG --> ATT
    ADM --> ASM
    ADM --> ATT
    ADM --> RC
    ASM --> RC
    ATT --> RC
    FIN -. Pengembangan masa depan .-> ADM
```

Diagram tersebut menunjukkan hubungan konseptual, bukan urutan request atau ketergantungan kode yang wajib diimplementasikan secara langsung. Authentication mengendalikan akses terhadap fitur, sedangkan domain lainnya mengelola proses bisnis masing-masing.

## 6. Struktur Folder Laravel

Struktur berikut merupakan rancangan target yang menggabungkan Laravel, Breeze, Spatie Laravel Permission, Services, serta pembagian kode berdasarkan domain.

```text
e-rapor/
├── app/
│   ├── Domains/
│   │   ├── Authentication/
│   │   │   ├── Controllers/
│   │   │   ├── Services/
│   │   │   ├── Requests/
│   │   │   ├── Routes/
│   │   │   │   ├── web.php
│   │   │   │   └── api.php
│   │   │   ├── Models/
│   │   │   └── arsitektur.md
│   │   │
│   │   ├── Administration/
│   │   │   ├── Controllers/
│   │   │   ├── Services/
│   │   │   ├── Requests/
│   │   │   ├── Routes/
│   │   │   │   ├── web.php
│   │   │   │   └── api.php
│   │   │   ├── API/
│   │   │   ├── Web/
│   │   │   ├── Models/
│   │   │   └── arsitektur.md
│   │   │
│   │   ├── Assignment/
│   │   │   └── Struktur komponen mengikuti kebutuhan domain
│   │   ├── Assessment/
│   │   │   └── Struktur komponen mengikuti kebutuhan domain
│   │   ├── Attendance/
│   │   │   └── Struktur komponen mengikuti kebutuhan domain
│   │   ├── ReportCard/
│   ├── wali-kelas/
│   │   ├── ekstrakurikuler.blade.php
│   │   └── prestasi.blade.php
│   │   │   └── Struktur komponen mengikuti kebutuhan domain
│   │   └── Finance/
│   │       └── arsitektur.md
|   |   |_ ─ Maintanance
│   │       └── arsitektur.md
│   │
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   │   └── User.php
│   ├── Policies/
│   └── Providers/
│
├── bootstrap/
│   └── app.php
│
├── config/
│   ├── auth.php
│   └── permission.php
│
├── database/
│   ├── migrations/
│   ├── seeders/
│   │   ├── DatabaseSeeder.php
│   │   └── RolePermissionSeeder.php
│   └── factories/
│
├── resources/
│   └── views/
│       ├── layouts/
│       ├── components/
│       ├── Authentication/
│       │   ├── login.blade.php
│       │   ├── change-password.blade.php
│       │   ├── profile/
│       │   ├── users/
│       │   ├── roles/
│       │   ├── permissions/
│       │   └── arsitektur.md
│       ├── Administration/
│       │   ├── guru/
│       │   ├── siswa/
│       │   ├── sekolah/
│       │   ├── jenjang/
│       │   ├── tahun-ajaran/
│       │   ├── semester/
│       │   ├── kelas/
│       │   ├── rombel/
│       │   └── arsitektur.md
│       ├── Assignment/
│       │   ├── penugasan-guru/
│       │   ├── penugasan-wali-kelas/
│       │   └── arsitektur.md
│       ├── Assessment/
│       │   ├── nilai/
│       │   ├── kkm/
│       │   └── arsitektur.md
│       ├── Attendance/
│       │   ├── absensi/
│       │   └── arsitektur.md
│       ├── ReportCard/
│       │   ├── catatan-wali-kelas/
│       │   ├── pemeriksaan/
│       │   ├── validasi/
│       │   ├── cetak/
│       │   └── arsitektur.md
│       └── Finance/
│           └── arsitektur.md
│
├── routes/
│   ├── web.php
│   └── api.php
│
├── tests/
│   ├── Feature/
│   └── Unit/
│
├── docs/
│   ├── arsitektur.md
│   ├── dsg.md
│   ├── schema.md
│   └── database.md
│
├── composer.json
└── README.md
```

Struktur lengkap setiap domain dikembangkan mengikuti pola yang sama sesuai kebutuhan. Folder atau file yang belum diperlukan tidak harus dibuat hanya untuk memenuhi bentuk struktur.

### 6.1 Controllers

Controllers menerima HTTP request, memanggil validasi dan Services, serta menentukan response yang dikembalikan kepada pengguna.

Controller tidak sebaiknya menampung seluruh logika bisnis.

### 6.2 Services

Services menangani logika bisnis, aturan domain, dan koordinasi proses yang melibatkan beberapa operasi.

Contoh:

- `UserService` mengatur proses pengelolaan akun sesuai aturan sistem.
- `RoleService` mengelola role dan sinkronisasi permission.
- `AssessmentService` menangani aturan proses penilaian.
- `AssignmentService` menangani aturan penugasan guru.

Nama dan jumlah service mengikuti kebutuhan aktual. Tidak setiap operasi CRUD harus mempunyai service terpisah jika tidak memberikan manfaat yang jelas.

### 6.3 Requests

Requests berisi validasi input dan dapat menangani otorisasi request sederhana melalui Laravel Form Request. Pemeriksaan akses terhadap data tertentu tetap harus diterapkan sesuai kebutuhan.

### 6.4 Routes

Setiap domain memiliki file `web.php` dan `api.php` untuk mengelompokkan endpoint berdasarkan domain.

File `routes/web.php` dan `routes/api.php` pada tingkat aplikasi tetap dapat menjadi pintu pendaftaran route domain. Route domain harus dimuat melalui mekanisme Laravel yang sesuai dan tidak otomatis aktif hanya karena file dibuat.

### 6.5 API

Folder API digunakan untuk kebutuhan khusus API, seperti API Resources untuk menentukan bentuk JSON. Jika sistem belum menyediakan endpoint API, folder ini belum perlu berisi implementasi.

### 6.6 Web

Folder Web digunakan untuk komponen khusus alur web, misalnya ViewModels jika diperlukan untuk menyiapkan data tampilan. Folder ini tidak menggantikan `resources/views/` sebagai lokasi standar Blade.

### 6.7 Models

Model Eloquent diletakkan pada lokasi yang disepakati secara konsisten. Model yang sudah berada di `app/Models/` tidak harus dipindahkan hanya demi membuat struktur domain terlihat seragam.

Jika suatu domain mempunyai model khusus, model tersebut dapat dikelompokkan di dalam domain. Hubungan dengan model bersama harus dirancang dengan jelas.

### 6.8 Dokumentasi Domain

Setiap domain mempunyai file `arsitektur.md` yang menjelaskan:

- Tujuan dan tanggung jawab domain.
- Struktur komponen dan fungsinya.
- Data dan relasi yang digunakan.
- Alur request serta proses bisnis.
- Hak akses dan batasan kewenangan.
- Hubungan dengan domain lain.
- Fitur yang sudah tersedia dan yang masih direncanakan.

Dokumentasi domain menjelaskan tanggung jawab domain tersebut, sedangkan `docs/arsitektur.md` menjelaskan arsitektur sistem secara keseluruhan.

## 7. Struktur View Berdasarkan Domain

View disusun berdasarkan domain, bukan berdasarkan role pengguna. Pendekatan ini menjaga halaman yang berkaitan dengan suatu proses bisnis tetap terkelompok dalam satu lokasi.

```text
resources/views/
├── layouts/
├── components/
├── Authentication/
├── Administration/
├── Assignment/
├── Assessment/
├── Attendance/
├── ReportCard/
└── Finance/
```

Setiap folder domain berisi subfolder berdasarkan fitur yang dikelolanya, bukan berdasarkan jabatan seperti IT Support, Waka Kurikulum, Guru Mapel, atau Wali Kelas.

Contohnya:

- `Administration/guru/` berisi halaman CRUD data guru.
- `Administration/siswa/` berisi halaman CRUD data siswa.
- `Assignment/penugasan-guru/` berisi halaman pengelolaan penugasan Guru Mapel.
- `Assignment/penugasan-wali-kelas/` berisi halaman pengelolaan penugasan Wali Kelas.
- `Assignment/wali-kelas/` berisi dashboard dan halaman Wali Kelas.
- `Assessment/nilai/` berisi halaman yang berkaitan dengan proses penilaian.
- `Attendance/absensi/` berisi halaman pengelolaan kehadiran.
- `ReportCard/cetak/` berisi halaman yang berkaitan dengan pencetakan rapor.

Satu fitur dapat digunakan oleh beberapa role dengan hak akses yang berbeda. Sebagai contoh, Waka Kurikulum dapat mengelola penugasan, sedangkan Guru Mapel hanya dapat melihat penugasan yang menjadi kewenangannya.

Perbedaan akses tidak mengharuskan halaman digandakan ke folder setiap role. Data yang disediakan, aksi yang tersedia, dan menu dapat disesuaikan dengan hak akses pengguna.

Folder `layouts/` digunakan untuk layout bersama seperti kerangka halaman, navbar, sidebar, dan komponen tampilan umum. Layout dapat menampilkan menu berdasarkan permission pengguna.

Dashboard setiap role dapat menampilkan data yang relevan dari domain-domain terkait. Penempatan dashboard ditentukan berdasarkan tanggung jawab utamanya, bukan sekadar karena dashboard tersebut milik role tertentu.

Domain Finance tidak perlu memiliki halaman operasional sebelum fitur keuangan benar-benar masuk ruang lingkup pengembangan.

## 8. Integrasi Laravel Breeze dan Spatie Laravel Permission

### 8.1 Laravel Breeze

Laravel Breeze digunakan sebagai fondasi autentikasi Laravel, termasuk alur login, logout, dan komponen autentikasi standar sesuai stack yang dipilih.

Pada sistem e-Rapor:

- Registrasi publik tidak disediakan.
- Akun dibuat oleh pihak yang berwenang.
- Perubahan password mengikuti kebijakan sistem.
- Middleware memastikan pengguna memenuhi persyaratan autentikasi.
- Alur ganti password awal dan pencatatan login mengikuti implementasi yang benar-benar diterapkan.

Breeze tidak menggantikan kebutuhan pengelolaan role, permission, atau pembatasan data akademik.

### 8.2 Spatie Laravel Permission

Spatie Laravel Permission digunakan untuk mengelola role dan permission pengguna. Permission dapat digunakan pada middleware route, controller, policy, atau pemeriksaan otorisasi lainnya.

Daftar aktif berasal dari `PermissionSeeder` dan `config/domain_registry.php`, bukan dari contoh rancangan. Halaman Data Role memakai checkbox karena satu role dapat menerima beberapa permission sekaligus. Nama yang ditampilkan tetap merupakan nama permission yang terdaftar:

| Domain | Permission aktif |
|---|---|
| Lintas domain | `dashboard.view` |
| Autentikasi | `users.view`, `users.create`, `users.update`, `users.delete`, `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `roles.assign-permissions` |
| Administrasi | `positions.view`, `positions.create`, `positions.update`, `positions.delete`, `levels.view`, `levels.create`, `levels.update`, `levels.delete`, `teachers.view`, `teachers.create`, `teachers.update`, `teachers.delete`, `students.view`, `students.create`, `students.update`, `students.delete`, `academic-years.manage`, `semesters.manage` |
| Penugasan | `assignments.manage` |
| Penilaian | `grades.view`, `grades.create`, `grades.update` |
| Rapor | `report-cards.view`, `report-cards.generate`, `report-cards.validate` |
| Pemeliharaan | `backups.view`, `backups.create`, `backups.download`, `backups.restore` |
| Kehadiran dan Keuangan | Belum ada permission aktif |

RPP juga belum menjadi permission aktif; jangan mengasumsikan akses RPP tersedia sebelum izin dan otorisasi backend dirancang. Jika permission baru belum dimasukkan ke registry, halaman menampilkannya di kelompok “Belum dipetakan”, bukan menyembunyikannya.

CRUD Role tersedia pada halaman daftar dengan modal tambah, ubah, dan konfirmasi hapus. Pembuatan atau perubahan grant memerlukan permission `roles.assign-permissions`, terpisah dari `roles.create` atau `roles.update`; validasi tetap membatasi grants ke permission guard `web`. Role sistem dan role yang masih digunakan tidak dapat dihapus.

### 8.3 Penyesuaian terhadap Database yang Sudah Ada

Sebelum Spatie dipasang, struktur tabel role dan relasi pengguna yang sudah ada harus diperiksa. Sistem sebelumnya menggunakan rancangan `roles`, `detail_role`, `jabatan`, dan `user_jabatan`.

Spatie secara default menggunakan tabel `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, dan `role_has_permissions`. Karena tabel `roles` mungkin sudah ada, migrasi dan relasi lama perlu diaudit sebelum integrasi dilakukan.

Integrasi harus mempertahankan data yang masih diperlukan dan menghindari duplikasi relasi role. Tidak boleh langsung menghapus tabel atau menjalankan migrasi perubahan tanpa memeriksa dampaknya terhadap aplikasi.

Konfigurasi akhir harus diselaraskan dengan model `User`, guard autentikasi, tabel yang digunakan, dan versi package yang dipasang.

## 9. Role, Jabatan, dan Batasan Akses

Sistem membedakan role, jabatan, dan permission.

- **Role** menentukan kelompok hak akses pengguna.
- **Jabatan** menunjukkan tanggung jawab operasional pengguna.
- **Permission** menentukan aksi yang diizinkan.
- **Lingkup data** membatasi objek yang boleh diakses pengguna.

Satu pengguna dapat mempunyai beberapa role dan jabatan sesuai relasi yang diberikan pada sistem.

Tanggung jawab pengguna dalam rancangan e-Rapor meliputi:

| Role atau jabatan | Tanggung jawab utama |
|---|---|
| IT Support Yayasan | Pengelolaan akun, role, permission, jabatan, jenjang, dan konfigurasi global sesuai kewenangan |
| Yayasan | Melihat data sekolah sesuai kewenangan |
| Admin Jenjang | Mengelola jabatan, sekolah, guru, dan siswa dalam lingkup jenjang aktif yang ditugaskan |
| Waka Kurikulum | Mengelola periode akademik, kelas/rombel, penugasan, dan pengaturan akademik sesuai kewenangan |
| Guru Mapel | Mengelola nilai untuk penugasan mata pelajaran yang menjadi tanggung jawabnya |
| Wali Kelas | Mengelola kehadiran, sikap atau catatan, memeriksa kelengkapan data, dan menangani rapor rombel yang ditugaskan |
| Kepala Sekolah | Memeriksa dan memvalidasi rapor sesuai alur yang diterapkan |

Tabel tersebut merupakan pembagian tanggung jawab rancangan dan bukan bukti bahwa seluruh fitur sudah diimplementasikan.

Permission saja tidak cukup untuk membatasi akses terhadap data tertentu. Operasi Admin Jenjang membatasi sekolah lewat `jenjang_id`, serta membatasi guru dan siswa melalui relasi sekolah. Sebagai contoh, Guru Mapel yang mempunyai permission `grades.update` tetap harus dibatasi agar hanya dapat mengubah nilai pada penugasan yang menjadi kewenangannya.

Pemeriksaan lingkup data dapat dilakukan melalui policy, query yang dibatasi, atau layanan aplikasi sesuai rancangan. Menu yang disembunyikan pada View bukan pengganti pengamanan di server.

## 10. Alur Request Sistem

Alur request menjelaskan perjalanan permintaan pengguna dari browser hingga proses bisnis selesai dan response dikembalikan.

### 10.1 Browser atau Client

Browser mengirim HTTP request ketika pengguna membuka halaman, mengirim form, atau menjalankan aksi tertentu.

Fungsinya:

- Mengirim request beserta input yang diperlukan.
- Menyampaikan data formulir ke server.
- Menerima response dan menampilkan hasilnya.

### 10.2 Routes

Routes menerima request melalui endpoint yang didefinisikan pada aplikasi atau domain terkait.

Fungsinya:

- Menentukan URL dan HTTP method.
- Menghubungkan request dengan handler atau Controller.
- Menentukan middleware yang harus dilewati.
- Memisahkan alur web dan API sesuai jenis endpoint.

Route tidak digunakan untuk menampung logika bisnis yang kompleks.

### 10.3 Middleware

Middleware menjalankan pemeriksaan awal sebelum request diteruskan kepada Controller.

Fungsinya:

- Memastikan pengguna telah login jika diperlukan.
- Memeriksa status akun dan kewajiban ganti password jika aturan tersebut diterapkan.
- Memeriksa permission yang dibutuhkan melalui integrasi Spatie.
- Menghentikan request yang tidak memenuhi persyaratan akses.

Jika pengguna tidak terautentikasi, sistem dapat mengarahkan pengguna ke halaman login. Jika pengguna sudah login tetapi tidak mempunyai akses, sistem mengembalikan response penolakan sesuai konteks request.

### 10.4 Controller

Controller menerima request setelah melewati middleware.

Fungsinya:

- Mengambil input request.
- Memanggil proses validasi yang sesuai.
- Memanggil Services untuk menjalankan proses bisnis.
- Mengelola hasil proses.
- Mengembalikan Blade view, redirect, atau response API.

Controller berperan sebagai penghubung antara HTTP request dan proses aplikasi.

### 10.5 Form Request dan Validasi

Validasi memastikan data yang diterima memenuhi persyaratan input.

Fungsinya:

- Memeriksa field wajib dan tipe data.
- Memeriksa format serta batas nilai.
- Menolak input yang tidak sesuai.
- Menghasilkan kesalahan validasi yang dapat ditampilkan kepada pengguna.

Validasi input tidak otomatis membuktikan bahwa pengguna berhak mengubah objek yang dikirimkan.

### 10.6 Services

Services menjalankan logika bisnis domain.

Fungsinya:

- Memproses aturan bisnis sesuai tanggung jawab domain.
- Memeriksa kondisi yang diperlukan sebelum perubahan data.
- Mengatur urutan operasi yang saling berkaitan.
- Memanggil Model atau Repository untuk akses data.
- Menggunakan transaksi database apabila beberapa perubahan harus berhasil atau gagal sebagai satu kesatuan.
- Mengembalikan hasil proses kepada Controller.

Contoh: `AssignmentService` dapat memproses penugasan guru dan memeriksa kesesuaian sekolah serta periode akademik. `AssessmentService` dapat memproses nilai dengan memeriksa hubungan guru, mata pelajaran, rombel, dan siswa.

Services tidak menggantikan seluruh mekanisme keamanan. Otorisasi terhadap data tetap harus dijalankan pada lapisan yang sesuai.

### 10.7 Model atau Repository dan Database

Model Eloquent atau Repository yang digunakan aplikasi menjadi lapisan akses data.

Fungsinya:

- Membaca, menambah, memperbarui, dan menghapus data sesuai kebutuhan.
- Mengelola relasi antartabel.
- Menjalankan query yang sesuai dengan lingkup akses.
- Memanfaatkan constraint dan transaksi database untuk menjaga integritas data.
- Mengembalikan hasil operasi kepada Services.

Repository dapat digunakan jika diperlukan oleh rancangan. Tidak ada kewajiban membuat Repository untuk setiap Model atau operasi CRUD.

### 10.8 Response

Setelah proses bisnis selesai, hasil diteruskan kembali melalui Controller.

Fungsinya:

- Mengembalikan Blade view untuk request web.
- Mengarahkan pengguna melalui redirect setelah suatu operasi.
- Mengembalikan JSON dan status HTTP yang sesuai untuk request API.
- Menampilkan kesalahan validasi atau akses tanpa membocorkan informasi internal yang sensitif.

### 10.9 Urutan Alur Request

1. Browser atau client mengirim HTTP request.
2. Routes menentukan endpoint dan handler.
3. Middleware memeriksa autentikasi dan permission umum.
4. Controller menerima serta mengoordinasikan request.
5. Form Request atau mekanisme validasi memeriksa input.
6. Services menjalankan logika bisnis dan pemeriksaan aturan domain.
7. Model atau Repository mengakses database.
8. Hasil proses dikembalikan melalui Services kepada Controller.
9. Controller menghasilkan response yang sesuai.
10. Browser menerima halaman Blade atau redirect, sedangkan client API menerima JSON.

Urutan validasi dapat terjadi sebelum Controller menjalankan proses utamanya apabila menggunakan Form Request. Pemeriksaan tambahan dapat dilakukan pada lapisan lain jika diperlukan untuk menjaga keamanan dan integritas data.

### Diagram Alur Request

```mermaid
flowchart TD
    A[Browser atau API Client] --> B[Routes]
    B --> C[Middleware Autentikasi]
    C --> D[Middleware Permission]
    D --> E[Controller]
    E --> F[Form Request atau Validasi]
    F -->|Tidak valid| G[Response Kesalahan Validasi]
    F -->|Valid| H[Domain Service]
    H --> I[Pemeriksaan Aturan Bisnis]
    I --> J[Model atau Repository]
    J --> K[(Database)]
    K --> J
    J --> H
    H --> E
    E --> L{Jenis Response}
    L --> M[Blade atau Redirect]
    L --> N[JSON API]
    C -->|Tidak terautentikasi| O[Response Login]
    D -->|Tidak memiliki akses| P[Response Penolakan]
```

## 11. Pengelolaan Route dan View

Route web dan API dikelompokkan berdasarkan domain agar endpoint mudah ditemukan dan tanggung jawabnya jelas.

Route web digunakan untuk interaksi browser yang umumnya memakai session dan Blade. Route API digunakan untuk endpoint yang membutuhkan response terstruktur, umumnya JSON.

Tidak semua domain wajib menyediakan endpoint API apabila belum ada kebutuhan API.

View dikelompokkan berdasarkan domain pada `resources/views/`. Di dalam domain, subfolder dibuat berdasarkan fitur yang dikelola. Struktur View tidak perlu diduplikasi berdasarkan role.

Hak akses terhadap fitur tetap ditentukan melalui middleware, permission, policy, dan pemeriksaan lingkup data pada server.

## 12. Autentikasi dan Pengelolaan Akun

Sistem tidak menggunakan registrasi publik. Akun dibuat oleh pihak yang berwenang sesuai kebijakan pengelolaan pengguna.

Alur autentikasi dirancang sebagai berikut:

1. Pengguna membuka halaman login.
2. Sistem memvalidasi kredensial.
3. Jika autentikasi berhasil, sistem memeriksa kondisi akun dan aturan ganti password awal.
4. Jika pengguna diwajibkan mengganti password, pengguna diarahkan ke halaman ganti password.
5. Setelah persyaratan terpenuhi, sistem mengarahkan pengguna ke halaman yang sesuai dengan hak akses dan konteksnya.
6. Sistem mencatat informasi login seperti `last_login` jika mekanisme tersebut sudah diterapkan.

Detail implementasi mengikuti konfigurasi autentikasi Laravel, perilaku Breeze yang digunakan, middleware aplikasi, dan struktur database aktif.

## 13. Pengelolaan Data dan Integritas Akademik

Data akademik harus dikaitkan dengan sekolah dan periode yang tepat. Pergantian tahun ajaran atau semester tidak boleh menyebabkan riwayat akademik yang masih dibutuhkan hilang atau tertimpa.

Hal-hal yang perlu diperhatikan:

- Data guru dan siswa tidak disamakan dengan akun autentikasi.
- Penugasan guru dan Wali Kelas harus terikat pada konteks akademik yang sesuai.
- Nilai dan kehadiran harus berkaitan dengan siswa serta rombel yang benar.
- Rapor harus menggunakan data sesuai periode akademik yang dipilih.
- Perubahan beberapa tabel yang saling bergantung perlu mempertimbangkan transaksi.
- Penghapusan data harus mempertimbangkan relasi dan kebutuhan riwayat akademik.

Nama tabel, kolom, foreign key, dan relasi harus mengikuti migration aktif. Dokumentasi ini tidak menetapkan tabel atau kolom baru sebagai fakta sebelum struktur database diverifikasi.

## 14. Keamanan dan Otorisasi

Keamanan sistem diterapkan pada sisi server, bukan hanya melalui tampilan antarmuka.

Mekanisme yang digunakan meliputi:

- Autentikasi pengguna.
- Middleware permission.
- Policy atau pemeriksaan otorisasi sesuai kebutuhan.
- Validasi input.
- Pembatasan query berdasarkan sekolah, rombel, periode, dan penugasan.
- Perlindungan terhadap request yang tidak sah.
- Penggunaan transaksi dan constraint database ketika diperlukan.
- Pengelolaan pesan kesalahan agar informasi sensitif tidak terbuka.

Permission menjawab apakah pengguna boleh menjalankan suatu jenis aksi. Pemeriksaan lingkup data menjawab apakah pengguna boleh menjalankan aksi tersebut terhadap objek tertentu.

## 15. Pengujian

Pengujian dilakukan untuk memastikan setiap domain bekerja sesuai tanggung jawabnya dan integrasi antardomain berjalan dengan benar.

Jenis pengujian yang dapat digunakan:

1. **Unit Test:** menguji aturan bisnis pada Services secara terpisah.
2. **Feature Test:** menguji alur request, route, validasi, autentikasi, dan response.
3. **Authorization Test:** memastikan pengguna tanpa permission tidak dapat mengakses fitur terlarang.
4. **Data Scope Test:** memastikan pengguna tidak dapat mengakses sekolah, rombel, atau penugasan di luar kewenangannya.
5. **Integration Test:** menguji proses yang menggunakan beberapa domain atau beberapa tabel terkait.
6. **Regression Test:** memastikan perubahan arsitektur tidak merusak fitur yang sebelumnya sudah berjalan.

Pengujian harus disesuaikan dengan fitur dan infrastruktur yang benar-benar tersedia pada proyek.

## 16. Hal yang Perlu Diverifikasi pada Implementasi

Sebelum struktur target diterapkan secara penuh, lakukan pemeriksaan terhadap hal-hal berikut:

- Versi Laravel dan PHP pada konfigurasi proyek.
- Status instalasi serta konfigurasi Laravel Breeze.
- Status instalasi dan versi Spatie Laravel Permission.
- Struktur migration dan relasi role yang sudah digunakan.
- Model `User` dan konfigurasi guard autentikasi.
- Middleware serta route yang melindungi setiap fitur.
- Lokasi Controller dan Blade yang saat ini sudah berjalan.
- Struktur tabel untuk guru, siswa, penugasan, nilai, kehadiran, dan rapor.
- Mekanisme pembatasan akses berdasarkan sekolah dan penugasan.
- Integrasi route domain dengan route utama Laravel.
- Fitur yang sudah selesai dibandingkan dengan fitur yang masih direncanakan.

Penerapan struktur domain dilakukan secara bertahap. Pemindahan file, perubahan nama class, atau perubahan relasi database tidak boleh dilakukan secara massal tanpa memeriksa dependensi dan melakukan pengujian.

## 17. Kesimpulan

Arsitektur e-Rapor menggunakan pendekatan Modular Monolith dengan prinsip Domain-Driven Design untuk memisahkan tanggung jawab bisnis menjadi tujuh domain: Authentication, Administration, Assignment, Assessment, Attendance, ReportCard, dan Finance sebagai domain masa depan.

Laravel Breeze digunakan sebagai fondasi autentikasi, sedangkan Spatie Laravel Permission direncanakan untuk pengelolaan role dan permission. Services menangani logika bisnis, Controller mengoordinasikan request, Routes mengatur endpoint, dan View dikelompokkan berdasarkan domain.

Arsitektur ini diharapkan mempermudah pemeliharaan, menjaga konsistensi proses akademik, serta mendukung pengembangan sistem secara bertahap tanpa harus memecah aplikasi menjadi layanan terpisah.

Seluruh detail implementasi harus disesuaikan dengan struktur kode, konfigurasi, dan migration yang aktif pada repository e-Rapor.