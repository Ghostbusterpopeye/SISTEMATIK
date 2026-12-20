@extends('layouts.app')

@section('title', 'Kelola Jurusan — Superadmin Portal')

@section('content')
<div class="flex min-h-screen bg-slate-100 font-sans text-slate-800">
    @include('superadmin.partials.sidebar', ['menu' => 'jurusan'])

    <div class="flex-1 flex flex-col min-w-0">
        @include('superadmin.partials.header')

        <main class="p-6 lg:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold text-slate-900 tracking-tight">Kelola Jurusan</h1>
                    <p class="text-xs text-slate-500 mt-1">Tambah, perbarui, atau hapus data jurusan sekolah.</p>
                </div>
                <span class="rounded-full bg-[#4a101d]/10 text-[#4a101d] px-3.5 py-1 text-xs font-bold shadow-xs self-start sm:self-auto">
                    {{ $jurusans->count() }} Jurusan
                </span>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-2xl border border-slate-200/70 shadow-sm h-fit">
                    <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Jurusan Baru</h2>

                    <form action="{{ route('superadmin.jurusan.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="nama_jurusan" class="block text-slate-700 text-xs font-bold mb-1.5">
                                Nama Jurusan <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   name="nama_jurusan"
                                   id="nama_jurusan"
                                   value="{{ old('nama_jurusan') }}"
                                   required
                                   maxlength="60"
                                   placeholder="Contoh: Teknik Komputer & Jaringan"
                                   class="w-full border rounded-xl px-3 py-2 text-sm text-slate-700 bg-white {{ $errors->has('nama_jurusan') ? 'border-red-400 bg-red-50' : 'border-slate-300' }}">
                            @error('nama_jurusan')
                                <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit"
                                class="w-full rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-bold text-slate-950 shadow-md hover:bg-amber-400 transition cursor-pointer">
                            + Tambah Jurusan
                        </button>
                    </form>
                </div>

                <div class="xl:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/70 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900 mb-4">Daftar Jurusan</h2>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/80 text-slate-700 uppercase tracking-wider font-bold">
                                    <th class="px-4 py-3 rounded-l-xl">Nama Jurusan</th>
                                    <th class="px-4 py-3 text-center">Kelas</th>
                                    <th class="px-4 py-3 text-center">Siswa</th>
                                    <th class="px-4 py-3 text-center">Materi</th>
                                    <th class="px-4 py-3 text-right rounded-r-xl">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($jurusans as $jurusan)
                                    @php
                                        $punyaRelasi = ($jurusan->kelas_count + $jurusan->siswa_count + $jurusan->materi_count) > 0;
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $jurusan->nama_jurusan }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex items-center justify-center min-w-7 px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/60 font-bold text-[10px]">
                                                {{ $jurusan->kelas_count }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex items-center justify-center min-w-7 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60 font-bold text-[10px]">
                                                {{ $jurusan->siswa_count }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex items-center justify-center min-w-7 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/60 font-bold text-[10px]">
                                                {{ $jurusan->materi_count }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center justify-end gap-3">
                                                <button type="button"
                                                        onclick="openEditJurusanModal({{ $jurusan->id_jurusan }}, @js($jurusan->nama_jurusan))"
                                                        class="text-amber-600 font-medium hover:underline cursor-pointer">
                                                    Edit
                                                </button>
                                                @if ($punyaRelasi)
                                                    <button type="button"
                                                            disabled
                                                            title="Tidak dapat dihapus karena masih memiliki data terkait."
                                                            class="text-slate-400 font-medium cursor-not-allowed">
                                                        Hapus
                                                    </button>
                                                @else
                                                    <form action="{{ route('superadmin.jurusan.destroy', $jurusan) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus jurusan ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 font-medium hover:underline cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-400 font-medium">
                                            Belum ada data jurusan. Tambahkan jurusan pertama di samping.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

@include('superadmin.partials.modals')
@endsection
