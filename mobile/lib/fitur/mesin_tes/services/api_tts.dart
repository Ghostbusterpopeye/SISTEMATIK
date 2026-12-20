import 'package:audioplayers/audioplayers.dart';
import 'package:dio/dio.dart';
import 'package:pretest_posttest_app/inti/konstanta/konfigurasi_api.dart';
import 'package:pretest_posttest_app/inti/layanan/klien_dio.dart';

class LayananTts {
  LayananTts({Dio? dio, AudioPlayer? player})
      : _dio = dio ?? KlienDio.instance,
        _player = player ?? AudioPlayer();

  final Dio _dio;
  final AudioPlayer _player;

  Future<void> ucapkan(String teks) async {
    if (teks.trim().isEmpty) return;
    final audio = await _dio.postBytes(
      KonfigurasiApi.tts,
      {'text': teks},
      tanganiSesiBerakhir: false,
    );
    await _player.play(BytesSource(audio, mimeType: 'audio/mpeg'));
  }

  Future<void> tutup() => _player.dispose();
}
