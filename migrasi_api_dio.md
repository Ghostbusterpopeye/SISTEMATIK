Lakukan migrasi HTTP client pada folder `mobile/` di proyek Flutter SISTEMATIK dari package `http` (`KlienApi`) ke `Dio` (`KlienDio`).

Konteks arsitektur saat ini:
- `mobile/lib/inti/konstanta/konfigurasi_api.dart`: pusat base URL menggunakan `KonfigurasiApi.alamatDasar` (mendukung override `--dart-define=API_BASE_URL=...`).
- `mobile/lib/inti/layanan/klien_dio.dart`: sudah ada tetapi belum lengkap (`baseUrl` masih memanggil `KonfigurasiApi.baseUrl` dan interceptor masih berupa komentar).
- `mobile/lib/inti/layanan/klien_api.dart`: masih menggunakan package `http` dengan dua gaya pemanggilan yang tumpang tindih (instance method dan static method).
- `mobile/lib/inti/layanan/api_tts.dart`: masih memanggil endpoint `POST /tts` menggunakan package `http`.
- `mobile/lib/inti/layanan/sesi_pengguna.dart`: menyimpan token autentikasi Sanctum (`SesiPengguna.token`).
- `mobile/lib/inti/layanan/navigasi_aplikasi.dart`: memiliki `NavigasiAplikasi.sesiBerakhir()` untuk auto-logout saat status 401.
- `mobile/lib/inti/layanan/kesalahan_api.dart`: model exception standar yang digunakan UI (`KesalahanApi`).

Tugas:
1. Perbaiki `mobile/lib/inti/konstanta/konfigurasi_api.dart`:
   - Hapus import yang tidak terpakai (`package:flutter/foundation.dart`).
   - Pertahankan `alamatDasar` dan `perbaikiUrlFoto`.
   - Tambahkan konstanta/getter endpoint API Laravel agar terpusat.

2. Perbaiki dan lengkapi `mobile/lib/inti/layanan/klien_dio.dart`:
   - Gunakan `BaseOptions` dengan `baseUrl: KonfigurasiApi.alamatDasar`, `connectTimeout: 15 detik`, `receiveTimeout: 20 detik`, dan header `Accept: application/json`.
   - Aktifkan `InterceptorsWrapper`:
     - `onRequest`: sisipkan `Authorization: Bearer <token>` dari `SesiPengguna.token` jika tersedia.
     - `onError`: panggil `NavigasiAplikasi.sesiBerakhir()` jika status HTTP adalah `401`.
   - Sediakan helper `tanganiError(DioException e)` yang mengubah error menjadi `KesalahanApi` dengan mengambil pesan validasi dari `errors` atau `message` respons Laravel.

3. Migrasikan `mobile/lib/inti/layanan/api_tts.dart` (`LayananTts`) agar mengambil audio biner MP3 (`ResponseType.bytes`) menggunakan `KlienDio.instance.post(...)` dan menghapus ketergantungan pada package `http`.

4. Cari seluruh file di `mobile/lib/` yang masih mengimpor `klien_api.dart` atau `package:http/http.dart`, lalu migrasikan pemanggilannya ke `KlienDio.instance` dengan penanganan error melalui `KlienDio.tanganiError`.

5. Setelah tidak ada lagi referensi ke `KlienApi` dan package `http`:
   - Hapus `mobile/lib/inti/layanan/klien_api.dart`.
   - Hapus dependency `http` dari `mobile/pubspec.yaml` (pastikan `dio` sudah terpasang).

6. Jalankan `flutter analyze` dan `flutter test` untuk memastikan tidak ada error maupun warning baru.

Batasan:
- Jangan ubah logika bisnis UI atau struktur folder yang tidak berkaitan dengan migrasi HTTP client.
- Lakukan perubahan secara bertahap dan laporkan daftar file yang diubah.