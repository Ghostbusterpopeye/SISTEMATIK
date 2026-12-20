import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:pretest_posttest_app/fitur/mesin_tes/services/api_quiz.dart';
import 'package:pretest_posttest_app/fitur/mesin_tes/models/soal.dart';
import 'package:pretest_posttest_app/inti/layanan/klien_dio.dart';
import 'package:pretest_posttest_app/inti/layanan/sesi_pengguna.dart';

class _AdapterPalsu implements HttpClientAdapter {
  _AdapterPalsu(this.penanganRequest);

  final Future<ResponseBody> Function(RequestOptions, String?) penanganRequest;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final potongan = <int>[];
    if (requestStream != null) {
      await for (final chunk in requestStream) {
        potongan.addAll(chunk);
      }
    }
    final body = potongan.isEmpty ? null : utf8.decode(potongan);
    return penanganRequest(options, body);
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  test('submit quiz mengirim token dan kunci pilihan dari opsi terpilih',
      () async {
    await SesiPengguna.simpan(
      token: 'token-tes',
      pengguna: const {'nama_lengkap': 'Siswa Tes'},
      kedaluwarsa: DateTime.now().add(const Duration(days: 30)),
    );

    final adapterAsli = KlienDio.instance.httpClientAdapter;
    String? requestPath;
    Map<String, dynamic>? requestBody;
    KlienDio.instance.httpClientAdapter =
        _AdapterPalsu((options, body) async {
      requestPath = options.uri.path;
      expect(options.headers['Authorization'], 'Bearer token-tes');
      expect(options.headers['Accept'], 'application/json');
      requestBody = jsonDecode(body!) as Map<String, dynamic>;
      return ResponseBody.fromString(
        jsonEncode({'benar': 1, 'total': 1, 'total_poin': 100}),
        200,
        headers: {
          'content-type': ['application/json'],
        },
      );
    });

    addTearDown(() async {
      KlienDio.instance.httpClientAdapter = adapterAsli;
      await SesiPengguna.hapus();
    });

    final quiz = LayananQuiz();
    final soal = Soal.fromApiJson({
      'id_soal': 17,
      'pertanyaan': 'Pertanyaan?',
      'choices': {
        'b': 'Opsi yang tampil pertama',
        'a': 'Opsi berikutnya',
        'c': 'Opsi ketiga',
        'd': 'Opsi keempat',
      },
    });

    final hasil = await quiz.kirimJawaban(
      idQuiz: 4,
      soal: [soal],
      jawaban: [0],
    );

    expect(soal.pilihan.first, 'Opsi yang tampil pertama');
    expect(requestPath, endsWith('/api/siswa/quiz/4'));
    expect(requestBody, {
      'jawaban': {'17': 'b'},
    });
    expect(hasil.totalPoin, 100);
  });
}
