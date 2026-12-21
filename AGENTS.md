# Panduan Kontribusi SI-Arsip

Panduan ini membantu contributor dan coding agent memahami struktur aplikasi, alur utama, serta cara memvalidasi perubahan. Untuk panduan penggunaan aplikasi, lihat `README.md`.

## Gambaran Proyek

SI-Arsip adalah aplikasi pengelolaan arsip berbasis Laravel 13, PHP 8.3+, Inertia.js, dan React. Aplikasi menyimpan metadata di database dan menggunakan Google Drive untuk berkas arsip. Role dan permission dikelola menggunakan Spatie Laravel Permission.

## Arah Arsitektur

Arsitektur bounded context direncanakan sebagai arah pengembangan SI-Arsip ke depannya; struktur kode saat ini belum dipisahkan berdasarkan bounded context. Untuk kontribusi sekarang, ikuti pola dan struktur yang sudah ada, jaga agar tanggung jawab tiap modul tetap jelas, dan hindari memindahkan banyak kode atau membuat abstraksi lintas modul sebelum batas konteks dan rencana migrasinya ditetapkan.

## Peta Kode

| Area | Lokasi |
| --- | --- |
| Rute web dan autentikasi | `routes/web.php`, `routes/auth.php` |
| Controller dan Form Request | `app/Http/Controllers/`, `app/Http/Requests/` |
| Model, enum, dan policy | `app/Models/`, `app/Enums/`, `app/Policies/` |
| Integrasi Google Drive | `app/Services/GoogleDriveService.php` |
| Middleware dan data Inertia bersama | `app/Http/Middleware/` |
| Halaman React | `resources/js/Pages/` |
| Komponen React bersama | `resources/js/Components/` |
| Skema dan data awal | `database/migrations/`, `database/seeders/`, `database/factories/` |
| Test PHPUnit | `tests/Feature/`, `tests/Unit/` |

### Alur Utama

- **Telusuri arsip:** rute `arsip.*` → `ArchiveYearController` atau `ArchiveFileController` → `GoogleDriveService` → halaman `resources/js/Pages/Arsip/`.
- **Ajukan dan proses upload:** `StoreUploadRequest` memvalidasi pengajuan → `UploadController` menyimpan metadata `PendingUpload` di database dan berkas sementara di `storage/app/private/uploads/pending` → admin menyetujui atau menolak → hanya berkas yang disetujui dikirim ke Google Drive. Database tetap menjadi sumber metadata, akun, dan audit log.
- **Folder Drive arsip:** folder induk ditetapkan melalui `GOOGLE_DRIVE_ROOT_FOLDER_ID`. Aplikasi membuat struktur `tahun/Surat Masuk atau Surat Keluar/Biasa, Terbatas, atau Rahasia`; ID folder tahun disimpan pada `archive_years.gdrive_folder_id`.
- **Kelola akun dan akses:** `UserController`, model `User`, seeder role/permission, dan middleware menentukan data serta tindakan yang tersedia bagi pengguna.
- Role yang tersedia hanya `Super Admin`, `Admin`, dan `User`. Permission diberikan langsung ke pengguna; role `Super Admin` melewati seluruh pemeriksaan Gate.

Ikuti pola yang sudah digunakan di modul terkait sebelum memperkenalkan abstraksi atau pendekatan baru. Periksa controller, request, komponen, dan test tetangga untuk contoh yang relevan.

## Konfigurasi VS Code dan Skills

- Simpan konfigurasi workspace yang aman untuk dibagikan di `.vscode/` seperti `settings.json`, `extensions.json`, dan `tasks.json`. File `.vscode` lain tetap diabaikan Git untuk mencegah konfigurasi lokal masuk ke repositori.
- Jangan menaruh skill di `.vscode/`: VS Code Copilot menggunakan `.github/skills/`, Codex menggunakan `.agents/skills/`, dan Claude menggunakan `.claude/skills/`.
- Skill di `.github/skills/` merupakan salinan kompatibilitas dari `.agents/skills/` untuk VS Code Copilot. Sinkronkan salinan tersebut jika skill bersama diperbarui.
- Konfigurasi MCP bersama disimpan di `.mcp.json` pada root repo, bukan `.vscode/`. Jangan menaruh API key atau token di file yang dilacak Git; gunakan mekanisme credential lokal.
- `AGENTS.md` adalah panduan proyek lintas agent; hindari membuat salinan instruksi yang berbeda tanpa kebutuhan khusus.

## Menyiapkan Lingkungan Lokal

Prasyarat: PHP sesuai `composer.json`, Composer, Node.js/npm, dan database lokal. Test dikonfigurasi untuk memakai SQLite in-memory.

1. Pasang dependensi: `composer install` dan `npm ci`.
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan konfigurasi database lokal.
3. Jalankan `php artisan key:generate` dan `php artisan migrate`.
4. Untuk akun contoh lokal, isi `SEED_DEMO_PASSWORD` dengan password lokal minimal 12 karakter, lalu jalankan `php artisan db:seed`. Seeder akun contoh menolak berjalan di production.
5. Untuk integrasi Google Drive, isi `GOOGLE_OAUTH_CLIENT_ID`, `GOOGLE_OAUTH_CLIENT_SECRET`, dan `GOOGLE_OAUTH_REDIRECT_URI`, lalu isi `GOOGLE_DRIVE_ROOT_FOLDER_ID` dengan ID folder induk arsip. Jalankan migrasi, kemudian hubungkan akun melalui tombol **Hubungkan Google Drive** di halaman Arsip. Refresh token disimpan terenkripsi di database. Jangan commit kredensial.
6. Jalankan aplikasi dengan `php artisan serve` dan `npm run dev`.

Untuk impor personel yang dijalankan secara eksplisit, simpan JSON lokal di `storage/app/private/personnel.json`, isi `SEED_USERS_PASSWORD`, lalu jalankan `php artisan seed:users`. Setiap record memuat `name`, `email`, `role`, dan `permissions` langsung untuk akun tersebut. Di production, perintah memerlukan `--force`; jangan pernah commit file JSON tersebut. Password awal dibagikan ke akun baru, jadi minta pengguna menggantinya setelah login.

Jika koneksi OAuth Google Drive belum tersimpan, `ArchiveFileController` menampilkan data contoh untuk halaman daftar arsip. Gunakan konfigurasi dan layanan palsu/mock dalam test; jangan mengandalkan layanan eksternal.

## Validasi Perubahan

- Semua test: `php artisan test --compact`
- Satu file test: `php artisan test --compact tests/Feature/NamaTest.php`
- Build frontend: `npm run build`
- Jika mengubah PHP, format dengan `vendor/bin/pint --dirty --format agent`

Tambahkan atau sesuaikan test untuk perilaku yang berubah. Untuk perubahan integrasi Google Drive, verifikasi hasil lokal dengan mock, bukan kredensial sungguhan atau koneksi jaringan.

## Arah Kontribusi Awal

Untuk contributor baru, mulailah dari perubahan kecil dengan batas perilaku yang jelas:

1. Tambahkan test feature untuk siklus upload: pengajuan, approval, dan rejection, termasuk kasus permission dan kegagalan layanan eksternal.
2. Tambahkan test untuk pengelolaan tahun arsip, terutama validasi dan hak akses.
3. Tingkatkan pengalaman halaman Arsip atau Upload dengan perubahan yang mengikuti pola komponen dan Inertia yang sudah ada.
4. Perbarui dokumentasi penggunaan jika perilaku aplikasi memang berubah.

Sebelum memilih pekerjaan, periksa test terkait dan kode terbaru. `PERF.md` dan `docs/archive/security-audit-2026-10-12.md` adalah catatan historis; verifikasi setiap klaim terhadap implementasi saat ini sebelum menjadikannya tugas.

## Batasan dan Kehati-hatian

- Jangan commit `.env`, kredensial Google, identifier akun layanan, dump database, atau data personel nyata. Simpan data lokal sensitif yang perlu dipertahankan hanya di `storage/app/private/`; gunakan data fiktif untuk factory dan test.
- Jangan mengubah dependency tanpa kebutuhan yang jelas dan persetujuan maintainer.
- Perlakukan perubahan pada role, permission, klasifikasi, upload, serta akses dan streaming arsip sebagai perubahan sensitif; pertahankan pemeriksaan otorisasi dan test regresinya.
- Hindari mengubah atau menghapus migrasi yang mungkin telah diterapkan di lingkungan bersama. Buat migrasi baru jika skema perlu berubah.
- Jangan menganggap catatan keamanan atau performa sebagai bukti kondisi kode sekarang; pastikan dahulu dengan implementasi dan test.
