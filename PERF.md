# Catatan Performa

Catatan ini merekam optimasi dan eksperimen performa. Klaim dampak hanya dianggap terukur jika angka benchmark dicantumkan.

| Perubahan | Area yang dituju | Status | Catatan |
|---|---|---|---|
| Cache hasil daftar Google Drive | Listing arsip di `ArchiveFileController` dan `GoogleDriveService` | Dipertahankan | Controller menyimpan hasil listing selama 5 menit; service menyimpan daftar file per folder selama 30 menit. Tujuannya mengurangi panggilan API berulang. Dampak performa belum dicatat dengan benchmark. |
