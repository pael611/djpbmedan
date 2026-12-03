@extends('layouts.app')
@section('title', 'Dashboard ' . $bidang->nama)
@section('content')
    @php
        $labelPeriode =
            ($bulan ?? null) && isset($daftarBulan[$bulan])
                ? $daftarBulan[$bulan] . ' ' . $tahun
                : ($triwulan ? 'Triwulan ' . $triwulan . ' ' . $tahun : 'Tahun ' . $tahun);
        $jumlahTinggi = $risiko->filter(fn($r) => (int) $r->besaran_risiko >= 16)->count();
        $jumlahDenganProyeksi = $risiko->filter(fn($r) => $r->proyeksi !== null)->count();
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Dashboard Bidang {{ $bidang->nama }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Periode {{ $labelPeriode }} · {{ $risiko->count() }} kejadian risiko</p>
            </div>
            @if (auth()->user()->isPrivileged())
                <a href="{{ route('risiko.create') }}"
                    class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                    + Tambah Kejadian Risiko
                </a>
            @endif
        </div>

        {{-- Filter --}}
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            @include('partials.filter')
        </div>

        {{-- Ringkasan Angka Cepat --}}
        <div class="grid grid-cols-3 divide-x divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-slate-500">Total Risiko</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $risiko->count() }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                    <span class="h-2 w-2 rounded-full bg-red-600"></span> Tinggi / Sangat Tinggi
                </p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $jumlahTinggi }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-slate-500">Memiliki Proyeksi</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $jumlahDenganProyeksi }}</p>
            </div>
        </div>

        {{-- Matriks 5x5: Saat Ini & Proyeksi --}}
        <div class="space-y-3">
            <div class="grid items-start gap-5 lg:grid-cols-2">
                <div class="min-w-0">
                    @include('partials.matriks', [
                        'matriks' => $matriksSaatIni,
                        'judul' => 'Matriks Risiko — Saat Ini',
                    ])
                </div>
                <div class="min-w-0">
                    @include('partials.matriks', [
                        'matriks' => $matriksProyeksi,
                        'judul' => 'Proyeksi Risiko (Rekomendasi Terbaru)',
                    ])
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                @include('partials.legenda')
            </div>
        </div>

        {{-- Daftar Risiko Bidang --}}
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                <h2 class="text-base font-bold text-[#005FAC]">Daftar Kejadian Risiko (Urut Prioritas)</h2>
                <span class="text-xs text-slate-500">{{ $risiko->count() }} data</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                        <tr>
                            <th class="w-16 px-4 py-2.5 text-center">Prioritas</th>
                            <th class="px-4 py-2.5">Kejadian Risiko &amp; Sasaran</th>
                            <th class="whitespace-nowrap px-4 py-2.5">Kategori · Area Dampak</th>
                            <th class="whitespace-nowrap px-4 py-2.5">Saat Ini</th>
                            <th class="whitespace-nowrap px-4 py-2.5">Proyeksi</th>
                            <th class="w-16 px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($risiko as $r)
                            @php
                                $klasifikasiSaatIni = $r->klasifikasi;
                                $klasifikasiProyeksi = $r->proyeksi?->klasifikasiRekomendasi;
                            @endphp
                            <tr class="align-top transition hover:bg-slate-50/80">
                                <td class="px-4 py-3 text-center">
                                    <div class="font-bold text-[#005FAC]">#{{ $loop->iteration }}</div>
                                    <div class="text-[11px] text-slate-400">ID {{ $r->id }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('risiko.show', $r) }}" class="font-medium text-slate-900 hover:text-[#005FAC] hover:underline">
                                        {{ \Illuminate\Support\Str::limit($r->kejadian_risiko, 90) }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($r->sasaran, 95) }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div class="font-medium text-slate-800">{{ $r->kategori_risiko ?? '—' }}</div>
                                    <div class="text-slate-500">{{ $r->area_dampak ?? (\App\Models\Risiko::areaDampakUntuk($r->bobot_area_dampak) ?? '—') }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 font-semibold text-slate-900">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full"
                                            style="background-color: {{ $klasifikasiSaatIni['hex'] }}"></span>
                                        {{ $r->besaran_risiko }}
                                        <span class="text-xs font-normal text-slate-500">({{ $klasifikasiSaatIni['label'] }})</span>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($r->proyeksi && $klasifikasiProyeksi)
                                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-900">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full"
                                                style="background-color: {{ $klasifikasiProyeksi['hex'] }}"></span>
                                            {{ $r->proyeksi->rekomendasi_besaran }}
                                            <span class="text-xs font-normal text-slate-500">({{ $klasifikasiProyeksi['label'] }})</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a class="font-semibold text-[#005FAC] hover:underline" href="{{ route('risiko.show', $r) }}">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data risiko untuk periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
