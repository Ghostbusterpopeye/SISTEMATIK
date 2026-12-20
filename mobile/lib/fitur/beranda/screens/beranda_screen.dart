import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:pretest_posttest_app/inti/konstanta/konfigurasi_api.dart';
import 'package:pretest_posttest_app/inti/layanan/kesalahan_api.dart';
import 'package:pretest_posttest_app/inti/tema/warna_aplikasi.dart';
import 'package:pretest_posttest_app/inti/layanan/sesi_pengguna.dart';
import 'package:pretest_posttest_app/inti/widgets/navigasi_bawah.dart';
import 'package:pretest_posttest_app/fitur/materi/services/api_materi.dart';
import 'package:pretest_posttest_app/fitur/materi/models/model_materi.dart';
import 'package:pretest_posttest_app/fitur/materi/screens/buka_materi_screen.dart';
import 'package:pretest_posttest_app/fitur/pretest/screens/pretest_screen.dart';
import 'package:pretest_posttest_app/fitur/posttest/screens/posttest_screen.dart';
import 'package:pretest_posttest_app/fitur/profil/screens/profil_screen.dart';
import 'package:pretest_posttest_app/fitur/leaderboard/screens/leaderboard_screen.dart';

/// Halaman Beranda / Dashboard utama setelah pengguna login.
///
/// Struktur:
/// - Header profil pengguna (fixed, maroon)
/// - Card ringkasan statistik (jumlah materi & quiz)
/// - Grid materi yang scrollable
/// - [NavigasiBawah] fixed di bawah
class BerandaScreen extends StatefulWidget {
  /// Nama pengguna yang login. Jika kosong, diambil dari sesi.
  final String? nama;

  /// Label kelas pengguna yang login. Jika kosong, diambil dari sesi.
  final String? kelas;
  final LayananMateri? layananMateri;

  const BerandaScreen({
    super.key,
    this.nama,
    this.kelas,
    this.layananMateri,
  });

  @override
  State<BerandaScreen> createState() => _BerandaScreenState();
}

class _BerandaScreenState extends State<BerandaScreen> {
  int _indeksFooter = 0;
  late final LayananMateri _layananMateri;
  List<ModelMateri> _materis = const [];
  bool _muatMateri = false;
  Object? _galatMateri;

  String get _namaPengguna => SesiPengguna.nama ?? widget.nama ?? 'Siswa';

  @override
  void initState() {
    super.initState();
    _layananMateri = widget.layananMateri ?? LayananMateri();
    _muatMateri = true;
    _layananMateri
        .daftar()
        .then((data) {
          if (!mounted) return;
          setState(() {
            _materis = data;
            _muatMateri = false;
          });
        })
        .catchError((Object e) {
          if (!mounted) return;
          setState(() {
            _galatMateri = e;
            _muatMateri = false;
          });
        });
  }

  String get _kelasPengguna => SesiPengguna.kelas ?? widget.kelas ?? 'Kelas -';

  void _muatUlangMateri() {
    setState(() {
      _muatMateri = true;
      _galatMateri = null;
    });
    _layananMateri
        .daftar()
        .then((data) {
          if (!mounted) return;
          setState(() {
            _materis = data;
            _muatMateri = false;
          });
        })
        .catchError((Object e) {
          if (!mounted) return;
          setState(() {
            _galatMateri = e;
            _muatMateri = false;
          });
        });
  }

  Future<void> _saatFooterDiketuk(int idx) async {
    if (idx == 0) return;

    setState(() => _indeksFooter = idx);
    final Widget tujuan = idx == 1
        ? const LeaderboardScreen()
        : ProfilScreen(nama: _namaPengguna, kelas: _kelasPengguna);

    await Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => tujuan),
    );
    if (!mounted) return;
    setState(() => _indeksFooter = 0);
  }

  /// Tampilkan modal pilihan aksi saat kartu materi di-tap.
  /// Navigasi dilakukan dari parent context agar tidak crash setelah pop.
  void _tampilkanLembarAksiMateri(BuildContext ctx, ModelMateri materi) {
    showModalBottomSheet(
      context: ctx,
      backgroundColor: Colors.transparent,
      builder: (_) => _LembarAksiMateri(
        materi: materi,
        saatPreTest: () {
          Navigator.of(ctx).push(
            MaterialPageRoute(
              builder: (_) => PretestScreen(idMateri: materi.id),
            ),
          );
        },
        saatBukaMateri: () async {
          await Navigator.of(ctx).push(
            MaterialPageRoute(builder: (_) => BukaMateriScreen(materi: materi)),
          );
          if (mounted) _muatUlangMateri();
        },
        saatPostTest: () {
          Navigator.of(ctx).push(
            MaterialPageRoute(
              builder: (_) => PosttestScreen(idMateri: materi.id),
            ),
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF5F5F7),
      // ── Footer fixed di bawah ────────────────────────────────────────────
      bottomNavigationBar: NavigasiBawah(
        indeksSaatIni: _indeksFooter,
        saatDiketuk: _saatFooterDiketuk,
      ),
      body: SafeArea(
        // top: false agar header merah maroon full-bleed ke atas layar di belakang
        // status bar (ikon baterai, jam, sinyal), sama seperti pada Pre-Test & Post-Test
        top: false,
        bottom: false, // footer menangani safe area bawah sendiri
        child: Column(
          children: [
            // ── Header Profil — hp dan status bar dihitung sendiri di dalam widget ──
            _HeaderProfil(
              nama: _namaPengguna,
              kelas: _kelasPengguna,
              fotoUrl: KonfigurasiApi.perbaikiUrlFoto(SesiPengguna.fotoProfil),
            ),

            // ── Konten: Card statistik fixed + Grid materi scrollable ────
            Expanded(
              child: LayoutBuilder(
                builder: (ctx, constraints) {
                  final double hp =
                      (constraints.maxWidth * 0.075).clamp(22.0, 40.0);
                  final int crossAxis = constraints.maxWidth > 600 ? 4 : 2;
                  final totalQuiz = _materis.fold<int>(
                    0,
                    (total, materi) => total + materi.jumlahQuiz,
                  );
                  return Padding(
                    padding: EdgeInsets.symmetric(horizontal: hp),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Card statistik — fixed, tidak ikut scroll
                        SizedBox(
                          height: 36,
                          child: OverflowBox(
                            minHeight: 72,
                            maxHeight: 72,
                            alignment: Alignment.bottomCenter,
                            child: _KartuStatistik(
                              totalMateri: _materis.length,
                              totalQuiz: totalQuiz,
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                        // Label "Materi Tersedia" — fixed, tidak ikut scroll
                        const Text(
                          'Materi Tersedia',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.bold,
                            color: WarnaAplikasi.utama,
                          ),
                        ),
                        const SizedBox(height: 10),
                        // Hanya grid materi yang bisa di-scroll
                        Expanded(
                          child: _muatMateri
                              ? const Center(
                                  child: CircularProgressIndicator(),
                                )
                              : _galatMateri != null
                                  ? _PesanMateri(
                                      pesan: _galatMateri is KesalahanApi
                                          ? (_galatMateri
                                                as KesalahanApi)
                                                .pesan
                                          : 'Gagal memuat materi dari server.',
                                      ulangi: _muatUlangMateri,
                                    )
                                  : _materis.isEmpty
                                      ? const Padding(
                                          padding: EdgeInsets.all(20),
                                          child: Center(
                                            child: Text(
                                                'Belum ada materi tersedia.'),
                                          ),
                                        )
                                      : GridView.builder(
                                          physics:
                                              const BouncingScrollPhysics(),
                                          padding: const EdgeInsets.only(
                                              bottom: 24),
                                          itemCount: _materis.length,
                                          gridDelegate:
                                              SliverGridDelegateWithFixedCrossAxisCount(
                                            crossAxisCount: crossAxis,
                                            mainAxisSpacing: 14,
                                            crossAxisSpacing: 14,
                                            childAspectRatio: 0.84,
                                          ),
                                          itemBuilder: (gridCtx, i) {
                                            final materi = _materis[i];
                                            return _KartuMateri(
                                              materi: materi,
                                              saatDiketuk: () =>
                                                  _tampilkanLembarAksiMateri(
                                                gridCtx,
                                                materi,
                                              ),
                                            );
                                          },
                                        ),
                        ),
                      ],
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PesanMateri extends StatelessWidget {
  const _PesanMateri({required this.pesan, required this.ulangi});

  final String pesan;
  final VoidCallback ulangi;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            Text(pesan, textAlign: TextAlign.center),
            TextButton(
              onPressed: ulangi,
              child: const Text('Coba lagi'),
            ),
          ],
        ),
      ),
    );
  }
}

// ────────────────────────────────────────────────────────────────────────────
// Header Profil (Full bleed sampai atas status bar, sama seperti HeaderTes)
// ────────────────────────────────────────────────────────────────────────────
class _HeaderProfil extends StatelessWidget {
  final String nama;
  final String kelas;
  final String? fotoUrl;

  const _HeaderProfil({
    required this.nama,
    required this.kelas,
    this.fotoUrl,
  });

  Widget _inisial() {
    return Center(
      child: Text(
        nama.isNotEmpty ? nama[0].toUpperCase() : 'U',
        style: const TextStyle(
          color: WarnaAplikasi.utamaGelap,
          fontSize: 24,
          fontWeight: FontWeight.bold,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final mediaQuery = MediaQuery.of(context);
    // Tinggi riil status bar (tempat ikon baterai, sinyal, jam berada)
    final double tinggiStatusBar = mediaQuery.viewPadding.top;
    final double hp = (mediaQuery.size.width * 0.075).clamp(22.0, 40.0);

    return AnnotatedRegion<SystemUiOverlayStyle>(
      // Ikon status bar (baterai, jam, sinyal) putih terang agar kontras
      // jelas di atas warna merah maroon, dengan statusBar transparan
      value: SystemUiOverlayStyle.light.copyWith(
        statusBarColor: Colors.transparent,
      ),
      child: Material(
        elevation: 6,
        shadowColor: WarnaAplikasi.bayanganLembut,
        color: WarnaAplikasi.utama,
        clipBehavior: Clip.antiAlias,
        borderRadius: const BorderRadius.only(
          bottomLeft: Radius.circular(36),
          bottomRight: Radius.circular(36),
        ),
        child: Padding(
          padding: EdgeInsets.only(
            // Bersihkan baris status bar (ikon baterai dsb) lalu beri jarak aman
            // agar teks dan konten tidak bertabrakan dengan ikon baterai
            top: tinggiStatusBar + 18,
            bottom:
                52, // 16dp jarak ke kartu + 36dp setengah tinggi kartu statistik
            left: hp,
            right: hp,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Salam singkat
              Text(
                'Halo, ${nama.split(' ').first} 👋',
                style: const TextStyle(
                  color: Colors.white70,
                  fontSize: 14,
                  fontWeight: FontWeight.w500,
                ),
              ),
              const SizedBox(height: 12),

              // Baris avatar + nama + kelas
              Row(
                children: [
                  // Avatar profil rounded kotak berlatar dusty rose lembut / foto profil
                  Container(
                    width: 56,
                    height: 56,
                    decoration: BoxDecoration(
                      color: const Color(0xFFBA7D8E),
                      borderRadius: BorderRadius.circular(18),
                    ),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(18),
                      child: fotoUrl != null && fotoUrl!.isNotEmpty
                          ? Image.network(
                              fotoUrl!,
                              width: 56,
                              height: 56,
                              fit: BoxFit.cover,
                              errorBuilder: (_, __, ___) => _inisial(),
                            )
                          : _inisial(),
                    ),
                  ),
                  const SizedBox(width: 14),

                  // Nama & kelas
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          nama,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 17,
                            fontWeight: FontWeight.bold,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 4),
                        Text(
                          kelas,
                          style: const TextStyle(
                            color: Colors.white70,
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ────────────────────────────────────────────────────────────────────────────
// Card Statistik (Materi & Quiz)
// ────────────────────────────────────────────────────────────────────────────
class _KartuStatistik extends StatelessWidget {
  final int totalMateri;
  final int totalQuiz;

  const _KartuStatistik({required this.totalMateri, required this.totalQuiz});

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 72,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        children: [
          _ItemStatistik(nilai: '$totalMateri', label: 'Materi'),
          VerticalDivider(
            width: 1,
            thickness: 1,
            color: Colors.grey.shade200,
            indent: 14,
            endIndent: 14,
          ),
          _ItemStatistik(nilai: '$totalQuiz', label: 'Total Quiz'),
        ],
      ),
    );
  }
}

class _ItemStatistik extends StatelessWidget {
  final String nilai;
  final String label;

  const _ItemStatistik({required this.nilai, required this.label});

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(
            nilai,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              color: WarnaAplikasi.utama,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: Colors.grey.shade500,
            ),
          ),
        ],
      ),
    );
  }
}

// ────────────────────────────────────────────────────────────────────────────
// Card Materi
// ────────────────────────────────────────────────────────────────────────────
class _KartuMateri extends StatelessWidget {
  final ModelMateri materi;
  final VoidCallback saatDiketuk;

  const _KartuMateri({required this.materi, required this.saatDiketuk});

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: saatDiketuk,
      child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.06),
              blurRadius: 10,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Header maroon berisi kode kelas
            Container(
              padding: const EdgeInsets.fromLTRB(10, 9, 10, 13),
              decoration: const BoxDecoration(
                color: WarnaAplikasi.utama,
                borderRadius: BorderRadius.only(
                  topLeft: Radius.circular(14),
                  topRight: Radius.circular(14),
                ),
              ),
              child: Text(
                materi.labelTampilanKelas,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 11.5,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),

            // Body card
            Expanded(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(10, 10, 10, 8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Judul di-center dalam ruang tersisa
                    Expanded(
                      child: Center(
                        child: Text(
                          materi.judul,
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.bold,
                            color: WarnaAplikasi.utama,
                            height: 1.25,
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ),
                    const Divider(height: 1),
                    const SizedBox(height: 4),
                    Text(
                      'Guru Mata Pelajaran:',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 9,
                        color: Colors.grey.shade500,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      materi.guruMapel,
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        fontSize: 9,
                        fontWeight: FontWeight.w600,
                        color: WarnaAplikasi.utama,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ────────────────────────────────────────────────────────────────────────────
// Modal Bottom Sheet: Pilihan Aksi Materi
// ────────────────────────────────────────────────────────────────────────────
class _LembarAksiMateri extends StatelessWidget {
  final ModelMateri materi;

  /// Callback navigasi dilakukan dari parent agar context tidak invalid.
  final VoidCallback saatPreTest;
  final VoidCallback saatBukaMateri;
  final VoidCallback saatPostTest;

  const _LembarAksiMateri({
    required this.materi,
    required this.saatPreTest,
    required this.saatBukaMateri,
    required this.saatPostTest,
  });

  @override
  Widget build(BuildContext context) {
    final bool butuhPretest = materi.hasPretest && !materi.pretestCompleted;

    return Container(
      margin: const EdgeInsets.fromLTRB(12, 0, 12, 12),
      child: Material(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        clipBehavior: Clip.antiAlias,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            // Handle
            Container(
              margin: const EdgeInsets.only(top: 12),
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            const SizedBox(height: 16),

            // Judul materi
            Text(
              materi.judul,
              style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: WarnaAplikasi.utama,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              materi.kelas,
              style: TextStyle(fontSize: 12, color: Colors.grey.shade500),
            ),
            const SizedBox(height: 20),
            const Divider(height: 1),

            // Aksi: Kerjakan Pre-Test
            _UbinAksi(
              ikon: materi.pretestCompleted
                  ? Icons.check_circle_outline_rounded
                  : Icons.quiz_outlined,
              warnaIkon:
                  materi.pretestCompleted ? const Color(0xFF1F9254) : null,
              label: 'Pre-Test',
              sublabel: materi.hasPretest
                  ? (materi.pretestCompleted
                      ? 'Sudah dikerjakan'
                      : 'Mulai evaluasi awal')
                  : 'Bebas Akses (Tidak ada pre-test)',
              saatDiketuk: () {
                Navigator.pop(context);
                saatPreTest();
              },
            ),
            const Divider(height: 1),

            // Aksi: Buka Materi
            _UbinAksi(
              ikon: butuhPretest
                  ? Icons.lock_outline_rounded
                  : Icons.menu_book_rounded,
              label: 'Buka Materi',
              sublabel: butuhPretest
                  ? 'Terkunci (Selesaikan Pre-Test dahulu)'
                  : (materi.isSelesai
                      ? 'Selesai dipelajari'
                      : 'Baca bahan ajar modul'),
              terkunci: butuhPretest,
              saatDiketuk: () {
                Navigator.pop(context);
                if (butuhPretest) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text(
                        'Kerjakan Pre-Test terlebih dahulu untuk membuka materi ini.',
                      ),
                      backgroundColor: WarnaAplikasi.utama,
                    ),
                  );
                } else {
                  saatBukaMateri();
                }
              },
            ),
            const Divider(height: 1),

            // Aksi: Post-Test
            _UbinAksi(
              ikon: butuhPretest
                  ? Icons.lock_outline_rounded
                  : (materi.posttestCompleted
                      ? Icons.check_circle_outline_rounded
                      : Icons.assignment_turned_in_outlined),
              warnaIkon: (!butuhPretest && materi.posttestCompleted)
                  ? const Color(0xFF1F9254)
                  : null,
              label: 'Post-Test',
              sublabel: butuhPretest
                  ? 'Terkunci (Selesaikan Pre-Test dahulu)'
                  : (materi.posttestCompleted
                      ? 'Sudah dikerjakan'
                      : 'Evaluasi akhir modul'),
              terkunci: butuhPretest,
              saatDiketuk: () {
                Navigator.pop(context);
                if (butuhPretest) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text(
                        'Pre-Test harus diselesaikan sebelum dapat mengikuti Post-Test.',
                      ),
                      backgroundColor: WarnaAplikasi.utama,
                    ),
                  );
                } else {
                  saatPostTest();
                }
              },
            ),
            const SizedBox(height: 12),
          ],
        ),
      ),
    );
  }
}

class _UbinAksi extends StatelessWidget {
  final IconData ikon;
  final String label;
  final String? sublabel;
  final VoidCallback saatDiketuk;
  final bool terkunci;
  final Color? warnaIkon;

  const _UbinAksi({
    required this.ikon,
    required this.label,
    this.sublabel,
    required this.saatDiketuk,
    this.terkunci = false,
    this.warnaIkon,
  });

  @override
  Widget build(BuildContext context) {
    final warna =
        terkunci ? Colors.grey.shade400 : (warnaIkon ?? WarnaAplikasi.utama);

    return ListTile(
      leading: Icon(ikon, color: warna, size: 22),
      title: Text(
        label,
        style: TextStyle(
          fontSize: 14,
          fontWeight: FontWeight.w600,
          color: terkunci ? Colors.grey.shade600 : Colors.black87,
        ),
      ),
      subtitle: sublabel != null
          ? Text(
              sublabel!,
              style: TextStyle(
                fontSize: 11.5,
                color: terkunci ? Colors.red.shade400 : Colors.grey.shade600,
                fontWeight: terkunci ? FontWeight.w500 : FontWeight.normal,
              ),
            )
          : null,
      trailing: Icon(
        terkunci ? Icons.lock_outline_rounded : Icons.chevron_right_rounded,
        color: terkunci ? Colors.red.shade400 : Colors.grey.shade400,
        size: terkunci ? 18 : 22,
      ),
      onTap: saatDiketuk,
    );
  }
}
