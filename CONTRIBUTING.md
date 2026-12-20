# Panduan Kontribusi (`CONTRIBUTING.md`)

Dokumen ini mengatur standar penggunaan Git untuk proyek kelompok agar riwayat perubahan konsisten, mudah diaudit, dan memudahkan proses kolaborasi serta *code review*.

## 1. Konvensi Penamaan Branch
Gunakan format berikut saat membuat *branch* baru:
`<type>/<short-description>`

Aturan penulisan *branch*:
- Gunakan huruf kecil semua.
- Gunakan tanda hubung (`-`) sebagai pemisah kata (hindari spasi atau *underscore* `_`).
- Tulis deskripsi singkat dan deskriptif (maksimal sekitar 50 karakter).
- Sertakan nomor tiket/isu bila tersedia, misalnya `feature/123-user-login`.

Tipe *branch* yang digunakan:
- `feature/`: pengembangan fitur baru
- `fix/`: perbaikan *bug*
- `hotfix/`: perbaikan darurat pada *production*
- `refactor/`: perbaikan struktur kode tanpa mengubah perilaku utama
- `docs/`: perubahan dokumentasi
- `test/`: penambahan atau perbaikan *test*
- `chore/`: tugas pemeliharaan rutin / *maintenance*

## 2. Standar Commit Message (Conventional Commits)
Gunakan format *Conventional Commits*:
`<type>(<scope>): <subject>`

`<body>` (opsional)

`<footer>` (opsional)

Aturan penulisan *commit*:
- *Subject* diawali huruf kecil dan tidak diakhiri titik (`.`).
- Gunakan *imperative mood* (contoh: `add`, `fix`, `update`).
- Panjang *subject* maksimal 50 karakter dan setiap baris *body* maksimal 72 karakter.
- Pisahkan *subject* dan *body* dengan satu baris kosong.
- Cantumkan referensi isu di bagian *footer* bila relevan (contoh: `Closes #123` atau `Refs: #456`).

## 3. Alur Kerja, Pull Request (PR), dan Code Review
1. Tarik perubahan terbaru (`pull` atau `rebase`) dari *branch* utama sebelum membuat *branch* baru.
2. Buat *branch* sesuai standar dari *branch* target yang disepakati tim.
3. Lakukan *commit* kecil dan atomik (satu *commit* untuk satu tujuan).
4. *Push* *branch* ke repositori jarak jauh lalu buka *Pull Request* (PR).
5. Format judul PR mengikuti standar *commit*: `<type>(<scope>): <subject>`, sertakan deskripsi, *checklist*, dan referensi isu, serta jaga ukuran PR tetap kecil/terfokus.
6. Lakukan *self-review* sebelum meminta *review*; *reviewer* memberikan umpan balik konstruktif dengan label seperti `blocking:`, `nit:`, `question:`, atau `praise:`.
7. Jangan melakukan *merge* tanpa *approval* dan status pengecekan yang lulus; hapus *branch* setelah proses *merge* selesai.