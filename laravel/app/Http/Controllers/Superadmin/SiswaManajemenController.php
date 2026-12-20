<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\PenggunaSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SiswaManajemenController extends Controller
{
    /**
     * Menampilkan daftar akun siswa (digunakan dari halaman standalone /siswa).
     */
    public function index()
    {
        $siswas = PenggunaSiswa::with('kelas.jurusan')->latest()->paginate(10);
        $jurusans = Jurusan::orderBy('nama_jurusan')->get();
        $kelases = Kelas::with('jurusan')
            ->orderBy('id_jurusan')
            ->orderBy('tingkat')
            ->orderBy('rombel')
            ->orderBy('tahun')
            ->get();

        return view('siswa.index', compact('siswas', 'jurusans', 'kelases'));
    }

    /**
     * Menampilkan form edit akun siswa.
     */
    public function edit(PenggunaSiswa $siswa)
    {
        $siswa->load('kelas.jurusan');
        $jurusans = Jurusan::orderBy('nama_jurusan')->get();
        $kelases = Kelas::with('jurusan')
            ->orderBy('id_jurusan')
            ->orderBy('tingkat')
            ->orderBy('rombel')
            ->orderBy('tahun')
            ->get();

        return view('siswa.edit', compact('siswa', 'jurusans', 'kelases'));
    }

    /**
     * Menyimpan akun siswa baru ke database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nisn' => ['required', 'digits:10', 'unique:pengguna_siswa,nisn'],
            'nama_lengkap' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z\s]+$/'],
            'kelas' => ['required', 'exists:kelas,id_kelas'],
            'tahun' => ['required', 'digits:4'],
            'jurusan' => ['required', 'exists:jurusan,nama_jurusan'],
            'password' => ['required', 'string', 'min:6'],
            'foto_profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'nisn.digits' => 'NISN wajib tepat 10 digit angka.',
            'nama_lengkap.regex' => 'Nama lengkap hanya boleh berisi huruf dan spasi.',
            'kelas.required' => 'Kelas wajib dipilih.',
            'kelas.exists' => 'Kelas yang dipilih tidak valid.',
            'tahun.required' => 'Tahun wajib diisi.',
            'jurusan.required' => 'Jurusan wajib dipilih.',
            'jurusan.exists' => 'Jurusan yang dipilih tidak valid.',
            'foto_profile.max' => 'Ukuran foto profil tidak boleh lebih dari 5 MB.',
        ]);

        $kelasModel = $this->resolveKelasTerpilih($validated);

        $fotoProfilePath = null;
        if ($request->hasFile('foto_profile')) {
            $fotoProfilePath = $request->file('foto_profile')->store('siswa/foto', 'public');
        }

        PenggunaSiswa::create([
            'nisn' => $validated['nisn'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'id_kelas' => $kelasModel->id_kelas,
            'password' => Hash::make($validated['password']),
            'foto_profile' => $fotoProfilePath,
            'dibuat_oleh' => Auth::guard('superadmin')->id(),
        ]);

        $redirectRoute = $request->input('from') === 'superadmin' ? 'superadmin.index' : 'siswa.index';
        $redirectParameters = $request->input('from') === 'superadmin' ? ['menu' => 'siswa'] : [];

        return redirect()->route($redirectRoute, $redirectParameters)->with('success', 'Akun siswa berhasil ditambahkan.');
    }

    /**
     * Memperbarui data akun siswa.
     */
    public function update(Request $request, PenggunaSiswa $siswa)
    {
        $validated = $request->validate([
            'nisn' => ['required', 'digits:10', Rule::unique('pengguna_siswa', 'nisn')->ignore($siswa->nisn, 'nisn')],
            'nama_lengkap' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z\s]+$/'],
            'kelas' => ['required', 'exists:kelas,id_kelas'],
            'tahun' => ['required', 'digits:4'],
            'jurusan' => ['required', 'exists:jurusan,nama_jurusan'],
            'password' => ['nullable', 'string', 'min:6'],
            'foto_profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'nisn.digits' => 'NISN wajib tepat 10 digit angka.',
            'nama_lengkap.regex' => 'Nama lengkap hanya boleh berisi huruf dan spasi.',
            'kelas.required' => 'Kelas wajib dipilih.',
            'kelas.exists' => 'Kelas yang dipilih tidak valid.',
            'tahun.required' => 'Tahun wajib diisi.',
            'jurusan.required' => 'Jurusan wajib dipilih.',
            'jurusan.exists' => 'Jurusan yang dipilih tidak valid.',
            'foto_profile.max' => 'Ukuran foto profil tidak boleh lebih dari 5 MB.',
        ]);

        $kelasModel = $this->resolveKelasTerpilih($validated);

        $dataToUpdate = [
            'nisn' => $validated['nisn'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'id_kelas' => $kelasModel->id_kelas,
        ];

        if ($request->hasFile('foto_profile')) {
            if ($siswa->foto_profile) {
                Storage::disk('public')->delete($siswa->foto_profile);
            }
            $dataToUpdate['foto_profile'] = $request->file('foto_profile')->store('siswa/foto', 'public');
        }

        if ($request->filled('password')) {
            $dataToUpdate['password'] = Hash::make($validated['password']);
        }

        $siswa->update($dataToUpdate);

        $redirectRoute = $request->input('from') === 'superadmin' ? 'superadmin.index' : 'siswa.index';
        $redirectParameters = $request->input('from') === 'superadmin' ? ['menu' => 'siswa'] : [];

        return redirect()->route($redirectRoute, $redirectParameters)->with('success', 'Akun siswa berhasil diperbarui.');
    }

    /**
     * Menghapus akun siswa beserta foto profilnya.
     */
    public function destroy(PenggunaSiswa $siswa)
    {
        if ($siswa->foto_profile) {
            Storage::disk('public')->delete($siswa->foto_profile);
        }

        $siswa->delete();

        $redirectRoute = request()->input('from') === 'superadmin' ? 'superadmin.index' : 'siswa.index';
        $redirectParameters = request()->input('from') === 'superadmin' ? ['menu' => 'siswa'] : [];

        return redirect()->route($redirectRoute, $redirectParameters)->with('success', 'Akun siswa berhasil dihapus.');
    }

    /**
     * Mengimpor data siswa dari file CSV.
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'csv_file.required' => 'File CSV wajib diunggah.',
            'csv_file.mimes' => 'Format file harus berupa .csv',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        if (! $handle) {
            return back()->with('error', 'Gagal membaca file CSV.');
        }

        // 1. Baca baris pertama untuk deteksi delimiter (titik koma atau koma)
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return back()->with('error', 'File CSV kosong.');
        }

        // Hapus karakter UTF-8 BOM jika ada agar pengecekan header akurat
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        // Kembalikan pointer ke awal file setelah deteksi
        rewind($handle);

        $importedCount = 0;
        $skippedCount = 0;
        $skippedNisns = [];
        $duplicateInFileNisns = [];
        $overwriteCount = 0;
        $seenNisns = [];
        $isFirstRow = true;

        while (($row = fgetcsv($handle, 2000, $delimiter)) !== false) {
            if (empty(array_filter($row))) {
                continue;
            }

            // Bersihkan BOM pada sel pertama baris pertama
            if ($isFirstRow) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0] ?? '');
                $isFirstRow = false;
            }

            // Lewati baris header
            $col0 = strtolower(trim($row[0] ?? ''));
            if ($col0 === 'no' || $col0 === 'nisn') {
                continue;
            }

            // Format: no, nisn, nama_lengkap, kelas, tahun, jurusan
            $nisnRaw = trim($row[1] ?? '');
            $digitsOnly = preg_replace('/[^0-9]/', '', $nisnRaw);
            $nisn = str_pad($digitsOnly, 10, '0', STR_PAD_LEFT);
            $namaLengkap = trim($row[2] ?? '');
            $kelas = trim($row[3] ?? '');
            $tahun = trim($row[4] ?? '');
            $jurusan = trim($row[5] ?? '');

            // Cek duplikat NISN di dalam file
            if (strlen($nisn) === 10 && isset($seenNisns[$nisn])) {
                $duplicateInFileNisns[] = $nisn;
                $skippedCount++;

                continue;
            }

            if (strlen($nisn) === 10 && $namaLengkap !== '') {
                $parts = preg_split('/[\s\-]+/', $kelas);
                $tingkat = Kelas::parseTingkat($parts[0] ?? '');
                $rombel = (int) ($parts[1] ?? 0);

                // Validasi kelas: format tingkat/rombel harus valid dan kelas harus terdaftar di master.
                if (! in_array($tingkat, [10, 11, 12], true) || $rombel < 1) {
                    $skippedNisns[] = $nisn;
                    $skippedCount++;

                    continue;
                }

                // Validasi tahun: harus 4 digit angka
                if (! preg_match('/^\d{4}$/', $tahun)) {
                    $skippedNisns[] = $nisn;
                    $skippedCount++;

                    continue;
                }

                // Validasi jurusan: harus terdaftar di master jurusan
                $jurusanModel = Jurusan::where('nama_jurusan', $jurusan)->first();
                if (! $jurusanModel) {
                    $skippedNisns[] = $nisn;
                    $skippedCount++;

                    continue;
                }

                $kelasModel = Kelas::where('id_jurusan', $jurusanModel->id_jurusan)
                    ->where('tingkat', $tingkat)
                    ->where('rombel', $rombel)
                    ->where('tahun', $tahun)
                    ->first();

                if (! $kelasModel) {
                    $skippedNisns[] = $nisn;
                    $skippedCount++;

                    continue;
                }

                $existing = PenggunaSiswa::where('nisn', $nisn)->first();
                $isOverwrite = (bool) $existing;
                if ($isOverwrite) {
                    $overwriteCount++;
                }

                $updateData = [
                    'nama_lengkap' => $namaLengkap,
                    'id_kelas' => $kelasModel->id_kelas,
                    'dibuat_oleh' => Auth::guard('superadmin')->id(),
                ];

                // Password awal selalu NISN, kecuali siswa sudah punya password custom
                // (mis. siswa sudah mengganti sendiri atau superadmin pernah reset).
                if (! $isOverwrite || ! $existing->password) {
                    $updateData['password'] = Hash::make($nisn);
                }

                PenggunaSiswa::updateOrCreate(
                    ['nisn' => $nisn],
                    $updateData
                );

                $seenNisns[$nisn] = true;
                $importedCount++;
            } else {
                $skippedNisns[] = $nisn ?: ($namaLengkap ?: 'tanpa identitas');
                $skippedCount++;
            }
        }

        fclose($handle);

        $redirectRoute = $request->input('from') === 'superadmin' ? 'superadmin.index' : 'siswa.index';
        $redirectParameters = $request->input('from') === 'superadmin' ? ['menu' => 'siswa'] : [];

        $message = "Import siswa: {$importedCount} berhasil";
        if (! empty($skippedNisns)) {
            $message .= ', '.count($skippedNisns).' dilewati (NISN: '.implode(', ', $skippedNisns).')';
        }
        if (! empty($duplicateInFileNisns)) {
            $message .= ' Peringatan: '.count($duplicateInFileNisns).' terduplikat ('.implode(', ', $duplicateInFileNisns).')';
            if ($overwriteCount > 0) {
                $message .= ', '.$overwriteCount.' overwrite.';
            } else {
                $message .= '.';
            }
        } elseif ($overwriteCount > 0) {
            $message .= ' Peringatan: '.$overwriteCount.' overwrite.';
        }

        return redirect()->route($redirectRoute, $redirectParameters)->with('success', $message);
    }

    /**
     * Mengunduh template CSV yang otomatis terpisah per kolom di Excel.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_data_siswa.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');

            // Tambahkan UTF-8 BOM agar Excel langsung mengenali format kolom
            fwrite($handle, "\xEF\xBB\xBF");

            // Gunakan titik koma (;) sebagai pemisah kolom
            fputcsv($handle, ['no', 'nisn', 'nama_lengkap', 'kelas', 'tahun', 'jurusan'], ';');

            $contohKelas = Kelas::with('jurusan')->orderBy('id_kelas')->first();
            fputcsv($handle, [
                1,
                '0051234567',
                'Ahmad Subagyo',
                $contohKelas?->nama_kelas ?? '',
                $contohKelas?->tahun ?? '',
                $contohKelas?->jurusan?->nama_jurusan ?? '',
            ], ';');

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Memastikan kelas yang dipilih benar-benar terdaftar dan sesuai dengan jurusan serta tahun ajaran.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolveKelasTerpilih(array $validated): Kelas
    {
        $kelas = Kelas::with('jurusan')->find($validated['kelas']);

        if (! $kelas || $kelas->jurusan?->nama_jurusan !== $validated['jurusan']) {
            throw ValidationException::withMessages([
                'kelas' => 'Kelas yang dipilih tidak sesuai dengan jurusan.',
            ]);
        }

        if ((string) $kelas->tahun !== (string) $validated['tahun']) {
            throw ValidationException::withMessages([
                'kelas' => 'Kelas yang dipilih tidak sesuai dengan tahun ajaran.',
            ]);
        }

        return $kelas;
    }
}
