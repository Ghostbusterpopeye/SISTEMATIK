<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Materi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MateriController extends Controller
{
    /**
     * Menampilkan daftar materi di halaman Guru.
     */
    public function index(): View
    {
        $materis = Materi::with(['guru', 'kelas.jurusan'])->latest()->get();
        $admins = Guru::orderBy('nama_lengkap', 'asc')->get();
        $jurusans = Jurusan::orderBy('nama_jurusan', 'asc')->get();
        $kelases = Kelas::with('jurusan')
            ->orderBy('id_jurusan')
            ->orderBy('tingkat')
            ->orderBy('rombel')
            ->orderBy('tahun')
            ->get();

        return view('guru.materi.index', compact('materis', 'admins', 'jurusans', 'kelases'));
    }

    /**
     * Menyimpan materi baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas' => ['required', 'exists:kelas,id_kelas'],
            'tahun' => 'required|digits:4|integer|min:2020|max:2099',
            'jurusan' => ['required', 'exists:jurusan,nama_jurusan'],
            'isi_materi' => 'nullable|string',
            'upload_file' => 'required|mimes:pdf,pptx,ppt,doc,docx|max:25600',
        ], [
            'kelas.required' => 'Kelas wajib dipilih.',
            'kelas.exists' => 'Kelas yang dipilih tidak valid.',
            'jurusan.required' => 'Jurusan wajib dipilih.',
            'jurusan.exists' => 'Jurusan yang dipilih tidak valid.',
            'upload_file.required' => 'File modul materi wajib diupload.',
            'upload_file.mimes' => 'Format file harus PDF, PPT, PPTX, DOC, atau DOCX.',
            'upload_file.max' => 'Ukuran file tidak boleh lebih dari 25 MB.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.digits' => 'Tahun harus berupa 4 digit angka.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 2020.',
            'tahun.max' => 'Tahun maksimal 2099.',
        ]);

        $kelasModel = $this->resolveKelasTerpilih($validated);

        $request->validate([
            'judul_materi' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9 ]+$/',
                Rule::unique('materi', 'judul_materi')->where('id_kelas', $kelasModel->id_kelas),
            ],
        ], [
            'judul_materi.required' => 'Judul materi wajib diisi.',
            'judul_materi.regex' => 'Judul materi hanya boleh berisi huruf dan angka.',
            'judul_materi.unique' => 'Judul materi sudah ada untuk kelas dan jurusan yang sama.',
        ]);

        $filePath = null;
        if ($request->hasFile('upload_file')) {
            $filePath = $request->file('upload_file')->store('materi', 'public');
        }

        /** @var Guru $guru */
        $guru = Auth::guard('guru')->user();

        Materi::create([
            'judul_materi' => $request->judul_materi,
            'nip' => $guru->nip,
            'guru_id' => $guru->id,
            'id_kelas' => $kelasModel->id_kelas,
            'isi_materi' => $request->isi_materi ?? '',
            'upload_file' => $filePath,
        ]);

        return redirect()->route('materi.index')->with('success', 'Materi berhasil ditambahkan!');
    }

    /**
     * Menampilkan atau mengunduh file materi langsung untuk Guru.
     */
    public function show(Materi $materi): BinaryFileResponse|RedirectResponse
    {
        if ($materi->upload_file && Storage::disk('public')->exists($materi->upload_file)) {
            return response()->file(Storage::disk('public')->path($materi->upload_file));
        }

        return redirect()->route('materi.index')->with('error', 'File materi tidak ditemukan.');
    }

    /**
     * Menampilkan form edit materi.
     */
    public function edit(Materi $materi): View
    {
        $materi->load(['kelas.jurusan', 'guru']);
        $admins = Guru::orderBy('nama_lengkap', 'asc')->get();
        $jurusans = Jurusan::orderBy('nama_jurusan', 'asc')->get();
        $kelases = Kelas::with('jurusan')
            ->orderBy('id_jurusan')
            ->orderBy('tingkat')
            ->orderBy('rombel')
            ->orderBy('tahun')
            ->get();

        return view('guru.materi.edit', compact('materi', 'admins', 'jurusans', 'kelases'));
    }

    /**
     * Memperbarui data materi yang sudah ada.
     */
    public function update(Request $request, Materi $materi): RedirectResponse
    {
        $validated = $request->validate([
            'kelas' => ['required', 'exists:kelas,id_kelas'],
            'tahun' => 'required|digits:4|integer|min:2020|max:2099',
            'jurusan' => ['required', 'exists:jurusan,nama_jurusan'],
            'isi_materi' => 'nullable|string',
            'upload_file' => 'nullable|mimes:pdf,pptx,ppt,doc,docx|max:25600',
        ], [
            'kelas.required' => 'Kelas wajib dipilih.',
            'kelas.exists' => 'Kelas yang dipilih tidak valid.',
            'jurusan.required' => 'Jurusan wajib dipilih.',
            'jurusan.exists' => 'Jurusan yang dipilih tidak valid.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.digits' => 'Tahun harus berupa 4 digit angka.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 2020.',
            'tahun.max' => 'Tahun maksimal 2099.',
        ]);

        $kelasModel = $this->resolveKelasTerpilih($validated);

        $request->validate([
            'judul_materi' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9 ]+$/',
                Rule::unique('materi', 'judul_materi')
                    ->ignore($materi->id_materi, 'id_materi')
                    ->where('id_kelas', $kelasModel->id_kelas),
            ],
        ], [
            'judul_materi.required' => 'Judul materi wajib diisi.',
            'judul_materi.regex' => 'Judul materi hanya boleh berisi huruf dan angka.',
            'judul_materi.unique' => 'Judul materi sudah ada untuk kelas dan jurusan yang sama.',
        ]);

        $data = [
            'judul_materi' => $request->judul_materi,
            'nip' => $materi->nip ?? $materi->guru?->nip,
            'guru_id' => $materi->guru_id ?? $materi->guru?->id,
            'id_kelas' => $kelasModel->id_kelas,
            'isi_materi' => $request->isi_materi ?? '',
        ];

        if ($request->hasFile('upload_file')) {
            if ($materi->upload_file && Storage::disk('public')->exists($materi->upload_file)) {
                Storage::disk('public')->delete($materi->upload_file);
            }
            $data['upload_file'] = $request->file('upload_file')->store('materi', 'public');
        }

        $materi->update($data);

        return redirect()->route('materi.index')->with('success', 'Materi berhasil diperbarui!');
    }

    /**
     * Menghapus materi beserta file lampirannya.
     */
    public function destroy(Materi $materi): RedirectResponse
    {
        if ($materi->upload_file && Storage::disk('public')->exists($materi->upload_file)) {
            Storage::disk('public')->delete($materi->upload_file);
        }

        $materi->delete();

        return redirect()->route('materi.index')->with('success', 'Materi berhasil dihapus!');
    }

    /**
     * Memastikan kelas yang dipilih terdaftar dan sesuai dengan jurusan serta tahun ajaran.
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
