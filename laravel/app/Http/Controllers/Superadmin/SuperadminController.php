<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\PenggunaSiswa;
use App\Models\Quiz;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SuperadminController extends Controller
{
    /**
     * Menampilkan dashboard utama superadmin beserta data guru dan siswa.
     */
    public function index(Request $request)
    {
        $search = trim($request->query('search', ''));
        $menu = $request->query('menu', 'dashboard');

        if (! in_array($menu, ['dashboard', 'guru', 'siswa'], true)) {
            $menu = 'dashboard';
        }

        $guruQuery = Guru::orderBy('nama_lengkap');
        if ($search !== '') {
            $guruQuery->where(function ($q) use ($search) {
                $q->where('nip', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }

        // Dashboard menampilkan data; menu guru memakai paginator 10 per halaman.
        if ($menu === 'guru') {
            $gurus = $guruQuery->paginate(10, ['*'], 'guru_page');
        } else {
            $gurus = $guruQuery->take(7)->get();
        }

        $siswaQuery = PenggunaSiswa::with('kelas.jurusan')->orderBy('nama_lengkap');
        if ($search !== '') {
            $siswaQuery->where(function ($q) use ($search) {
                $q->where('nisn', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhereHas('kelas', function ($kq) use ($search) {
                        $kq->where('tingkat', 'like', "%{$search}%")
                            ->orWhere('rombel', 'like', "%{$search}%")
                            ->orWhere('tahun', 'like', "%{$search}%")
                            ->orWhereHas('jurusan', function ($jq) use ($search) {
                                $jq->where('nama_jurusan', 'like', "%{$search}%");
                            });
                    });
            });
        }

        // Dashboard menampilkan 5 data; menu siswa memakai paginator 10 per halaman.
        if ($menu === 'siswa') {
            $siswas = $siswaQuery->paginate(10, ['*'], 'siswa_page');
        } else {
            $siswas = $siswaQuery->take(7)->get();
        }

        $guruTotal = Guru::count();
        $siswaTotal = PenggunaSiswa::count();

        $materiCount = Materi::count();
        $quizCount = Quiz::count();
        $sertifikatCount = Sertifikat::count();
        $superadmin = Auth::guard('superadmin')->user();
        $jurusans = Jurusan::orderBy('nama_jurusan')->get();
        $kelases = Kelas::with('jurusan')
            ->orderBy('id_jurusan')
            ->orderBy('tingkat')
            ->orderBy('rombel')
            ->orderBy('tahun')
            ->get();

        return view('superadmin.index', compact(
            'gurus',
            'guruTotal',
            'siswas',
            'siswaTotal',
            'materiCount',
            'quizCount',
            'sertifikatCount',
            'menu',
            'superadmin',
            'search',
            'jurusans',
            'kelases'
        ));
    }
}
