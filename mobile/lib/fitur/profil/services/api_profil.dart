import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:pretest_posttest_app/fitur/autentikasi/models/pengguna_siswa.dart';
import 'package:pretest_posttest_app/inti/konstanta/konfigurasi_api.dart';
import 'package:pretest_posttest_app/inti/layanan/klien_dio.dart';

class LayananProfil {
  LayananProfil({Dio? dio}) : _dio = dio ?? KlienDio.instance;

  final Dio _dio;

  Future<PenggunaSiswa> ambil() async {
    final response = await _dio.getJson(KonfigurasiApi.profilSiswa);
    return _pengguna(response);
  }

  Future<PenggunaSiswa> ubahNama(String nama) async {
    final response = await _dio.putJson(
      KonfigurasiApi.profilSiswa,
      {'nama_lengkap': nama},
    );
    return _pengguna(response);
  }

  Future<void> ubahPassword({
    required String lama,
    required String baru,
  }) async {
    await _dio.putJson(KonfigurasiApi.passwordProfilSiswa, {
      'password_lama': lama,
      'password_baru': baru,
      'password_baru_confirmation': baru,
    });
  }

  Future<String> unggahFoto({
    required String namaFile,
    required Uint8List bytes,
  }) async {
    final response = await _dio.postFile(
      KonfigurasiApi.fotoProfilSiswa,
      field: 'foto',
      filename: namaFile,
      bytes: bytes,
    );
    final url = response['foto_profile'];
    if (url is! String || url.isEmpty) {
      throw const FormatException('URL foto profil dari server tidak valid.');
    }
    return url;
  }

  Future<void> hapusFoto() async {
    await _dio.deleteJson(KonfigurasiApi.fotoProfilSiswa);
  }

  Future<void> keluar() async {
    await _dio.postJson(
      KonfigurasiApi.logoutSiswa,
      const {},
      tanganiSesiBerakhir: false,
    );
  }

  PenggunaSiswa _pengguna(Map<String, dynamic> response) {
    final user = response['user'];
    if (user is! Map<String, dynamic>) {
      throw const FormatException('Data profil dari server tidak valid.');
    }
    return PenggunaSiswa.fromJson(user);
  }
}
