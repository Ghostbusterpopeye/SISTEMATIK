import 'package:flutter/foundation.dart';

/// Konfigurasi alamat dasar API Laravel.
class KonfigurasiApi {
  KonfigurasiApi._();

  static const String _alamatDariDefine =
      String.fromEnvironment('API_BASE_URL');

  // Alamat server produksi utama
  static const String _alamatServerDefault =
      'https://sistematik.wstif-polije.com/api';

  /// Alamat dasar API yang dipakai seluruh layanan.
  ///
  /// Prioritas:
  /// 1. `--dart-define=API_BASE_URL=...` (jika ingin override ke lokal/staging saat `flutter run`)
  /// 2. Server produksi (`https://sistematik.wstif-polije.com/api`)
  static String get alamatDasar {
    final alamat = _alamatDariDefine.isNotEmpty
        ? _alamatDariDefine
        : _alamatServerDefault;

    return alamat.endsWith('/')
        ? alamat.substring(0, alamat.length - 1)
        : alamat;
  }

  /// Menormalkan URL foto profil agar selalu dapat diakses dari platform
  /// yang aktif (menyematkan host produksi jika URL berbentuk path relatif,
  /// atau mengganti host localhost/127.0.0.1 mengikuti base API).
  static String? perbaikiUrlFoto(String? url) {
    if (url == null || url.trim().isEmpty) return null;
    final trimmed = url.trim();
    final uri = Uri.tryParse(trimmed);
    if (uri == null) return trimmed;

    // Jika path relatif (misal: /api/siswa/foto/... atau /storage/...), tempelkan alamat host
    if (!uri.hasScheme) {
      final base = alamatDasar.replaceAll(RegExp(r'/api/?$'), '');
      final cleanPath = trimmed.startsWith('/') ? trimmed : '/$trimmed';
      return '$base$cleanPath';
    }

    // Jika URL mengarah ke localhost/127.0.0.1 tapi base API sudah memakai
    // domain eksternal, ganti scheme, host, dan port mengikuti base API.
    final baseApiUri = Uri.parse(alamatDasar);
    if ((uri.host == 'localhost' || uri.host == '127.0.0.1') &&
        (baseApiUri.host != 'localhost' && baseApiUri.host != '127.0.0.1')) {
      return uri.replace(
        scheme: baseApiUri.scheme,
        host: baseApiUri.host,
        port: baseApiUri.hasPort ? baseApiUri.port : null,
      ).toString();
    }

    return trimmed;
  }
}