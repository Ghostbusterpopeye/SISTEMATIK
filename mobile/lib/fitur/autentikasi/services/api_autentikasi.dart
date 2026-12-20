import 'package:pretest_posttest_app/inti/konstanta/konfigurasi_api.dart';
import 'package:pretest_posttest_app/inti/layanan/cache_lokal.dart';
import 'package:pretest_posttest_app/inti/layanan/kesalahan_api.dart';
import 'package:pretest_posttest_app/inti/layanan/klien_dio.dart';
import 'package:pretest_posttest_app/inti/layanan/preferensi_lokal.dart';
import 'package:pretest_posttest_app/inti/layanan/sesi_pengguna.dart';
import 'package:pretest_posttest_app/fitur/autentikasi/models/hasil_login.dart';
import 'package:pretest_posttest_app/fitur/autentikasi/models/pengguna_siswa.dart';

/// Layanan komunikasi dengan endpoint autentikasi Laravel.
class LayananAutentikasi {
  const LayananAutentikasi();

  /// Login siswa menggunakan NISN dan password.
  Future<HasilLogin> masukSiswa({
    required String nisn,
    required String password,
  }) async {
    try {
      final data = await KlienDio.instance.postJson(
        KonfigurasiApi.loginSiswa,
        {
          'nisn': nisn,
          'password': password,
        },
        tanganiSesiBerakhir: false,
      );
      final dataPengguna = data['user'];
      final token = data['token'];

      if (token is String && dataPengguna is Map<String, dynamic>) {
        final pengguna = PenggunaSiswa.fromJson(dataPengguna);
        final kedaluwarsa = DateTime.tryParse(
              data['expires_at']?.toString() ?? '',
            )?.toLocal() ??
            DateTime.now().add(const Duration(days: 30));

        await SesiPengguna.simpan(
          token: token,
          pengguna: Map<String, dynamic>.from(dataPengguna),
          kedaluwarsa: kedaluwarsa,
        );

        return HasilLogin(
          token: token,
          pengguna: pengguna,
        );
      }

      throw const KesalahanApi('Login gagal. Silakan coba lagi.');
    } on FormatException {
      throw const KesalahanApi('Respons server tidak valid.');
    }
  }

  /// Mengambil profil terbaru dan memperbarui cache sesi.
  ///
  /// Dipakai saat aplikasi dibuka untuk memastikan token masih berlaku.
  Future<Map<String, dynamic>> ambilProfil({
    bool tanganiSesiBerakhir = false,
  }) async {
    final data = await KlienDio.instance.getJson(
      KonfigurasiApi.profilSiswa,
      tanganiSesiBerakhir: tanganiSesiBerakhir,
    );
    final dataPengguna = data['user'];

    if (dataPengguna is Map<String, dynamic>) {
      final pengguna = Map<String, dynamic>.from(dataPengguna);
      await SesiPengguna.perbaruiPengguna(pengguna);

      return pengguna;
    }

    final pesan = data['message'];
    throw KesalahanApi(
      pesan is String && pesan.isNotEmpty
          ? pesan
          : 'Profil siswa gagal diambil.',
    );
  }

  /// Logout: cabut token di server, hapus sesi lokal + cache + preferensi.
  Future<void> keluar() async {
    try {
      if (SesiPengguna.sudahMasuk) {
        await KlienDio.instance
            .postJson(
              KonfigurasiApi.logoutSiswa,
              const {},
              tanganiSesiBerakhir: false,
            )
            .timeout(const Duration(seconds: 8));
      }
    } catch (_) {
      // Abaikan kegagalan jaringan; sesi lokal tetap harus dihapus.
    } finally {
      await SesiPengguna.hapus();
      await CacheLokal.bersihkanSemuaCacheApi();
      await PreferensiLokal.bersihkanSemuaPreferensi();
    }
  }
}
