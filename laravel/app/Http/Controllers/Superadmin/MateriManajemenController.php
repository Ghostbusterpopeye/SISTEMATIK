<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Materi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MateriManajemenController extends Controller
{
    /**
     * Menampilkan daftar materi di halaman Superadmin.
     */
    public function index(): View
    {
        $materis = Materi::with(['guru', 'kelas.jurusan'])->latest()->get();
        $admins = Guru::orderBy('nama_lengkap', 'asc')->get();

        return view('superadmin.materi.index', compact('materis', 'admins'));
    }

    /**
     * Menyimpan materi baru ke database (oleh Superadmin).
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'guru_id' => 'required|exists:guru,id',
            'kelas' => 'required|in:X-1,X-2,X 1,X 2,10 1,10 2,10-1,10-2',
            'tahun' => 'required|digits:4|integer|min:2020|max:2099',
            'jurusan' => 'required|in:Teknik Alat Berat,Teknik Kendaraan Ringan,Teknik Sepeda Motor,Teknik Pemesinan,Teknik Instalasi Listrik,Teknik Pembangkit Listrik,Teknik Mekatronika,Teknik Audio Video,Teknik Komputer & Jaringan,Teknik Konstruksi & Perumahan,Desain Permodelan & Informasi Bangunan,Desain Komunikasi Visual',
            'isi_materi' => 'nullable|string',
            'upload_file' => 'required|mimes:pdf,pptx,ppt,doc,docx|max:25600',
        ], [
            'guru_id.required' => 'Guru pengampu wajib dipilih.',
            'guru_id.exists' => 'Guru yang dipilih tidak valid.',
            'kelas.required' => 'Kelas wajib dipilih.',
            'jurusan.required' => 'Jurusan wajib dipilih.',
            'upload_file.required' => 'File modul materi wajib diupload.',
            'upload_file.mimes' => 'Format file harus PDF, PPT, PPTX, DOC, atau DOCX.',
            'upload_file.max' => 'Ukuran file tidak boleh lebih dari 25 MB.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.digits' => 'Tahun harus berupa 4 digit angka.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 2020.',
            'tahun.max' => 'Tahun maksimal 2099.',
        ]);

        $parts = preg_split('/[\s\-]+/', (string) $request->input('kelas'));
        $tingkat = Kelas::parseTingkat($parts[0] ?? 10);
        $rombel = (int) ($parts[1] ?? 1);
        $kelasModel = Kelas::findOrCreateByNama($request->input('jurusan'), $tingkat, $rombel, (string) $request->input('tahun'));

        $request->validate([
            'judul_materi' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9 ]+$/',
                Rule::unique('materi', 'judul_materi')->where('id_kelas', $kelasModel?->id_kelas),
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

        $guru = Guru::find($request->input('guru_id'));

        Materi::create([
            'judul_materi' => $request->judul_materi,
            'nip' => $guru?->nip,
            'guru_id' => $guru?->id,
            'nip_superadmin' => Auth::guard('superadmin')->id(),
            'id_kelas' => $kelasModel?->id_kelas,
            'isi_materi' => $request->isi_materi ?? '',
            'upload_file' => $filePath,
        ]);

        return redirect()->route('superadmin.materi.index')->with('success', 'Materi berhasil ditambahkan!');
    }

    /**
     * Menampilkan atau mengunduh file materi langsung untuk Superadmin.
     */
    public function show(Materi $materi): BinaryFileResponse|RedirectResponse
    {
        if ($materi->upload_file && Storage::disk('public')->exists($materi->upload_file)) {
            return response()->file(Storage::disk('public')->path($materi->upload_file));
        }

        return redirect()->route('superadmin.materi.index')->with('error', 'File materi tidak ditemukan.');
    }

    /**
     * Menampilkan form edit materi.
     */
    public function edit(Materi $materi): View
    {
        $materi->load(['guru', 'kelas.jurusan']);
        $admins = Guru::orderBy('nama_lengkap', 'asc')->get();

        return view('superadmin.materi.edit', compact('materi', 'admins'));
    }

    /**
     * Memperbarui data materi yang sudah ada.
     */
    public function update(Request $request, Materi $materi): RedirectResponse
    {
        $request->validate([
            'guru_id' => 'required|exists:guru,id',
            'kelas' => 'required|in:X-1,X-2,X 1,X 2,10 1,10 2,10-1,10-2',
            'tahun' => 'required|digits:4|integer|min:2020|max:2099',
            'jurusan' => 'required|in:Teknik Alat Berat,Teknik Kendaraan Ringan,Teknik Sepeda Motor,Teknik Pemesinan,Teknik Instalasi Listrik,Teknik Pembangkit Listrik,Teknik Mekatronika,Teknik Audio Video,Teknik Komputer & Jaringan,Teknik Konstruksi & Perumahan,Desain Permodelan & Informasi Bangunan,Desain Komunikasi Visual',
            'isi_materi' => 'nullable|string',
            'upload_file' => 'nullable|mimes:pdf,pptx,ppt,doc,docx|max:25600',
        ], [
            'guru_id.required' => 'Guru pengampu wajib dipilih.',
            'guru_id.exists' => 'Guru yang dipilih tidak valid.',
            'kelas.required' => 'Kelas wajib dipilih.',
            'jurusan.required' => 'Jurusan wajib dipilih.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.digits' => 'Tahun harus berupa 4 digit angka.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 2020.',
            'tahun.max' => 'Tahun maksimal 2099.',
        ]);

        $parts = preg_split('/[\s\-]+/', (string) $request->input('kelas'));
        $tingkat = Kelas::parseTingkat($parts[0] ?? 10);
        $rombel = (int) ($parts[1] ?? 1);
        $kelasModel = Kelas::findOrCreateByNama($request->input('jurusan'), $tingkat, $rombel, (string) $request->input('tahun'));

        $request->validate([
            'judul_materi' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9 ]+$/',
                Rule::unique('materi', 'judul_materi')
                    ->ignore($materi->id_materi, 'id_materi')
                    ->where('id_kelas', $kelasModel?->id_kelas),
            ],
        ], [
            'judul_materi.required' => 'Judul materi wajib diisi.',
            'judul_materi.regex' => 'Judul materi hanya boleh berisi huruf dan angka.',
            'judul_materi.unique' => 'Judul materi sudah ada untuk kelas dan jurusan yang sama.',
        ]);

        $guru = Guru::find($request->input('guru_id'));

        $data = [
            'judul_materi' => $request->judul_materi,
            'nip' => $guru?->nip,
            'guru_id' => $guru?->id,
            'nip_superadmin' => Auth::guard('superadmin')->id() ?? $materi->nip_superadmin,
            'id_kelas' => $kelasModel?->id_kelas,
            'isi_materi' => $request->isi_materi ?? '',
        ];

        if ($request->hasFile('upload_file')) {
            if ($materi->upload_file && Storage::disk('public')->exists($materi->upload_file)) {
                Storage::disk('public')->delete($materi->upload_file);
            }
            $data['upload_file'] = $request->file('upload_file')->store('materi', 'public');
        }

        $materi->update($data);

        return redirect()->route('superadmin.materi.index')->with('success', 'Materi berhasil diperbarui!');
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

        return redirect()->route('superadmin.materi.index')->with('success', 'Materi berhasil dihapus!');
    }
}
