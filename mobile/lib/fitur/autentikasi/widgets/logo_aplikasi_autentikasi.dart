import 'package:flutter/material.dart';
import 'package:pretest_posttest_app/inti/tema/warna_aplikasi.dart';

class LogoAplikasiAutentikasi extends StatelessWidget {
  final double ukuran;
  const LogoAplikasiAutentikasi({super.key, this.ukuran = 92});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: ukuran,
      height: ukuran,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
          BoxShadow(
            color: WarnaAplikasi.utama.withValues(alpha: 0.06),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: ClipOval(
        child: Image.asset(
          'assets/logo_aplikasi_s.png',
          width: ukuran,
          height: ukuran,
          fit: BoxFit.cover,
          errorBuilder: (context, error, stackTrace) {
            return Container(
              width: ukuran,
              height: ukuran,
              color: WarnaAplikasi.utama,
              child: const Center(
                child: Text(
                  'S',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 28,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}
