@extends('layouts.app')

@section('title', 'Kelola Rombel / Kelas — Superadmin Portal')

@section('content')
<div class="flex min-h-screen bg-slate-100 font-sans text-slate-800">
    @include('superadmin.partials.sidebar', ['menu' => 'kelas'])

    <div class="flex-1 flex flex-col min-w-0">
        @include('superadmin.partials.header')

        <main class="p-6 lg:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold text-slate-900 tracking-tight">Kelola Rombel / Kelas</h1>
                    <p class="text-xs text-slate-500 mt-1">Kelola data rombel per jurusan, termasuk tingkat, rombel, dan tahun ajaran.</p>
                </div>
                <span class="rounded-full bg-[#4a101d]/10 text-[#4a101d] px-3.5 py-1 text-xs font-bold shadow-xs self-start sm:self-auto">
                    {{ $daftarKelas->count() }} Kelas
                </span>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-2xl border border-slate-200/70 shadow-sm h-fit">
                    <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Kelas Baru</h2>

                    <form action="{{ route('superadmin.kelas.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="id_jurusan" class="block text-slate-700 text-xs font-bold mb-1.5">
                                Jurusan <span class="text-red-500">*</span>
                            </label>
                            <select name="id_jurusan"
                                    id="id_jurusan"
                                    required
                                    class="w-full border rounded-xl px-3 py-2 text-sm text-slate-700 bg-white {{ $errors->has('id_jurusan') ? 'border-red-400 bg-red-50' : 'border-slate-300' }}">
                                <option value="" disabled {{ old('id_jurusan') ? '' : 'selected' }}>-- Pilih Jurusan --</option>
                                @foreach ($jurusans as $jurusan)
                                    <option value="{{ $jurusan->id_jurusan }}" {{ old('id_jurusan') == $jurusan->id_jurusan ? 'selected' : '' }}>
                                        {{ $jurusan->nama_jurusan }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_jurusan')
                                <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tingkat" class="block text-slate-700 text-xs font-bold mb-1.5">
                                Tingkat <span class="text-red-500">*</span>
                            </label>
                            <select name="tingkat"
                                    id="tingkat"
                                    required
                                    class="w-full border rounded-xl px-3 py-2 text-sm text-slate-700 bg-white {{ $errors->has('tingkat') ? 'border-red-400 bg-red-50' : 'border-slate-300' }}">
                                <option value="" disabled {{ old('tingkat') ? '' : 'selected' }}>-- Pilih Tingkat --</option>
                                <option value="10" {{ old('tingkat') == '10' || old('tingkat') === 'X' ? 'selected' : '' }}>X (10)</option>
                                <option value="11" {{ old('tingkat') == '11' || old('tingkat') === 'XI' ? 'selected' : '' }}>XI (11)</option>
                                <option value="12" {{ old('tingkat') == '12' || old('tingkat') === 'XII' ? 'selected' : '' }}>XII (12)</option>
                            </select>
                            @error('tingkat')
                                <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="rombel" class="block text-slate-700 text-xs font-bold mb-1.5">
                                Rombel <span class="text-red-500">*</span>
                            </label>
                            <input type="number"
                                   name="rombel"
                                   id="rombel"
                                   value="{{ old('rombel') }}"
                                   min="1"
                                   required
                                   placeholder="Contoh: 1"
                                   class="w-full border rounded-xl px-3 py-2 text-sm text-slate-700 bg-white {{ $errors->has('rombel') ? 'border-red-400 bg-red-50' : 'border-slate-300' }}">
                            @error('rombel')
                                <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tahun" class="block text-slate-700 text-xs font-bold mb-1.5">
                                Tahun Ajaran <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   name="tahun"
                                   id="tahun"
                                   value="{{ old('tahun', date('Y')) }}"
                                   maxlength="4"
                                   inputmode="numeric"
                                   pattern="[0-9]{4}"
                                   required
                                   placeholder="Contoh: 2026"
                                   class="w-full border rounded-xl px-3 py-2 text-sm text-slate-700 bg-white {{ $errors->has('tahun') ? 'border-red-400 bg-red-50' : 'border-slate-300' }}">
                            @error('tahun')
                                <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                class="w-full rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-bold text-slate-950 shadow-md hover:bg-amber-400 transition cursor-pointer">
                            + Tambah Kelas
                        </button>
                    </form>
                </div>

                <div class="xl:col-span-2 space-y-5">
                    @forelse ($daftarKelas->groupBy(fn ($item) => $item->jurusan?->nama_jurusan ?? 'Tanpa Jurusan') as $namaJurusan => $items)
                        <div class="bg-white p-6 rounded-2xl border border-slate-200/70 shadow-sm">
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <h2 class="text-base font-bold text-slate-900">{{ $namaJurusan }}</h2>
                                <span class="rounded-full bg-blue-50 text-blue-700 border border-blue-200/60 px-3 py-0.5 text-[10px] font-bold">
                                    {{ $items->count() }} Kelas
                                </span>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-200 bg-slate-50/80 text-slate-700 uppercase tracking-wider font-bold">
                                            <th class="px-4 py-3 rounded-l-xl">Kelas</th>
                                            <th class="px-4 py-3">Tahun</th>
                                            <th class="px-4 py-3 text-center">Siswa</th>
                                            <th class="px-4 py-3 text-center">Materi</th>
                                            <th class="px-4 py-3 text-right rounded-r-xl">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($items as $kelasItem)
                                            @php
                                                $punyaRelasi = ($kelasItem->siswa_count + $kelasItem->materi_count) > 0;
                                            @endphp
                                            <tr class="hover:bg-slate-50/80 transition">
                                                <td class="px-4 py-3 font-semibold text-slate-800">
                                                    {{ $kelasItem->nama_kelas }}
                                                </td>
                                                <td class="px-4 py-3 text-slate-600">{{ $kelasItem->tahun }}</td>
                                                <td class="px-4 py-3 text-center">
                                                    <span class="inline-flex items-center justify-center min-w-7 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60 font-bold text-[10px]">
                                                        {{ $kelasItem->siswa_count }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    <span class="inline-flex items-center justify-center min-w-7 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/60 font-bold text-[10px]">
                                                        {{ $kelasItem->materi_count }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <div class="flex items-center justify-end gap-3">
                                                        <button type="button"
                                                                onclick="openEditKelasModal({{ $kelasItem->id_kelas }}, {{ $kelasItem->id_jurusan }}, {{ $kelasItem->tingkat }}, {{ $kelasItem->rombel }}, @js($kelasItem->tahun))"
                                                                class="text-amber-600 font-medium hover:underline cursor-pointer">
                                                            Edit
                                                        </button>
                                                        @if ($punyaRelasi)
                                                            <button type="button"
                                                                    disabled
                                                                    title="Tidak dapat dihapus karena masih memiliki siswa atau materi terkait."
                                                                    class="text-slate-400 font-medium cursor-not-allowed">
                                                                Hapus
                                                            </button>
                                                        @else
                                                            <form action="{{ route('superadmin.kelas.destroy', $kelasItem) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus kelas ini?')">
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
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white p-8 rounded-2xl border border-slate-200/70 shadow-sm text-center text-slate-400 font-medium text-xs">
                            Belum ada data kelas. Tambahkan kelas pertama di samping.
                        </div>
                    @endforelse
                </div>
            </div>
        </main>
    </div>
</div>

@include('superadmin.partials.modals')
@endsection
