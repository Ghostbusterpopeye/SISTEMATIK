<?php

namespace Database\Seeders;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\PenggunaSiswa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SiswaSeeder extends Seeder
{
    public function run(): void
    {
        $siswas = [
            // Data Dummy Awal
            ['nisn' => '0051234561', 'nama_lengkap' => 'Andi Pratama',    'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0051234571', 'nama_lengkap' => 'Andi sultan',     'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0051234562', 'nama_lengkap' => 'Dewi Lestari',    'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0051234563', 'nama_lengkap' => 'Rizky Febrian',   'jurusan' => 'Teknik Pemesinan',           'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0051234564', 'nama_lengkap' => 'Siti Nurhaliza',  'jurusan' => 'Teknik Audio Video',         'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0051234565', 'nama_lengkap' => 'Bagus Setiawan',  'jurusan' => 'Teknik Kendaraan Ringan',    'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0090000001', 'nama_lengkap' => 'Siswa Load Test', 'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],

            // Teknik Komputer & Jaringan (10 Siswa: 5 dari X TKJ 1, 5 dari X TKJ 2)
            ['nisn' => '0113377232', 'nama_lengkap' => 'Abi Repaldi',                    'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0106366752', 'nama_lengkap' => 'Achmad Zaky Maulana',            'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0099824175', 'nama_lengkap' => 'Aditya Putra Manaf Habiansyah',  'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0106846901', 'nama_lengkap' => 'Adivya Bhisma Punggawa Bramasti', 'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0107621970', 'nama_lengkap' => 'Adyatma Bhamana Putra',          'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0116106095', 'nama_lengkap' => 'Jimi Saputra Oktavimber',        'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0107070717', 'nama_lengkap' => 'Juniarto Arif Wicaksono',        'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0102148013', 'nama_lengkap' => 'Lukman Hakim',                   'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0092477555', 'nama_lengkap' => 'Luthfi Anas',                    'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0102692747', 'nama_lengkap' => 'M Brillyan Assary',              'jurusan' => 'Teknik Komputer & Jaringan', 'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],

            // Desain Komunikasi Visual (10 Siswa: 5 dari X DKV 1, 5 dari X DKV 2)
            ['nisn' => '0105669671', 'nama_lengkap' => 'Achmad Mutawakkil Billah',       'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0116952911', 'nama_lengkap' => 'Agatha Billie Hariono',          'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0104105218', 'nama_lengkap' => 'Ahmad Sulton',                   'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0104403651', 'nama_lengkap' => 'Aini Agustin',                   'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '0108633761', 'nama_lengkap' => 'Akmal Fawwas Murtadho',          'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 1, 'tahun' => '2026'],
            ['nisn' => '3119993954', 'nama_lengkap' => 'Meliyana Musyarofah',            'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0092186888', 'nama_lengkap' => 'Moch. Tegar Ismullah',           'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0104921817', 'nama_lengkap' => 'Mochammad Lasmana Dwi Putra',    'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0102070739', 'nama_lengkap' => 'Moh Dio Pratama',                'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
            ['nisn' => '0105821408', 'nama_lengkap' => 'Moh. Imadudin',                  'jurusan' => 'Desain Komunikasi Visual',   'tingkat' => 'X', 'rombel' => 2, 'tahun' => '2026'],
        ];

        $jurusanCache = [];
        $kelasCache = [];

        foreach ($siswas as $data) {
            $namaJurusan = $data['jurusan'];
            if (! isset($jurusanCache[$namaJurusan])) {
                $jurusanCache[$namaJurusan] = Jurusan::where('nama_jurusan', $namaJurusan)->firstOrFail();
            }
            $jurusan = $jurusanCache[$namaJurusan];

            $tingkat = Kelas::parseTingkat($data['tingkat']);
            $kelasKey = "{$jurusan->id_jurusan}_{$tingkat}_{$data['rombel']}_{$data['tahun']}";

            if (! isset($kelasCache[$kelasKey])) {
                $kelasCache[$kelasKey] = Kelas::where('id_jurusan', $jurusan->id_jurusan)
                    ->where('tingkat', $tingkat)
                    ->where('rombel', $data['rombel'])
                    ->where('tahun', $data['tahun'])
                    ->firstOrFail();
            }
            $kelas = $kelasCache[$kelasKey];

            PenggunaSiswa::updateOrCreate(
                ['nisn' => $data['nisn']],
                [
                    'nama_lengkap' => $data['nama_lengkap'],
                    'id_kelas' => $kelas->id_kelas,
                    'password' => Hash::make($data['nisn']),
                ]
            );
        }
    }
}
