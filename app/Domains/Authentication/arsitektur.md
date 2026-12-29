# Domain Authentication

Mengelola akun, autentikasi, role, permission, dan alur perubahan password sesuai kebijakan aplikasi.

## Batasan

- Integrasi mengikuti konfigurasi Laravel Breeze dan Spatie yang sudah aktif.
- Domain ini tidak membuat ulang autentikasi atau mengubah skema role.
- Otorisasi data spesifik tetap membutuhkan pemeriksaan lingkup di server.

## Struktur

`Routes/web.php` dimuat melalui `routes/auth.php` yang disertakan dari `routes/web.php`. Route web autentikasi tetap menggunakan controller pada `app/Http/Controllers/Auth`; controller tersebut belum dipindahkan ke folder domain. Manajemen pengguna dan role berada pada domain ini. Model Spatie Role dikonfigurasi dari `Authentication/Models/Role`, sedangkan `Routes/api.php` masih kerangka dan tidak didaftarkan.

CRUD Role aktif pada route `/it-support/roles` dengan modal tambah, ubah, dan hapus. Checklist menampilkan permission `web` yang benar-benar terdaftar, dikelompokkan menurut registry domain. Pengaturan grants memerlukan `roles.assign-permissions`; otorisasi route tetap memakai permission server-side. Role sistem dan role yang masih digunakan tidak dapat dihapus. Registry juga menampilkan permission baru yang belum terpetakan agar tidak tersembunyi.