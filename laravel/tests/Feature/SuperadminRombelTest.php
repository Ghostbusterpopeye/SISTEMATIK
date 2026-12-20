<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\PenggunaSiswa;
use App\Models\Quiz;
use App\Models\SuperAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuperadminRombelTest extends TestCase
{
    use RefreshDatabase;

    private SuperAdmin $superadmin;

    private Guru $guru;

    private PenggunaSiswa $siswa;

    private Jurusan $jurusan;

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->superadmin = SuperAdmin::create([
            'nip' => '199001012020121001',
            'nama_lengkap' => 'Super Admin Rombel',
            'password' => bcrypt('password123'),
        ]);

        $this->guru = Guru::create([
            'nip' => '198501012015121002',
            'nama_lengkap' => 'Guru Rombel',
            'password' => bcrypt('password123'),
        ]);

        $this->jurusan = Jurusan::create([
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);

        $this->kelas = Kelas::create([
            'id_jurusan' => $this->jurusan->id_jurusan,
            'tingkat' => 10,
            'rombel' => 1,
            'tahun' => '2026',
        ]);

        $this->siswa = PenggunaSiswa::create([
            'nisn' => '0012345678',
            'nama_lengkap' => 'Siswa Rombel',
            'id_kelas' => $this->kelas->id_kelas,
            'password' => bcrypt('password123'),
        ]);
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function superadminRombelRequests(): array
    {
        return [
            ['get', route('superadmin.jurusan.index')],
            ['post', route('superadmin.jurusan.store')],
            ['put', route('superadmin.jurusan.update', $this->jurusan)],
            ['delete', route('superadmin.jurusan.destroy', $this->jurusan)],
            ['get', route('superadmin.kelas.index')],
            ['post', route('superadmin.kelas.store')],
            ['put', route('superadmin.kelas.update', $this->kelas)],
            ['delete', route('superadmin.kelas.destroy', $this->kelas)],
        ];
    }

    public function test_guest_diarahkan_ke_halaman_login_untuk_endpoint_rombel(): void
    {
        foreach ($this->superadminRombelRequests() as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('guru.login'));
        }
    }

    public function test_guru_tidak_dapat_mengakses_endpoint_rombel(): void
    {
        foreach ($this->superadminRombelRequests() as [$method, $url]) {
            $this->actingAs($this->guru, 'guru')
                ->{$method}($url)
                ->assertForbidden();
        }
    }

    public function test_siswa_tidak_dapat_mengakses_endpoint_rombel(): void
    {
        foreach ($this->superadminRombelRequests() as [$method, $url]) {
            $this->actingAs($this->siswa, 'siswa')
                ->{$method}($url)
                ->assertForbidden();
        }
    }

    public function test_halaman_jurusan_menampilkan_jurusan_dan_jumlah_relasi(): void
    {
        Materi::create([
            'judul_materi' => 'Materi Rombel',
            'guru_id' => $this->guru->id,
            'id_kelas' => $this->kelas->id_kelas,
            'isi_materi' => 'Isi materi',
        ]);

        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->get(route('superadmin.jurusan.index'));

        $response->assertOk();
        $response->assertSee('Rekayasa Perangkat Lunak');
        $response->assertViewHas('jurusans', function ($jurusans) {
            $jurusan = $jurusans->firstWhere('id_jurusan', $this->jurusan->id_jurusan);

            return $jurusan !== null
                && $jurusan->kelas_count === 1
                && $jurusan->siswa_count === 1
                && $jurusan->materi_count === 1;
        });
    }

    public function test_superadmin_dapat_menambah_jurusan(): void
    {
        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->post(route('superadmin.jurusan.store'), [
                'nama_jurusan' => 'Teknik Jaringan Komputer',
            ]);

        $response->assertRedirect(route('superadmin.jurusan.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('jurusan', [
            'nama_jurusan' => 'Teknik Jaringan Komputer',
        ]);
    }

    public function test_validasi_nama_jurusan(): void
    {
        $payloads = [
            ['nama_jurusan' => ''],
            ['nama_jurusan' => 'Teknik_Jaringan*'],
            ['nama_jurusan' => str_repeat('A', 61)],
            ['nama_jurusan' => 'Rekayasa Perangkat Lunak'],
        ];

        foreach ($payloads as $payload) {
            $this->flushSession();

            $response = $this->actingAs($this->superadmin, 'superadmin')
                ->from(route('superadmin.jurusan.index'))
                ->post(route('superadmin.jurusan.store'), $payload);

            $response->assertRedirect(route('superadmin.jurusan.index'));
            $response->assertSessionHasErrors('nama_jurusan');
        }
    }

    public function test_superadmin_dapat_memperbarui_jurusan(): void
    {
        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->put(route('superadmin.jurusan.update', $this->jurusan), [
                'nama_jurusan' => 'Pengembangan Perangkat Lunak',
            ]);

        $response->assertRedirect(route('superadmin.jurusan.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('jurusan', [
            'id_jurusan' => $this->jurusan->id_jurusan,
            'nama_jurusan' => 'Pengembangan Perangkat Lunak',
        ]);
    }

    public function test_update_jurusan_menolak_nama_duplikat_tetapi_menerima_nama_sendiri(): void
    {
        $jurusanLain = Jurusan::create([
            'nama_jurusan' => 'Akuntansi Keuangan',
        ]);

        $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.jurusan.index'))
            ->put(route('superadmin.jurusan.update', $this->jurusan), [
                'nama_jurusan' => $jurusanLain->nama_jurusan,
            ])
            ->assertSessionHasErrors('nama_jurusan');

        $this->actingAs($this->superadmin, 'superadmin')
            ->put(route('superadmin.jurusan.update', $this->jurusan), [
                'nama_jurusan' => $this->jurusan->nama_jurusan,
            ])
            ->assertRedirect(route('superadmin.jurusan.index'))
            ->assertSessionHas('success');
    }

    public function test_superadmin_dapat_menghapus_jurusan_tanpa_relasi(): void
    {
        $jurusan = Jurusan::create([
            'nama_jurusan' => 'Jurusan Sementara',
        ]);

        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->delete(route('superadmin.jurusan.destroy', $jurusan));

        $response->assertRedirect(route('superadmin.jurusan.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('jurusan', [
            'id_jurusan' => $jurusan->id_jurusan,
        ]);
    }

    public function test_jurusan_tidak_dapat_dihapus_jika_masih_memiliki_kelas(): void
    {
        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.jurusan.index'))
            ->delete(route('superadmin.jurusan.destroy', $this->jurusan));

        $response->assertRedirect(route('superadmin.jurusan.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('jurusan', [
            'id_jurusan' => $this->jurusan->id_jurusan,
        ]);
    }

    public function test_jurusan_tidak_dapat_dihapus_jika_masih_memiliki_siswa(): void
    {
        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.jurusan.index'))
            ->delete(route('superadmin.jurusan.destroy', $this->jurusan));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('pengguna_siswa', [
            'nisn' => $this->siswa->nisn,
        ]);
        $this->assertDatabaseHas('jurusan', [
            'id_jurusan' => $this->jurusan->id_jurusan,
        ]);
    }

    public function test_jurusan_tidak_dapat_dihapus_jika_masih_memiliki_materi_atau_quiz(): void
    {
        $jurusan = Jurusan::create([
            'nama_jurusan' => 'Jurusan Dengan Materi',
        ]);
        $kelas = Kelas::create([
            'id_jurusan' => $jurusan->id_jurusan,
            'tingkat' => 11,
            'rombel' => 1,
            'tahun' => '2026',
        ]);
        $materi = Materi::create([
            'judul_materi' => 'Materi Jurusan',
            'guru_id' => $this->guru->id,
            'id_kelas' => $kelas->id_kelas,
            'isi_materi' => 'Isi materi',
        ]);
        Quiz::create([
            'id_materi' => $materi->id_materi,
            'tipe_test' => 'pretest',
            'poin' => 10,
            'timer' => 30,
            'tanggal' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.jurusan.index'))
            ->delete(route('superadmin.jurusan.destroy', $jurusan));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('jurusan', [
            'id_jurusan' => $jurusan->id_jurusan,
        ]);
    }

    public function test_halaman_kelas_menampilkan_kelas_per_jurusan_dan_jumlah_relasi(): void
    {
        Materi::create([
            'judul_materi' => 'Materi Kelas',
            'guru_id' => $this->guru->id,
            'id_kelas' => $this->kelas->id_kelas,
            'isi_materi' => 'Isi materi',
        ]);

        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->get(route('superadmin.kelas.index'));

        $response->assertOk();
        $response->assertSee('Rekayasa Perangkat Lunak');
        $response->assertSee('X-1');
        $response->assertViewHas('daftarKelas', function ($daftarKelas) {
            $kelas = $daftarKelas->firstWhere('id_kelas', $this->kelas->id_kelas);

            return $kelas !== null
                && $kelas->siswa_count === 1
                && $kelas->materi_count === 1;
        });
    }

    public function test_superadmin_dapat_menambah_kelas_dengan_tingkat_angka(): void
    {
        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->post(route('superadmin.kelas.store'), [
                'id_jurusan' => $this->jurusan->id_jurusan,
                'tingkat' => '10',
                'rombel' => 2,
                'tahun' => '2026',
            ]);

        $response->assertRedirect(route('superadmin.kelas.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('kelas', [
            'id_jurusan' => $this->jurusan->id_jurusan,
            'tingkat' => 10,
            'rombel' => 2,
            'tahun' => '2026',
        ]);
    }

    public function test_superadmin_dapat_menambah_kelas_dengan_tingkat_romawi(): void
    {
        $tingkatRomawi = [
            'X' => 10,
            'XI' => 11,
            'XII' => 12,
        ];

        $rombel = 2;

        foreach ($tingkatRomawi as $input => $tingkat) {
            $response = $this->actingAs($this->superadmin, 'superadmin')
                ->post(route('superadmin.kelas.store'), [
                    'id_jurusan' => $this->jurusan->id_jurusan,
                    'tingkat' => $input,
                    'rombel' => $rombel,
                    'tahun' => '2026',
                ]);

            $response->assertRedirect(route('superadmin.kelas.index'));
            $this->assertDatabaseHas('kelas', [
                'id_jurusan' => $this->jurusan->id_jurusan,
                'tingkat' => $tingkat,
                'rombel' => $rombel,
                'tahun' => '2026',
            ]);

            $rombel++;
        }
    }

    public function test_validasi_input_kelas(): void
    {
        $payloads = [
            [
                'data' => [
                    'id_jurusan' => 999999,
                    'tingkat' => '10',
                    'rombel' => 2,
                    'tahun' => '2026',
                ],
                'error' => 'id_jurusan',
            ],
            [
                'data' => [
                    'id_jurusan' => $this->jurusan->id_jurusan,
                    'tingkat' => '9',
                    'rombel' => 2,
                    'tahun' => '2026',
                ],
                'error' => 'tingkat',
            ],
            [
                'data' => [
                    'id_jurusan' => $this->jurusan->id_jurusan,
                    'tingkat' => '13',
                    'rombel' => 2,
                    'tahun' => '2026',
                ],
                'error' => 'tingkat',
            ],
            [
                'data' => [
                    'id_jurusan' => $this->jurusan->id_jurusan,
                    'tingkat' => '10',
                    'rombel' => 0,
                    'tahun' => '2026',
                ],
                'error' => 'rombel',
            ],
            [
                'data' => [
                    'id_jurusan' => $this->jurusan->id_jurusan,
                    'tingkat' => '10',
                    'rombel' => 2,
                    'tahun' => '26',
                ],
                'error' => 'tahun',
            ],
        ];

        foreach ($payloads as $payload) {
            $this->flushSession();

            $response = $this->actingAs($this->superadmin, 'superadmin')
                ->from(route('superadmin.kelas.index'))
                ->post(route('superadmin.kelas.store'), $payload['data']);

            $response->assertRedirect(route('superadmin.kelas.index'));
            $response->assertSessionHasErrors($payload['error']);
        }
    }

    public function test_duplikat_composite_kelas_ditolak_saat_create_dan_update(): void
    {
        $payloadDuplikat = [
            'id_jurusan' => $this->jurusan->id_jurusan,
            'tingkat' => '10',
            'rombel' => 1,
            'tahun' => '2026',
        ];

        $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.kelas.index'))
            ->post(route('superadmin.kelas.store'), $payloadDuplikat)
            ->assertSessionHasErrors('rombel');

        $kelasLain = Kelas::create([
            'id_jurusan' => $this->jurusan->id_jurusan,
            'tingkat' => 11,
            'rombel' => 1,
            'tahun' => '2026',
        ]);

        $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.kelas.index'))
            ->put(route('superadmin.kelas.update', $kelasLain), $payloadDuplikat)
            ->assertSessionHasErrors('rombel');

        $this->actingAs($this->superadmin, 'superadmin')
            ->put(route('superadmin.kelas.update', $kelasLain), [
                'id_jurusan' => $this->jurusan->id_jurusan,
                'tingkat' => '11',
                'rombel' => 1,
                'tahun' => '2026',
            ])
            ->assertRedirect(route('superadmin.kelas.index'))
            ->assertSessionHas('success');
    }

    public function test_superadmin_dapat_memperbarui_kelas_termasuk_pindah_jurusan(): void
    {
        $jurusanTujuan = Jurusan::create([
            'nama_jurusan' => 'Teknik Elektronika Industri',
        ]);

        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->put(route('superadmin.kelas.update', $this->kelas), [
                'id_jurusan' => $jurusanTujuan->id_jurusan,
                'tingkat' => 'XII',
                'rombel' => 3,
                'tahun' => '2027',
            ]);

        $response->assertRedirect(route('superadmin.kelas.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('kelas', [
            'id_kelas' => $this->kelas->id_kelas,
            'id_jurusan' => $jurusanTujuan->id_jurusan,
            'tingkat' => 12,
            'rombel' => 3,
            'tahun' => '2027',
        ]);
    }

    public function test_superadmin_dapat_menghapus_kelas_tanpa_relasi(): void
    {
        $kelas = Kelas::create([
            'id_jurusan' => $this->jurusan->id_jurusan,
            'tingkat' => 11,
            'rombel' => 2,
            'tahun' => '2026',
        ]);

        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->delete(route('superadmin.kelas.destroy', $kelas));

        $response->assertRedirect(route('superadmin.kelas.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('kelas', [
            'id_kelas' => $kelas->id_kelas,
        ]);
    }

    public function test_kelas_tidak_dapat_dihapus_jika_masih_memiliki_siswa(): void
    {
        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.kelas.index'))
            ->delete(route('superadmin.kelas.destroy', $this->kelas));

        $response->assertRedirect(route('superadmin.kelas.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('kelas', [
            'id_kelas' => $this->kelas->id_kelas,
        ]);
    }

    public function test_kelas_tidak_dapat_dihapus_jika_masih_memiliki_materi(): void
    {
        $kelas = Kelas::create([
            'id_jurusan' => $this->jurusan->id_jurusan,
            'tingkat' => 11,
            'rombel' => 2,
            'tahun' => '2026',
        ]);
        Materi::create([
            'judul_materi' => 'Materi Kelas Terkait',
            'guru_id' => $this->guru->id,
            'id_kelas' => $kelas->id_kelas,
            'isi_materi' => 'Isi materi',
        ]);

        $response = $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.kelas.index'))
            ->delete(route('superadmin.kelas.destroy', $kelas));

        $response->assertRedirect(route('superadmin.kelas.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('kelas', [
            'id_kelas' => $kelas->id_kelas,
        ]);
    }

    public function test_form_siswa_dan_materi_menolak_jurusan_atau_kelas_yang_tidak_ada(): void
    {
        $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('siswa.index'))
            ->post(route('siswa.store'), [
                'nisn' => '0098765432',
                'nama_lengkap' => 'Siswa Baru',
                'kelas' => 999999,
                'tahun' => '2026',
                'jurusan' => 'Jurusan Tidak Ada',
                'password' => 'password123',
            ])
            ->assertSessionHasErrors(['kelas', 'jurusan']);

        $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.materi.index'))
            ->post(route('superadmin.materi.store'), [
                'judul_materi' => 'Materi Baru',
                'guru_id' => $this->guru->id,
                'kelas' => 999999,
                'tahun' => '2026',
                'jurusan' => 'Jurusan Tidak Ada',
                'isi_materi' => 'Isi materi',
                'upload_file' => UploadedFile::fake()->create('modul.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['kelas', 'jurusan']);
    }

    public function test_form_siswa_dan_materi_menolak_kelas_yang_tidak_sesuai_jurusan_atau_tahun(): void
    {
        $jurusanLain = Jurusan::create([
            'nama_jurusan' => 'Akuntansi',
        ]);

        $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('siswa.index'))
            ->post(route('siswa.store'), [
                'nisn' => '0098765433',
                'nama_lengkap' => 'Siswa Salah Jurusan',
                'kelas' => $this->kelas->id_kelas,
                'tahun' => '2026',
                'jurusan' => $jurusanLain->nama_jurusan,
                'password' => 'password123',
            ])
            ->assertSessionHasErrors('kelas');

        $this->actingAs($this->superadmin, 'superadmin')
            ->from(route('superadmin.materi.index'))
            ->post(route('superadmin.materi.store'), [
                'judul_materi' => 'Materi Salah Tahun',
                'guru_id' => $this->guru->id,
                'kelas' => $this->kelas->id_kelas,
                'tahun' => '2027',
                'jurusan' => $this->jurusan->nama_jurusan,
                'isi_materi' => 'Isi materi',
                'upload_file' => UploadedFile::fake()->create('modul.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('kelas');

        $this->actingAs($this->guru, 'guru')
            ->from(route('materi.index'))
            ->post(route('materi.store'), [
                'judul_materi' => 'Materi Guru Salah Kelas',
                'kelas' => 999999,
                'tahun' => '2026',
                'jurusan' => $this->jurusan->nama_jurusan,
                'isi_materi' => 'Isi materi',
                'upload_file' => UploadedFile::fake()->create('modul.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('kelas');
    }

    public function test_form_menampilkan_opsi_jurusan_dan_kelas_dari_database(): void
    {
        $this->actingAs($this->superadmin, 'superadmin')
            ->get(route('superadmin.index', ['menu' => 'siswa']))
            ->assertOk()
            ->assertSee($this->jurusan->nama_jurusan)
            ->assertSee('value="'.$this->kelas->id_kelas.'"', false);

        $this->actingAs($this->superadmin, 'superadmin')
            ->get(route('superadmin.materi.index'))
            ->assertOk()
            ->assertSee($this->jurusan->nama_jurusan)
            ->assertSee('value="'.$this->kelas->id_kelas.'"', false);

        $this->actingAs($this->guru, 'guru')
            ->get(route('materi.index'))
            ->assertOk()
            ->assertSee($this->jurusan->nama_jurusan)
            ->assertSee('value="'.$this->kelas->id_kelas.'"', false);
    }
}
