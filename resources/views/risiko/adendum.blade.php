@extends('layouts.app')
@section('title', 'Adendum Piagam Manajemen Risiko')
@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Adendum Piagam Manajemen Risiko | Tahun {{ $tahun }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Rangkum perubahan dari jejak audit (riwayat perubahan) menjadi dokumen resmi Adendum Piagam (Sebelum vs Setelah Adendum) sesuai KMK-105.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('risiko.adendum.index') }}" class="flex items-center gap-2">
                    <label for="tahun-adendum" class="text-xs font-medium text-slate-600">Tahun</label>
                    <input id="tahun-adendum" type="number" name="tahun" min="2020" max="2100" value="{{ $tahun }}"
                        onchange="this.form.requestSubmit()"
                        class="h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                </form>
                <a href="{{ route('risiko.penetapan', ['tahun' => $tahun]) }}"
                    class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Kembali ke Penetapan
                </a>
            </div>
        </div>

        {{-- Form Terbitkan Adendum Baru --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Terbitkan Adendum Piagam Baru</h2>
                <p class="mt-0.5 text-xs text-slate-500">Menampilkan hasil akhir perubahan yang telah disetujui Admin (1 baris per kejadian risiko, tanpa duplikasi validasi Kepala Bidang).</p>
            </div>

            @if ($riwayatFormatted->isNotEmpty())
                <form method="POST" action="{{ route('risiko.adendum.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                        <div>
                            <label for="nomor_adendum" class="mb-1 block text-xs font-semibold text-slate-700">Nomor Adendum</label>
                            <input id="nomor_adendum" type="text" name="nomor_adendum" value="{{ old('nomor_adendum', $nomorDefault) }}"
                                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                        </div>
                        <div>
                            <label for="judul" class="mb-1 block text-xs font-semibold text-slate-700">Judul Dokumen</label>
                            <input id="judul" type="text" name="judul" value="{{ old('judul', 'Adendum Piagam Manajemen Risiko Tahun ' . $tahun) }}"
                                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                        </div>
                        <div>
                            <label for="tanggal_terbit" class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Terbit</label>
                            <input id="tanggal_terbit" type="date" name="tanggal_terbit" value="{{ old('tanggal_terbit', now()->toDateString()) }}"
                                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label for="dasar_perubahan" class="mb-1 block text-xs font-semibold text-slate-700">Dasar / Alasan Penerbitan Adendum</label>
                        <textarea id="dasar_perubahan" name="dasar_perubahan" rows="2"
                            placeholder="Contoh: Hasil Rapat UPR Triwulan berjalan dan penyesuaian ketetapan IRU / status berlaku risiko."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ old('dasar_perubahan') }}</textarea>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="w-10 px-3 py-2.5 text-center">Pilih</th>
                                    <th class="px-3 py-2.5">Nomor &amp; Kejadian Risiko</th>
                                    <th class="px-3 py-2.5">Aksi &amp; Ringkasan</th>
                                    <th class="px-3 py-2.5">Sebelum Adendum</th>
                                    <th class="px-3 py-2.5">Setelah Adendum</th>
                                    <th class="px-3 py-2.5">Waktu &amp; Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($riwayatFormatted as $rw)
                                    <tr class="align-top {{ $rw['sudah_diadendum'] ? 'bg-slate-50/60' : 'hover:bg-slate-50/70' }}">
                                        <td class="px-3 py-2.5 text-center">
                                            <input type="checkbox" name="riwayat_ids[]" value="{{ $rw['id'] }}"
                                                @checked(! $rw['sudah_diadendum'])
                                                class="mt-0.5 accent-[#005FAC]">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-bold text-[#005FAC]">{{ $rw['nomor_risiko'] }}</div>
                                            <div class="font-medium text-slate-900">{{ $rw['kejadian_risiko'] }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $rw['bidang'] }}</div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <span class="inline-block rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-700">{{ $rw['aksi_label'] }}</span>
                                            <div class="mt-1 text-slate-700">{{ $rw['ringkasan'] }}</div>
                                            @if ($rw['alasan'] !== '-')
                                                <div class="mt-0.5 text-[11px] text-slate-500">Alasan: {{ $rw['alasan'] }}</div>
                                            @endif
                                        </td>
                                        <td class="max-w-[260px] whitespace-pre-line px-3 py-2.5 text-slate-600">{{ $rw['sebelum'] }}</td>
                                        <td class="max-w-[260px] whitespace-pre-line px-3 py-2.5 text-slate-800">{{ $rw['sesudah'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-2.5">
                                            <div class="text-slate-600">{{ $rw['terjadi_pada'] }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $rw['pelaku'] }}</div>
                                            @if ($rw['sudah_diadendum'])
                                                <span class="mt-1 inline-block rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800">Sudah diadendum</span>
                                            @else
                                                <span class="mt-1 inline-block rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Belum diadendum</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button type="submit"
                            class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                            Terbitkan Adendum Piagam
                        </button>
                    </div>
                </form>
            @else
                <p class="mt-4 text-sm text-slate-500">Belum ada catatan perubahan (riwayat perubahan) untuk tahun {{ $tahun }}.</p>
            @endif
        </section>

        {{-- Daftar Adendum yang Sudah Diterbitkan --}}
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-5 py-3.5">
                <h2 class="text-base font-bold text-[#005FAC]">Arsip Adendum Piagam Tahun {{ $tahun }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Nomor Adendum</th>
                            <th class="px-4 py-3">Judul &amp; Dasar Perubahan</th>
                            <th class="px-4 py-3">Tanggal Terbit</th>
                            <th class="px-4 py-3 text-center">Butir Perubahan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($adendumList as $adendum)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 font-bold text-[#005FAC]">{{ $adendum->nomor_adendum }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $adendum->judul }}</div>
                                    @if ($adendum->dasar_perubahan)
                                        <div class="mt-0.5 text-xs text-slate-500">{{ $adendum->dasar_perubahan }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    {{ $adendum->tanggal_terbit?->format('d/m/Y') }}
                                    <div class="text-[11px] text-slate-400">Oleh {{ $adendum->penerbit?->name ?? 'Admin' }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="rounded-full bg-[#005FAC]/10 px-2.5 py-0.5 text-xs font-semibold text-[#005FAC]">
                                        {{ $adendum->jumlah_perubahan }} perubahan
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('risiko.adendum.pdf', $adendum) }}"
                                            class="inline-flex h-8 items-center rounded-lg bg-[#FAB715] px-3 text-xs font-bold text-slate-900 transition hover:bg-[#e6a300]">
                                            Unduh PDF
                                        </a>
                                        <a href="{{ route('risiko.adendum.edit', $adendum) }}"
                                            class="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('risiko.adendum.destroy', $adendum) }}"
                                            onsubmit="return confirm('Hapus Adendum Piagam {{ addslashes($adendum->nomor_adendum) }}? Butir riwayat perubahan terkait akan kembali tersedia untuk diadendum ulang.');"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex h-8 items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-slate-500">
                                    Belum ada Adendum Piagam yang diterbitkan pada tahun {{ $tahun }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
