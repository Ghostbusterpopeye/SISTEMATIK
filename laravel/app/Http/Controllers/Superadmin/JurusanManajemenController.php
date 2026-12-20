<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JurusanManajemenController extends Controller
{
    /**
     * Menampilkan daftar jurusan beserta jumlah relasi terkait.
     */
    public function index(): View
    {
        $jurusans = Jurusan::withCount(['kelas', 'siswa', 'materi'])
            ->orderBy('nama_jurusan')
            ->get();

        return view('superadmin.jurusan.index', compact('jurusans'));
    }

    /**
     * Menyimpan data jurusan baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'nama_jurusan' => trim((string) $request->input('nama_jurusan')),
        ]);

        $validated = $request->validate([
            'nama_jurusan' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-zA-Z0-9\s&()\-]+$/',
                Rule::unique('jurusan', 'nama_jurusan'),
            ],
        ], [
            'nama_jurusan.required' => 'Nama jurusan wajib diisi.',
            'nama_jurusan.max' => 'Nama jurusan maksimal 60 karakter.',
            'nama_jurusan.regex' => 'Nama jurusan hanya boleh berisi huruf, angka, spasi, serta simbol &, (, ), dan -.',
            'nama_jurusan.unique' => 'Nama jurusan sudah terdaftar.',
        ]);

        Jurusan::create($validated);

        return redirect()->route('superadmin.jurusan.index')
            ->with('success', 'Jurusan berhasil ditambahkan.');
    }

    /**
     * Memperbarui data jurusan.
     */
    public function update(Request $request, Jurusan $jurusan): RedirectResponse
    {
        $request->merge([
            'nama_jurusan' => trim((string) $request->input('nama_jurusan')),
        ]);

        $validated = $request->validate([
            'nama_jurusan' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-zA-Z0-9\s&()\-]+$/',
                Rule::unique('jurusan', 'nama_jurusan')->ignore($jurusan->id_jurusan, 'id_jurusan'),
            ],
        ], [
            'nama_jurusan.required' => 'Nama jurusan wajib diisi.',
            'nama_jurusan.max' => 'Nama jurusan maksimal 60 karakter.',
            'nama_jurusan.regex' => 'Nama jurusan hanya boleh berisi huruf, angka, spasi, serta simbol &, (, ), dan -.',
            'nama_jurusan.unique' => 'Nama jurusan sudah terdaftar.',
        ]);

        $jurusan->update($validated);

        return redirect()->route('superadmin.jurusan.index')
            ->with('success', 'Jurusan berhasil diperbarui.');
    }

    /**
     * Menghapus data jurusan jika tidak memiliki relasi terkait.
     */
    public function destroy(Jurusan $jurusan): RedirectResponse
    {
        if ($jurusan->kelas()->exists()) {
            return back()->with('error', 'Jurusan tidak dapat dihapus karena masih memiliki data kelas terkait.');
        }

        if ($jurusan->siswa()->exists()) {
            return back()->with('error', 'Jurusan tidak dapat dihapus karena masih memiliki data siswa terkait.');
        }

        if ($jurusan->kelas()->whereHas('materi.quiz')->exists()) {
            return back()->with('error', 'Jurusan tidak dapat dihapus karena masih memiliki data quiz terkait.');
        }

        if ($jurusan->materi()->exists()) {
            return back()->with('error', 'Jurusan tidak dapat dihapus karena masih memiliki data materi terkait.');
        }

        $jurusan->delete();

        return redirect()->route('superadmin.jurusan.index')
            ->with('success', 'Jurusan berhasil dihapus.');
    }
}
