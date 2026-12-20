# SISTEMATIK
**Pengembangan Media Pembelajaran Digital Mata Pelajaran TIK Berbasis Website dan Mobile Application untuk Siswa SMKN 2 Jember**

[![Laravel CI](https://github.com/Ghostbusterpopeye/SISTEMATIK/actions/workflows/laravel-ci.yml/badge.svg)](https://github.com/Ghostbusterpopeye/SISTEMATIK/actions/workflows/laravel-ci.yml)
[![Flutter CI](https://github.com/Ghostbusterpopeye/SISTEMATIK/actions/workflows/flutter-ci.yml/badge.svg)](https://github.com/Ghostbusterpopeye/SISTEMATIK/actions/workflows/flutter-ci.yml)

> **Catatan:** Repository ini merupakan pengembangan dan pemeliharaan lanjutan mandiri (*fork*) dari proyek tim **SISTEMATIK**.

---

Monorepo proyek sistem pembelajaran online untuk siswa **SMKN 2 Jember**
(mata pelajaran **TIK** — Teknologi Informasi & Komunikasi): siswa mengerjakan
**Pre-Test** sebelum membuka materi dan **Post-Test** setelah belajar, lengkap
dengan leaderboard, sertifikat, serta bank soal yang dikelola guru/superadmin.

## Struktur Repository

```text
SISTEMATIK/
├── .github/workflows/    # GitHub Actions CI (Laravel & Flutter)
├── .husky/               # Git hooks (validasi commit-msg via Commitlint)
├── laravel/              # Backend + aplikasi web (Laravel, PHP 8.3, MySQL, Blade + Tailwind)
├── mobile/               # Aplikasi Flutter (terintegrasi REST API via Dio)
├── commitlint.config.js  # Konfigurasi standar Conventional Commits
├── package.json          # Konfigurasi Commitizen, Commitlint, dan Husky
└── README.md             # Dokumen ini
```

| Folder | Teknologi | Peran |
|--------|-----------|-------|
| [`laravel/`](./laravel/README.md) | Laravel 13, Sanctum, MySQL, Blade, Tailwind 4 | REST API + web (guru, siswa, superadmin) |
| [`mobile/`](./mobile/README.md) | Flutter / Dart, Dio | Aplikasi mobile siswa (Pre-Test, Post-Test, materi, sertifikat, TTS) |


## Peran Pengguna

| Peran | Guard | Hak Akses |
|-------|-------|-----------|
| **Superadmin** | `superadmin` | Kelola guru, siswa (import CSV), materi, quiz, dan soal |
| **Guru** | `guru` | Kelola materi, quiz (pretest/posttest + jadwal), soal, penerbitan sertifikat |
| **Siswa** | `siswa` | Portal materi, kerjakan pretest/posttest, leaderboard, sertifikat, profil |

## Fitur Utama

- Autentikasi terpisah per peran (session-based, middleware `role:*`).
- Materi + **preview dokumen** (PDF — lihat [`laravel/README.txt`](./laravel/README.txt)).
- Quiz Pre-Test & Post-Test: timer, poin, acak soal, **jadwal Post-Test** dengan penguncian waktu.
- **Leaderboard publik** (poin pretest/posttest per siswa, kelas, dan jurusan).
- Sertifikat: guru menerbitkan, siswa mengunduh.
- **REST API (Sanctum)** di `/api` untuk klien mobile: login, profil, materi, quiz, leaderboard, sertifikat, dan TTS.
- Fitur TTS (text-to-speech) khusus soal dengan cache audio.

## Cara Menjalankan

### Backend (Laravel)

```bash
cd laravel
composer install
cp .env.example .env          # sesuaikan kredensial MySQL
php artisan key:generate
php artisan migrate --seed    # termasuk akun demo (lihat laravel/README.md)
npm install && npm run build  # build Tailwind
php artisan serve             # http://127.0.0.1:8000
```

Atau satu perintah: `composer setup` (sudah mencakup install, env, migrate, build).

### Frontend (Flutter)

```bash
cd mobile
flutter pub get
# Default ke server produksi
flutter run

# Override ke server lokal (emulator Android)
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```

## Pengujian & CI/CD

Pengujian otomatis dijalankan melalui **GitHub Actions** pada setiap *push* dan *Pull Request* ke branch `main`. Untuk menjalankan secara lokal:

```bash
cd laravel && php artisan test    # feature tests (auth, role, quiz, leaderboard, dll.)
cd mobile   && flutter test       # widget/unit tests
```

## Alur Kontribusi (Git Workflow)

Repositori ini menggunakan **Conventional Commits** yang divalidasi secara otomatis oleh **Husky** dan **Commitlint**.

1. Install dependensi *tooling* di root folder (cukup sekali):
   ```bash
   npm install
   ```
2. Buat branch baru sesuai format `<prefix>/<deskripsi-singkat>` (misal: `feature/user-login`, `fix/api-timeout`, `docs/update-readme`).
3. Lakukan *commit* interaktif menggunakan **Commitizen**:
   ```bash
   git add .
   npm run commit
   ```
   *(Format: `<type>(<scope>): <subject>`, maksimal 50 karakter untuk header).*

## Dokumen Lain

- [`laravel/README.md`](./laravel/README.md) — panduan lengkap backend, API, dan akun demo.
- [`laravel/README.txt`](./laravel/README.txt) — patch fitur preview dokumen (LibreOffice).
- [`mobile/README.md`](./mobile/README.md) — arsitektur dan fitur aplikasi Flutter.
- [`mobile/CODING_STANDARD.md`](./mobile/CODING_STANDARD.md) — standar penamaan & struktur kode Flutter.
- [`mobile/REFACTOR_PROGRESS.md`](./mobile/REFACTOR_PROGRESS.md) — status refactor frontend Flutter.
