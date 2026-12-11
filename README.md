# Panduan Penggunaan SIARSIP KUATHAN
## Sistem Informasi Pengelolaan Arsip Digital Kedinasan
### Direktorat Jenderal Kekuatan Pertahanan - Kementerian Pertahanan Republik Indonesia

---

## 1. Deskripsi Sistem

SIARSIP KUATHAN merupakan platform manajemen dan repositori naskah dinas digital resmi di lingkungan Direktorat Jenderal Kekuatan Pertahanan (Ditjen Kuathan), Kementerian Pertahanan Republik Indonesia. Sistem ini berfungsi untuk memfasilitasi sentralisasi, pencarian, pratinjau, dan pengunduhan arsip kedinasan yang terstruktur berdasarkan Tahun Anggaran (T.A.) serta klasifikasi dokumen secara aman dan terintegrasi.

Dokumen ini memuat panduan operasional penggunaan sistem bagi seluruh personel pengguna dan administrator arsip.

---

## 2. Peran dan Hak Akses Pengguna

Sistem menyediakan tiga role. Role `Admin` dan `User` hanya mengelompokkan akun; hak atas fitur ditentukan oleh permission yang diberikan langsung kepada masing-masing pengguna.

| Peran (Role) | Ruang Lingkup Wewenang |
| :--- | :--- |
| **Super Admin** | Dapat melakukan semua tindakan tanpa perlu diberi permission satu per satu. |
| **Admin** | Tidak otomatis mendapat akses fitur dari role. Permission seperti mengelola pengguna, arsip, atau upload ditetapkan per akun. |
| **User** | Tidak otomatis mendapat akses fitur dari role. Permission ditetapkan per akun, sama seperti Admin. |

Karena permission melekat pada pengguna, dua akun dengan role yang sama dapat memiliki hak akses berbeda. Pengguna yang memiliki permission `manage_users` dapat mengatur role dan permission akun lain, tetapi hanya Super Admin yang dapat memberikan role Super Admin atau permission `manage_users`.

---

## 3. Tata Cara Penggunaan Sistem

### 3.1. Masuk ke Sistem (Autentikasi Pengguna)
1. Buka alamat peramban resmi portal SIARSIP KUATHAN.
2. Masukkan alamat surat elektronik (email) kedinasan dan kata sandi yang telah didaftarkan.
3. Klik tombol **Masuk** untuk memverifikasi kredensial dan membuka sesi kerja.

### 3.2. Dasbor Utama (Dashboard)
Setelah berhasil masuk, sistem menampilkan halaman Dasbor yang memuat:
- **Statistik Ringkas:** Jumlah total dokumen aktif, ketersediaan direktori Tahun Anggaran, serta rekapitulasi status pengajuan berkas.
- **Menu Navigasi:**
  - **Dasbor:** Halaman ikhtisar data dan pintasan cepat.
  - **Arsip:** Akses utama menuju repositori dokumen per tahun anggaran.
  - **Pengajuan / Upload:** Modul pengunggahan dan pemantauan status berkas usulan.
  - **Panduan:** Panduan operasional SIARSIP dengan opsi unduh PDF.
  - **Manajemen Pengguna:** Panel pengaturan hak akses, tersedia bagi Super Admin dan pengguna yang memiliki permission `manage_users`.
  - **Menu Profil:** Akses pengaturan akun personel dan tombol keluar (*logout*).

### 3.3. Penelusuran Direktori Arsip Tahunan
Untuk membuka dan memeriksa berkas berdasarkan periode anggaran:
1. Pilih menu **Arsip** pada navigasi utama.
2. **Pilih Tahun Anggaran:** Klik pada panel tahun anggaran yang dituju (misal: *T.A. 2024*, *T.A. 2025*, atau *T.A. 2026*).
3. **Pilih Kelompok / Tipe Berkas:** Tentukan rumpun arsip yang diinginkan (contoh: *Surat Kedinasan*, *Laporan Kinerja*, *Dokumen Perencanaan*).
4. **Pilih Klasifikasi Dokumen:** Tentukan subklasifikasi spesifik (contoh: *Renja*, *Lakip*, *Renstra*, *Surat Perintah*, *Nota Dinas*).
5. Sistem akan menampilkan tabel daftar dokumen yang terdaftar pada klasifikasi tersebut.

### 3.4. Pencarian dan Penyaringan Cepat (Search)
1. Pada halaman daftar arsip, gunakan kotak pencarian (*Search Bar*) di bagian atas tabel.
2. Masukkan kata kunci pencarian, seperti:
   - Judul atau perihal naskah dinas.
   - Nomor resmi surat atau kode klasifikasi berkas.
3. Daftar tabel akan menyaring hasil secara *real-time* tanpa perlu memuat ulang peramban.

### 3.5. Pratinjau dan Pengunduhan Dokumen
Setiap baris dokumen pada tabel arsip menyediakan dua fungsi tindakan:
- **Pratinjau Dokumen:**
  - Klik tombol **Pratinjau** untuk membaca isi naskah dinas secara langsung di dalam peramban web (*in-app document viewer*).
  - Personel dapat memeriksa isi dan keabsahan dokumen tanpa harus mengunduh file ke perangkat lokal.
- **Unduh Dokumen:**
  - Klik tombol **Unduh** untuk menyimpan salinan berkas fisik (format PDF/Office) ke media penyimpanan komputer Anda.

### 3.6. Alur Pengajuan Unggah Arsip Baru
Pengguna dengan permission `create_archive` atau `upload-dokumen` dapat mengajukan berkas melalui langkah berikut:
1. Buka menu **Upload** atau klik tombol **Ajukan Arsip Baru**.
2. Lengkapi formulir metadata berkas:
   - **Judul Dokumen:** Cantumkan perihal atau judul resmi dokumen kedinasan.
   - **Nomor Naskah Dinas:** Masukkan nomor surat resmi yang tercetak pada naskah.
   - **Tahun Anggaran (T.A.):** Pilih periode tahun anggaran yang bersesuaian.
   - **Tipe dan Klasifikasi:** Tentukan rumpun klasifikasi arsip yang tepat.
   - **Lampiran Berkas:** Unggah berkas dokumen (format standar PDF, dengan keterbacaan yang jelas).
   - **Keterangan:** Tambahkan informasi catatan ringkas jika diperlukan.
3. Klik tombol **Kirim Pengajuan**.
4. Berkas akan tercatat dengan status **Pending (Menunggu Persetujuan)**. Progres peninjauan dapat dipantau melalui tabel riwayat pengajuan.

### 3.7. Verifikasi dan Persetujuan Dokumen
Pengguna dengan permission `approve_archive` atau `manage-arsip` dapat memverifikasi keabsahan data sebelum naskah dinas dipublikasikan ke katalog umum:
1. Buka menu **Antrean Pengajuan** pada modul Upload.
2. Pilih berkas yang berstatus *Pending* untuk memeriksa metadata dan meninjau isi lampiran berkas.
3. Ambil tindakan:
   - **Setujui (Approve):** Berkas dinyatakan valid dan secara otomatis dipindahkan ke direktori arsip publik sesuai tahun dan klasifikasinya.
   - **Tolak (Reject):** Berkas ditolak apabila ditemukan ketidaksesuaian data atau salah klasifikasi, disertai catatan alasan penolakan agar staf pengusul dapat memperbaikinya.

### 3.8. Pengelolaan Pengguna dan Wewenang
1. Buka menu **Pengguna (Users)**.
2. Super Admin atau pengguna dengan permission `manage_users` dapat meninjau akun.
3. Tetapkan satu role (`Super Admin`, `Admin`, atau `User`) dan pilih permission langsung untuk akun tersebut.
4. Akun non-Super Admin tidak dapat memberikan role Super Admin atau permission `manage_users`.
5. Simpan perubahan untuk memperbarui hak akses pengguna terkait.

### 3.9. Pengaturan Profil dan Keamanan Akun
1. Klik nama pengguna pada sudut kanan atas bilah navigasi, kemudian pilih menu **Profil**.
2. Personel dapat:
   - Memperbarui data identitas nama dan kontak kedinasan.
   - Mengubah kata sandi secara berkala guna memastikan standar keamanan informasi terpenuhi.
3. Klik tombol **Simpan** untuk menerapkan perubahan.

### 3.10. Panduan Penggunaan
Buka menu **Panduan** pada navigasi sistem untuk melihat alur penggunaan SIARSIP. Pilih **Unduh PDF** untuk mengunduh salinan panduan. Ketentuan penamaan berkas dan retensi tetap mengikuti SOP resmi unit kerja.

---

## 4. Ketentuan Keamanan dan Integritas Informasi

1. **Kerahasiaan Dokumen:** Seluruh dokumen kedinasan yang tersimpan dalam sistem ini bersifat kedinasan dan wajib dijaga kerahasiaannya sesuai ketentuan peraturan perundang-undangan yang berlaku.
2. **Kredensial Akun:** Setiap personel bertanggung jawab penuh atas keamanan akun dan kata sandi masing-masing. Dilarang memindahtangankan kredensial kepada pihak yang tidak berhak.
3. **Pengakhiran Sesi (Logout):** Wajib mengakhiri sesi kerja dengan menekan tombol **Keluar (Log Out)** setelah selesai beraktivitas, khususnya apabila mengakses sistem melalui perangkat kerja bersama.
