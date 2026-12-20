import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:pretest_posttest_app/inti/konstanta/konfigurasi_api.dart';
import 'package:pretest_posttest_app/inti/layanan/kesalahan_api.dart';
import 'package:pretest_posttest_app/inti/layanan/navigasi_aplikasi.dart';
import 'package:pretest_posttest_app/inti/layanan/sesi_pengguna.dart';

class KlienDio {
  KlienDio._();

  static const String kunciLewatiSesiBerakhir = 'lewatiSesiBerakhir';

  static final Dio instance = Dio(
    BaseOptions(
      baseUrl: KonfigurasiApi.alamatDasar,
      connectTimeout: const Duration(seconds: 15),
      receiveTimeout: const Duration(seconds: 20),
      headers: {'Accept': 'application/json'},
    ),
  )..interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          final token = SesiPengguna.token;
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          return handler.next(options);
        },
        onError: (error, handler) async {
          final lewatiSesiBerakhir =
              error.requestOptions.extra[kunciLewatiSesiBerakhir] == true;
          if (error.response?.statusCode == 401 && !lewatiSesiBerakhir) {
            await NavigasiAplikasi.sesiBerakhir();
          }
          return handler.next(error);
        },
      ),
    );

  /// Mengubah DioException menjadi KesalahanApi agar pesan error seragam di UI.
  static KesalahanApi tanganiError(DioException e) {
    final statusCode = e.response?.statusCode;

    if (e.type == DioExceptionType.connectionTimeout ||
        e.type == DioExceptionType.receiveTimeout ||
        e.type == DioExceptionType.sendTimeout) {
      return const KesalahanApi('Server terlalu lama merespons. Coba lagi.');
    }

    final data = _normalisasiData(e.response?.data);
    if (data != null) {
      final errors = data['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) {
          return KesalahanApi(
            first.first.toString(),
            statusCode: statusCode,
          );
        }
        if (first != null && first.toString().isNotEmpty) {
          return KesalahanApi(first.toString(), statusCode: statusCode);
        }
      }
      final message = data['message'];
      if (message is String && message.isNotEmpty) {
        return KesalahanApi(message, statusCode: statusCode);
      }
    }

    if (statusCode != null) {
      return KesalahanApi(
        'Permintaan gagal ($statusCode).',
        statusCode: statusCode,
      );
    }

    return const KesalahanApi(
      'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.',
    );
  }

  static Map<String, dynamic>? _normalisasiData(dynamic data) {
    if (data is Map<String, dynamic>) return data;
    if (data is Map) return Map<String, dynamic>.from(data);
    if (data is List<int>) {
      try {
        return _normalisasiData(jsonDecode(utf8.decode(data)));
      } catch (_) {
        return null;
      }
    }
    if (data is String && data.trim().isNotEmpty) {
      try {
        return _normalisasiData(jsonDecode(data));
      } catch (_) {
        return null;
      }
    }
    return null;
  }
}

extension PermintaanKlienDio on Dio {
  Future<Map<String, dynamic>> getJson(
    String path, {
    Map<String, dynamic>? queryParameters,
    bool tanganiSesiBerakhir = true,
  }) async {
    final response = await _kirimPermintaan(
      () => get<dynamic>(
        path,
        queryParameters: queryParameters,
        options: _opsi(tanganiSesiBerakhir: tanganiSesiBerakhir),
      ),
    );
    return _bacaJson(response);
  }

  Future<Map<String, dynamic>> postJson(
    String path,
    Map<String, dynamic> body, {
    bool tanganiSesiBerakhir = true,
  }) async {
    final response = await _kirimPermintaan(
      () => post<dynamic>(
        path,
        data: body,
        options: _opsi(tanganiSesiBerakhir: tanganiSesiBerakhir),
      ),
    );
    return _bacaJson(response);
  }

  Future<Map<String, dynamic>> putJson(
    String path,
    Map<String, dynamic> body, {
    bool tanganiSesiBerakhir = true,
  }) async {
    final response = await _kirimPermintaan(
      () => put<dynamic>(
        path,
        data: body,
        options: _opsi(tanganiSesiBerakhir: tanganiSesiBerakhir),
      ),
    );
    return _bacaJson(response);
  }

  Future<Map<String, dynamic>> deleteJson(
    String path, {
    bool tanganiSesiBerakhir = true,
  }) async {
    final response = await _kirimPermintaan(
      () => delete<dynamic>(
        path,
        options: _opsi(tanganiSesiBerakhir: tanganiSesiBerakhir),
      ),
    );
    return _bacaJson(response);
  }

  Future<Uint8List> getBytes(
    String path, {
    bool tanganiSesiBerakhir = true,
  }) async {
    final response = await _kirimPermintaan(
      () => get<dynamic>(
        path,
        options: _opsi(
          tanganiSesiBerakhir: tanganiSesiBerakhir,
          responseType: ResponseType.bytes,
        ),
      ),
    );
    return _bacaBytes(response);
  }

  Future<Uint8List> postBytes(
    String path,
    Map<String, dynamic> body, {
    bool tanganiSesiBerakhir = true,
  }) async {
    final response = await _kirimPermintaan(
      () => post<dynamic>(
        path,
        data: body,
        options: _opsi(
          tanganiSesiBerakhir: tanganiSesiBerakhir,
          responseType: ResponseType.bytes,
        ),
      ),
    );
    return _bacaBytes(response);
  }

  Future<Map<String, dynamic>> postFile(
    String path, {
    required String field,
    required String filename,
    required Uint8List bytes,
    Map<String, String> fields = const {},
    bool tanganiSesiBerakhir = true,
  }) async {
    final formData = FormData.fromMap({
      ...fields,
      field: MultipartFile.fromBytes(bytes, filename: filename),
    });
    final response = await _kirimPermintaan(
      () => post<dynamic>(
        path,
        data: formData,
        options: _opsi(tanganiSesiBerakhir: tanganiSesiBerakhir),
      ),
    );
    return _bacaJson(response);
  }
}

Options _opsi({
  bool tanganiSesiBerakhir = true,
  ResponseType? responseType,
}) {
  return Options(
    responseType: responseType,
    extra: {
      if (!tanganiSesiBerakhir) KlienDio.kunciLewatiSesiBerakhir: true,
    },
  );
}

Future<Response<dynamic>> _kirimPermintaan(
  Future<Response<dynamic>> Function() kirim,
) async {
  try {
    return await kirim();
  } on DioException catch (e) {
    throw KlienDio.tanganiError(e);
  }
}

Map<String, dynamic> _bacaJson(Response<dynamic> response) {
  final data = response.data;
  if (data == null) return <String, dynamic>{};
  if (data is Map<String, dynamic>) return data;
  if (data is Map) return Map<String, dynamic>.from(data);
  if (data is String) {
    final teks = data.trim();
    if (teks.isEmpty) return <String, dynamic>{};
    final decoded = jsonDecode(teks);
    if (decoded is Map<String, dynamic>) return decoded;
    if (decoded is Map) return Map<String, dynamic>.from(decoded);
  }
  throw const KesalahanApi('Format respons server tidak valid.');
}

Uint8List _bacaBytes(Response<dynamic> response) {
  final data = response.data;
  if (data is Uint8List) return data;
  if (data is List<int>) return Uint8List.fromList(data);
  if (data is List) return Uint8List.fromList(data.cast<int>());
  throw const KesalahanApi('Respons berkas dari server tidak valid.');
}
