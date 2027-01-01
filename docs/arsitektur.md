# Arsitektur Sistem e-Rapor

## Status dan tujuan

Dokumen ini menetapkan struktur target DDD untuk aplikasi e-Rapor berbasis Laravel 13. Pendekatan yang digunakan adalah modular monolith: satu aplikasi dan satu database relasional, dengan kode dikelompokkan menurut domain bisnis. DDD digunakan untuk memisahkan tanggung jawab, bukan untuk membuat microservice.

Struktur ini merupakan kerangka folder. Pembuatan folder dan file dokumentasi tidak berarti fitur domain sudah tersedia atau route sudah didaftarkan ke aplikasi.

## Domain

| Domain | Tanggung jawab |
|---|---|
| Authentication | Akun, autentikasi, role, permission, dan perubahan password sesuai kebijakan. Integrasi mengikuti konfigurasi aktif. |
| Administration | Data master jenjang, sekolah, guru, siswa, tahun ajaran, semester, kelas, rombel, mata pelajaran, dan lingkup pengguna ke jenjang. |
| Assignment | Penugasan Guru Mapel dan Wali Kelas dalam konteks sekolah serta periode akademik. |
| Assessment | Proses penilaian dan aturan nilai sesuai struktur database yang telah diverifikasi. |
| Attendance | Pencatatan atau rekap kehadiran sesuai rancangan database yang disepakati. |
| ReportCard | Pemeriksaan kelengkapan, catatan wali kelas, validasi, dan penyajian rapor. |
| Finance | Domain masa depan; tidak termasuk fitur aktif e-Rapor saat ini. |
| Maintenance | Domain operasional IT Support Yayasan. Backup database manual disimpan di private storage; restore belum tersedia. |

### Status implementasi saat ini

Folder domain adalah batas organisasi kode, bukan bukti bahwa fitur telah tersedia. Status berikut mengukur kesiapan implementasi yang dapat diamati sekarang; status `active` tidak berarti seluruh tanggung jawab domain sudah selesai.

| Domain | Status saat ini | Dasar penetapan |
|---|---|---|
| Authentication | `active` | `Authentication/Routes/web.php` dimuat melalui `routes/auth.php`; route Breeze menangani login, logout, reset password, dan penggantian password pertama kali. Controller masih berada di `app/Http/Controllers/Auth`. |
| Administration | `active` | Dashboard IT Support, Yayasan, dan Admin Jenjang, CRUD data master, serta penetapan lingkup pengguna `user_jenjang` tersedia. Dashboard Yayasan menyajikan statistik agregat lintas sekolah dengan akses baca sesuai permission; Dashboard Admin Jenjang dibatasi oleh penugasan aktif. |
| Assignment | `active` | Route `Assignment/Routes/web.php` didaftarkan dari `routes/web.php`; Waka Kurikulum dapat mengelola penugasan Guru Mapel dan Wali Kelas dengan permission `assignments.manage` serta pembatasan jenjang. |
| Assessment | `planned` | Folder dan file route kerangka tersedia, tetapi belum ada route Assessment yang didaftarkan. |
| Attendance | `planned` | Folder dan file route kerangka tersedia, tetapi belum ada route Attendance yang didaftarkan. |
| ReportCard | `planned` | Folder dan file route kerangka tersedia, tetapi belum ada route ReportCard yang didaftarkan. |
| Maintenance | `active` | Backup MySQL manual didaftarkan melalui route web, memakai queue khusus dan private storage; restore serta download belum diimplementasikan. |
| Finance | `planned` | Disiapkan untuk pengembangan masa depan; belum ada fitur atau route Finance. |

Status `maintenance` direkomendasikan untuk domain yang sudah memiliki implementasi tetapi sementara dinonaktifkan atau sedang menjalani pemeliharaan. Status tersebut tidak berlaku pada domain mana pun berdasarkan route dan fitur aktif yang diaudit saat ini.

## Struktur domain

Setiap domain mengikuti pola folder yang sama. Folder `Models/` digunakan untuk model yang dimiliki khusus oleh domain tersebut; model lintas-domain tetap berada di `app/Models`. Folder lain dapat tetap kosong sampai fitur domain terkait diimplementasikan. `Routes/web.php` dan `Routes/api.php` adalah file kerangka dan tidak didaftarkan otomatis.

```text
app/Domains/
├── Authentication/
├── Administration/
├── Assignment/
├── Assessment/
├── Attendance/
├── ReportCard/
├── Finance/
└── Maintenance/
```

Isi setiap folder domain mengikuti pola berikut. Folder `Administration` memiliki controller dan service dashboard serta CRUD jabatan dan jenjang; domain lain tetap dapat berupa kerangka:

```text
<Domain>/
├── Models/
├── Controller/
├── Services/
├── Routes/
│   ├── web.php
│   └── api.php
└── arsitektur.md
```

View dikelompokkan menurut domain, bukan menurut role atau jabatan:

```text
resources/views/
├── Authentication/
├── Administration/
├── Assignment/
├── Assessment/
├── Attendance/
├── ReportCard/
├── Finance/
└── Maintenance/
```

Halaman lintas peran tetap berada di domain yang mengelola proses bisnisnya. Layout dan komponen bersama tetap menggunakan lokasi bersama yang sudah ada.

## Alur dan batas tanggung jawab

Alur request adalah Routes, middleware, Controller, validasi request, Services, lalu Model atau akses data yang sesuai. Controller mengoordinasikan request dan response; Services memuat aturan bisnis. File route domain tidak aktif otomatis dan baru berjalan setelah didaftarkan secara eksplisit. `Authentication/Routes/web.php` dimuat oleh `routes/auth.php`, sedangkan `Administration/Routes/web.php` dimuat dari `routes/web.php` dalam middleware autentikasi dan perubahan password pertama kali.

Model yang hanya digunakan satu domain ditempatkan di `<Domain>/Models`; model bersama tetap berada di `app/Models` dan tidak perlu dipindahkan hanya demi struktur folder. `Administration/Models/Jabatan.php` dan `Administration/Models/Jenjang.php` menjadi contoh model milik satu domain. Penetapan relasi pengguna ke jenjang melalui `user_jenjang` dimiliki Administration; pembuatan akun dan pengelolaan role tetap dimiliki Authentication. Master jabatan mengelola katalog tanggung jawab operasional dan tidak menggantikan role atau relasi penugasan akademik.

## Registry domain dan permission Spatie

Halaman Data Role menyediakan CRUD melalui modal dan menampilkan permission yang benar-benar terdaftar, dikelompokkan menurut domain. Registry metadata aplikasi berada di `config/domain_registry.php`, dengan satu entri per domain, label Bahasa Indonesia, dan permission lintas domain dipisahkan:

```php
return [
    'cross_domain_permissions' => [
        'dashboard.view',
    ],
    'domains' => [
        'authentication' => [
            'label' => 'Autentikasi',
            'status' => 'active',
            'description' => 'Akun dan autentikasi pengguna.',
            'permissions' => [
                'users.view',
                // Nama permission lain yang telah terdaftar.
            ],
        ],
    ],
];
```

Setiap entri domain menggunakan `label`, `status` (`active`, `planned`, atau `maintenance`), `description`, dan daftar `permissions`. Label tampilan setiap permission berada pada `permission_labels`. `cross_domain_permissions` secara eksplisit menampung izin yang berlaku lintas domain, saat ini `dashboard.view`. Registry hanya mengelompokkan dan menjelaskan kesiapan domain. Registry tidak membuat permission, memberi atau mencabut permission dari role, maupun mengubah akses route. Sumber checklist adalah permission Spatie yang benar-benar terdaftar dengan guard `web`; registry hanya menentukan kelompok dan label tampilannya. Permission yang belum dipetakan tetap ditampilkan dalam kelompok khusus agar tidak hilang diam-diam.

Pengubahan grants memerlukan `roles.assign-permissions` selain izin `roles.create` atau `roles.update`; tanpa izin tersebut, metadata role tetap dapat dikelola tanpa mengubah grants. Role sistem dan role yang masih digunakan tidak dapat dihapus. RPP dan Kehadiran belum memiliki permission aktif. Domain Keuangan juga belum aktif dan sengaja tidak ditampilkan dalam checklist Role sampai dirancang.

Pemetaan berikut mencakup seluruh 39 nama permission yang sudah dicantumkan dalam `PermissionSeeder`; nama tidak diubah. Status adalah status implementasi domain, bukan status atau grant permission:

| Domain | Permission yang dikelompokkan |
|---|---|
| Authentication | `users.view`, `users.create`, `users.update`, `users.delete`, `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `roles.assign-permissions` |
| Administration | `positions.view`, `positions.create`, `positions.update`, `positions.delete`, `levels.view`, `levels.create`, `levels.update`, `levels.delete`, `teachers.view`, `teachers.create`, `teachers.update`, `teachers.delete`, `students.view`, `students.create`, `students.update`, `students.delete`, `academic-years.manage`, `semesters.manage` |
| Assignment | `assignments.manage` |
| Assessment | `grades.view`, `grades.create`, `grades.update` |
| Attendance | Belum ada permission |
| ReportCard | `report-cards.view`, `report-cards.generate`, `report-cards.validate` |
| Maintenance | `backups.view`, `backups.create`, `backups.download`, `backups.restore` |
| Finance | Belum ada permission |
| Lintas domain | `dashboard.view` |

Pembagian `academic-years.manage` dan `semesters.manage` ke Administration mengikuti tanggung jawab data referensi akademik pada domain tersebut; `assignments.manage` tetap berada di Assignment. `dashboard.view` merupakan izin lintas domain, bukan bagian khusus Authentication.

Pengujian membandingkan registry dengan daftar permission dari `PermissionSeeder` untuk memastikan permission baru yang belum dikelompokkan terlihat. Role tetap menyimpan grants melalui relasi Spatie yang sudah ada. Perubahan status domain tidak mengubah grants atau membuat fitur dan route tersedia.

## Otorisasi dan lingkup data

Role, jabatan, permission, status domain, dan lingkup data adalah konsep berbeda. Permission menentukan jenis tindakan yang diizinkan; status domain menjelaskan kesiapan fitur; pemeriksaan lingkup membatasi data berdasarkan sekolah, semester, rombel, dan penugasan. Semua pemeriksaan akses harus dilakukan di server, bukan hanya dengan menyembunyikan menu.

Untuk Maintenance, backup hanya dapat diminta oleh user berizin IT Support Yayasan, dicatat dengan status, dan disimpan di private storage. Kredensial MySQL tidak diteruskan sebagai argumen proses. Restore belum tersedia; proses restore tetap memerlukan pengamanan dan persetujuan operasional yang jelas.

## Konsistensi database dan implementasi bertahap

Migration aktif dan database yang digunakan menjadi acuan struktur tabel. Nama tabel atau fitur yang tercantum dalam rancangan belum dianggap tersedia sebelum diverifikasi. Jangan menjalankan migration atau mengubah schema sebagai akibat dari scaffolding ini.

Finance tetap kosong sampai masuk ruang lingkup pengembangan. Domain lain juga hanya berisi struktur awal; implementasi berikutnya harus menjaga fitur berjalan, data historis, dan aturan akses. Dokumentasi domain perlu diperbarui saat tanggung jawab atau implementasi berubah.