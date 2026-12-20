<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KelasManajemenController extends Controller
{
    /**
     * Menampilkan daftar kelas/rombel beserta jumlah relasi terkait.
     */
    public function index(): View
    {
        $daftarKelas = Kelas::with('jurusan')
            ->withCount(['siswa', 'materi'])
            ->orderBy('id_jurusan')
            ->orderBy('tingkat')
            ->orderBy('rombel')
            ->orderBy('tahun')
            ->get();

        $jurusans = Jurusan::orderBy('nama_jurusan')->get();

        return view('superadmin.kelas.index', compact('daftarKelas', 'jurusans'));
    }

    /**
     * Menyimpan data kelas/rombel baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'tingkat' => Kelas::parseTingkat($request->input('tingkat')),
        ]);

        $validated = $request->validate([
            'id_jurusan' => ['required', 'integer', 'exists:jurusan,id_jurusan'],
            'tingkat' => ['required', 'integer', 'between:10,12'],
            'rombel' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('kelas')->where(fn ($query) => $query
                    ->where('id_jurusan', $request->input('id_jurusan'))
                    ->where('tingkat', $request->input('tingkat'))
                    ->where('tahun', $request->input('tahun'))),
            ],
            'tahun' => ['required', 'digits:4'],
        ], [
            'id_jurusan.required' => 'Jurusan wajib dipilih.',
            'id_jurusan.exists' => 'Jurusan yang dipilih tidak valid.',
            'tingkat.required' => 'Tingkat wajib dipilih.',
            'tingkat.integer' => 'Tingkat tidak valid.',
            'tingkat.between' => 'Tingkat harus 10, 11, atau 12 (X, XI, atau XII).',
            'rombel.required' => 'Rombel wajib diisi.',
            'rombel.integer' => 'Rombel harus berupa angka.',
            'rombel.min' => 'Rombel minimal 1.',
            'rombel.unique' => 'Kelas dengan jurusan, tingkat, rombel, dan tahun tersebut sudah ada.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.digits' => 'Tahun wajib tepat 4 digit angka.',
        ]);

        Kelas::create($validated);

        return redirect()->route('superadmin.kelas.index')
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    /**
     * Memperbarui data kelas/rombel.
     */
    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $request->merge([
            'tingkat' => Kelas::parseTingkat($request->input('tingkat')),
        ]);

        $validated = $request->validate([
            'id_jurusan' => ['required', 'integer', 'exists:jurusan,id_jurusan'],
            'tingkat' => ['required', 'integer', 'between:10,12'],
            'rombel' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('kelas')->where(fn ($query) => $query
                    ->where('id_jurusan', $request->input('id_jurusan'))
                    ->where('tingkat', $request->input('tingkat'))
                    ->where('tahun', $request->input('tahun')))
                    ->ignore($kelas->id_kelas, 'id_kelas'),
            ],
            'tahun' => ['required', 'digits:4'],
        ], [
            'id_jurusan.required' => 'Jurusan wajib dipilih.',
            'id_jurusan.exists' => 'Jurusan yang dipilih tidak valid.',
            'tingkat.required' => 'Tingkat wajib dipilih.',
            'tingkat.integer' => 'Tingkat tidak valid.',
            'tingkat.between' => 'Tingkat harus 10, 11, atau 12 (X, XI, atau XII).',
            'rombel.required' => 'Rombel wajib diisi.',
            'rombel.integer' => 'Rombel harus berupa angka.',
            'rombel.min' => 'Rombel minimal 1.',
            'rombel.unique' => 'Kelas dengan jurusan, tingkat, rombel, dan tahun tersebut sudah ada.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.digits' => 'Tahun wajib tepat 4 digit angka.',
        ]);

        $kelas->update($validated);

        return redirect()->route('superadmin.kelas.index')
            ->with('success', 'Kelas berhasil diperbarui.');
    }

    /**
     * Menghapus data kelas/rombel jika tidak memiliki relasi terkait.
     */
    public function destroy(Kelas $kelas): RedirectResponse
    {
        if ($kelas->siswa()->exists()) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena masih memiliki data siswa terkait.');
        }

        if ($kelas->materi()->exists()) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena masih memiliki data materi terkait.');
        }

        $kelas->delete();

        return redirect()->route('superadmin.kelas.index')
            ->with('success', 'Kelas berhasil dihapus.');
    }
}
