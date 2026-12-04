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
        $bulanSingkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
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
                    + Input Kejadian Risiko Baru
                </a>
            @endif
        </div>

        {{-- Filter --}}
        <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs px-4 py-3">
            @include('partials.filter')
        </div>

        {{-- Ringkasan Angka Cepat --}}
        <div class="grid grid-cols-3 divide-x divide-slate-200 overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-slate-500">Total Risiko ({{ $tahun }})</p>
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
                        'judul' => 'Matriks Risiko — Saat Ini (' . $labelPeriode . ')',
                    ])
                </div>
                <div class="min-w-0">
                    @include('partials.matriks', [
                        'matriks' => $matriksProyeksi,
                        'judul' => 'Proyeksi Risiko (Rekomendasi Terbaru)',
                    ])
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs px-4 py-3">
                @include('partials.legenda')
            </div>
        </div>

        {{-- Daftar Risiko Bidang DIPISAH PER TABEL BERDASARKAN TAHUN + PROGRES PER BULAN (JAN-DES) --}}
        @forelse ($risikoPerTahun as $tahunTabel => $daftarRisikoTahun)
            <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                    <div>
                        <h2 class="text-base font-bold text-[#005FAC]">Kejadian Risiko Bidang {{ $bidang->nama }} — Tahun {{ $tahunTabel }}</h2>
                        <p class="text-xs text-slate-500">Status progres bulanan: hijau disetujui · kuning menunggu · merah perlu perbaikan.</p>
                    </div>
                    <span class="text-xs text-slate-500">{{ $daftarRisikoTahun->count() }} risiko aktif</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="w-14 px-3 py-2.5 text-center">Prioritas</th>
                                <th class="min-w-[220px] px-3 py-2.5">Kejadian Risiko &amp; Sasaran</th>
                                <th class="whitespace-nowrap px-3 py-2.5">Besaran</th>
                                @foreach ($bulanSingkat as $noBulan => $namaSingkat)
                                    <th class="w-8 px-1 py-2.5 text-center text-[11px]">{{ $namaSingkat }}</th>
                                @endforeach
                                <th class="w-16 px-3 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($daftarRisikoTahun as $r)
                                @php
                                    $klasifikasiSaatIni = $r->klasifikasi;
                                    $semuaProgres = $r->rencana->flatMap->progres->where('tahun', (int) $tahunTabel);
                                @endphp
                                <tr class="align-middle transition hover:bg-slate-50/80">
                                    <td class="px-3 py-3 text-center">
                                        <div class="font-bold text-[#005FAC]">#{{ $loop->iteration }}</div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <a href="{{ route('risiko.show', $r) }}" class="font-medium text-slate-900 hover:text-[#005FAC] hover:underline">
                                            {{ \Illuminate\Support\Str::limit($r->kejadian_risiko, 85) }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $r->rencana->count() }} rencana · {{ $r->indikatorIru->count() }} IRU</p>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-900">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full"
                                                style="background-color: {{ $klasifikasiSaatIni['hex'] }}"></span>
                                            {{ $r->besaran_risiko }}
                                        </span>
                                    </td>
                                    @for ($m = 1; $m <= 12; $m++)
                                        @php
                                            $progresBulan = $semuaProgres->where('bulan', $m);
                                            $adaApproved = $progresBulan->contains('status_verifikasi', 'approved');
                                            $adaPending = $progresBulan->contains('status_verifikasi', 'pending');
                                            $adaRejected = $progresBulan->contains('status_verifikasi', 'rejected');
                                        @endphp
                                        <td class="px-1 py-3 text-center" title="{{ $bulanSingkat[$m] }} {{ $tahunTabel }}: {{ $adaApproved ? 'Disetujui' : ($adaPending ? 'Menunggu validasi' : ($adaRejected ? 'Ditolak (perlu perbaikan)' : 'Belum diisi')) }}">
                                            @if ($adaApproved)
                                                <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                                            @elseif ($adaPending)
                                                <span class="inline-block h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                                            @elseif ($adaRejected)
                                                <span class="inline-block h-2.5 w-2.5 rounded-full bg-red-600"></span>
                                            @else
                                                <span class="text-xs text-slate-300">—</span>
                                            @endif
                                        </td>
                                    @endfor
                                    <td class="whitespace-nowrap px-3 py-3 text-right">
                                        <a class="inline-flex h-8 items-center rounded-lg border border-[#005FAC]/30 bg-white px-3 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5" href="{{ route('risiko.show', $r) }}">Buka</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <section class="rounded-2xl border border-slate-200/90 bg-white shadow-xs p-8 text-center text-sm text-slate-500">
                Belum ada kejadian risiko aktif yang ditugaskan ke Bidang {{ $bidang->nama }}.
            </section>
        @endforelse
    </div>
@endsection
