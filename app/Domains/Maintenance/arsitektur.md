# Domain Maintenance

Domain operasional untuk kebutuhan backup dan restore database oleh IT Support Yayasan.

## Status dan batasan

- Fitur backup manual dan unduh hanya tersedia untuk role `IT Support Yayasan`; masing-masing aksi juga memerlukan permission `backups.view`, `backups.create`, atau `backups.download`.
- Proses backup dijalankan pada queue `maintenance` dan menyimpan dump di disk `local` yang berakar di `storage/app/private`.
- Path binary `mysqldump` dapat diatur melalui `MYSQLDUMP_BINARY`; jika kosong, aplikasi mencari binary pada `PATH` dan direktori standar XAMPP Windows. Koneksi harus memakai variabel `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`, bukan `DB_URL`. File opsi sementara tidak memasukkan password ke argumen proses dan dihapus setelah proses selesai.
- File backup hanya dapat diunduh melalui route terautentikasi setelah statusnya selesai; file tetap berada di penyimpanan private dan diunduh dengan ekstensi `.mysql`. Retensi dan pengelolaan file lama belum diotomatisasi.
- Restore belum diimplementasikan. Proses restore berisiko mengganti data dan memerlukan pengamanan serta persetujuan operasional yang jelas.
- API routes belum didaftarkan karena belum ada endpoint API untuk domain ini.

## Struktur

`Controller/DatabaseBackupController.php`, `Services/DatabaseBackupService.php`, dan `Jobs/GenerateDatabaseBackup.php` menangani halaman riwayat, permintaan, dan pembuatan backup. `Routes/web.php` didaftarkan di dalam middleware autentikasi dan perubahan password pertama kali.

Worker backup dijalankan terpisah dengan `php artisan queue:work maintenance --queue=maintenance --timeout=3600 --tries=1`.