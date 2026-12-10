@extends('layouts.app')
@section('title', 'Kejadian Risiko')
@section('content')
    @php
        $bulanSingkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    @endphp
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Daftar Kejadian Risiko</h1>
                <p class="mt-0.5 text-sm text-slate-500">Diurutkan otomatis dari prioritas mitigasi tertinggi.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('risiko.export-profil-pdf', array_filter(['tahun' => request('tahun', now()->year), 'bulan' => $bulan, 'bidang_id' => request('bidang_id')])) }}"
                    class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Export PDF Profil
                </a>
                @if (auth()->user()->isAdministrator())
                    <a href="{{ route('risiko.import-profil') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[#005FAC]/30 bg-[#005FAC]/5 px-3.5 text-sm font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/10">
                        Impor PDF Profil
                    </a>
                @endif
                @if (auth()->user()->isPrivileged())
                    <a href="{{ route('risiko.create', array_filter(['tahun' => request('tahun'), 'triwulan' => request('triwulan')])) }}"
                        class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                        + Tambah Manual
                    </a>
                @endif
            </div>
        </div>

        {{-- Filter --}}
        <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs px-4 py-3">
            @include('partials.filter', ['tahun' => request('tahun', now()->year)])
        </div>

        @if (!auth()->user()->isPrivileged())
            {{-- Tampilan Bidang (PIC): Prioritas | Kejadian Risiko & Sasaran | Nilai Besaran (Awal & Jan–Des) | Aksi --}}
            @forelse ($risikoPerTahun as $tahunTabel => $daftarRisikoTahun)
                @php
                    $labelAwalTabel = 'P' . substr((string) $tahunTabel, -2);
                @endphp
                <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                        <div>
                            <h2 class="text-base font-bold text-[#005FAC]">Kejadian Risiko Tahun {{ $tahunTabel }}</h2>
                            <p class="text-xs text-slate-500">Menampilkan nilai besaran risiko awal tahun
                                ({{ $labelAwalTabel }}) dan pembaruan bulanan dari Admin sepanjang {{ $tahunTabel }}.</p>
                        </div>
                        <span class="text-xs font-medium text-slate-500">{{ $daftarRisikoTahun->count() }} risiko</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold text-slate-700">
                                <tr class="border-b border-slate-200">
                                    <th rowspan="2"
                                        class="w-14 border-r border-slate-200 px-3 py-2.5 text-center align-middle">
                                        Prioritas</th>
                                    <th rowspan="2"
                                        class="min-w-[230px] border-r border-slate-200 px-3 py-2.5 align-middle">Kejadian
                                        Risiko &amp; Sasaran</th>
                                    <th colspan="13"
                                        class="border-b border-r border-slate-200 bg-[#005FAC]/5 px-2 py-2 text-center text-[#005FAC]">
                                        Nilai Besaran Risiko ({{ $tahunTabel }})
                                    </th>
                                    <th rowspan="2" class="w-16 px-3 py-2.5 text-right align-middle">Aksi</th>
                                </tr>
                                <tr class="border-b border-slate-200 text-[11px] text-slate-600">
                                    <th class="w-11 border-r border-slate-200 bg-slate-100/80 px-1.5 py-2 text-center font-bold text-slate-700"
                                        title="Nilai besaran awal tahun {{ $tahunTabel }}">{{ $labelAwalTabel }}</th>
                                    @foreach ($bulanSingkat as $noBulan => $namaSingkat)
                                        <th
                                            class="w-10 border-r border-slate-200/70 px-1 py-2 text-center {{ ($bulan ?? null) === $noBulan ? 'bg-[#005FAC]/10 font-bold text-[#005FAC]' : '' }}">
                                            {{ $namaSingkat }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($daftarRisikoTahun as $r)
                                    @php
                                        $evalTahun = $r->evaluasiBulanan->where('tahun', (int) $tahunTabel);
                                        $kunciAwal = $tahunTabel . '|' . mb_strtolower(trim($r->kejadian_risiko));
                                        $nilaiAwal =
                                            $nilaiAwalMap[$kunciAwal] ??
                                            null ??
                                            ($r->nilai_tahun_sebelumnya ?? (int) $r->besaran_risiko);
                                        $klasAwal = \App\Models\Risiko::klasifikasi((int) $nilaiAwal);
                                    @endphp
                                    <tr class="align-middle transition hover:bg-slate-50/80">
                                        <td
                                            class="border-r border-slate-100 px-3 py-3 text-center font-bold text-[#005FAC]">
                                            #{{ $loop->iteration }}</td>
                                        <td class="border-r border-slate-100 px-3 py-3">
                                            <a href="{{ route('risiko.show', array_filter(['risiko' => $r, 'tahun' => $tahunTabel, 'bulan' => $bulan])) }}"
                                                class="font-medium text-slate-900 hover:text-[#005FAC] hover:underline">
                                                {{ \Illuminate\Support\Str::limit($r->kejadian_risiko, 90) }}
                                            </a>
                                            <p class="mt-0.5 text-xs text-slate-500">
                                                {{ \Illuminate\Support\Str::limit($r->sasaran, 90) }}</p>
                                        </td>
                                        <td class="border-r border-slate-200/80 bg-slate-50/60 px-1.5 py-2.5 text-center"
                                            title="Nilai Awal Tahun {{ $tahunTabel }} ({{ $labelAwalTabel }}): {{ $nilaiAwal }} ({{ $klasAwal['label'] }})">
                                            <span
                                                class="inline-flex min-w-[26px] items-center justify-center rounded-md px-1.5 py-1 text-xs font-bold leading-none {{ $klasAwal['teks'] }}"
                                                style="background-color: {{ $klasAwal['hex'] }}">
                                                {{ $nilaiAwal }}
                                            </span>
                                        </td>
                                        @for ($m = 1; $m <= 12; $m++)
                                            @php
                                                $evalBulanM = $evalTahun->firstWhere('bulan', $m);
                                                $klasM = $evalBulanM
                                                    ? \App\Models\Risiko::klasifikasi((int) $evalBulanM->besaran_risiko)
                                                    : null;
                                            @endphp
                                            <td class="border-r border-slate-100 px-1 py-2.5 text-center {{ ($bulan ?? null) === $m ? 'bg-[#005FAC]/5' : '' }}"
                                                title="{{ $bulanSingkat[$m] }} {{ $tahunTabel }}{{ $evalBulanM ? ': Besaran ' . $evalBulanM->besaran_risiko . ' (LK ' . $evalBulanM->level_kemungkinan . ' × LD ' . $evalBulanM->level_dampak . ' · ' . $klasM['label'] . ')' : ': Belum ada pembaruan bulanan dari Admin' }}">
                                                @if ($evalBulanM && $klasM)
                                                    <span
                                                        class="inline-flex min-w-[24px] items-center justify-center rounded-md px-1.5 py-1 text-xs font-bold leading-none {{ $klasM['teks'] }}"
                                                        style="background-color: {{ $klasM['hex'] }}">
                                                        {{ $evalBulanM->besaran_risiko }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-slate-300">-</span>
                                                @endif
                                            </td>
                                        @endfor
                                        <td class="whitespace-nowrap px-3 py-3 text-right">
                                            <a class="inline-flex h-8 items-center rounded-lg border border-[#005FAC]/30 bg-white px-3 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5"
                                                href="{{ route('risiko.show', array_filter(['risiko' => $r, 'tahun' => $tahunTabel, 'bulan' => $bulan])) }}">Buka</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @empty
                <div
                    class="rounded-2xl border border-slate-200/90 bg-white p-8 text-center text-sm text-slate-500 shadow-xs">
                    Belum ada kejadian risiko yang ditugaskan untuk filter ini.
                </div>
            @endforelse
        @else
            {{-- Tampilan Admin / SKKI: Tabel Urut Prioritas Kejadian Risiko --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="w-16 px-4 py-3 text-center">Prioritas</th>
                                <th class="whitespace-nowrap px-4 py-3">Bidang &amp; Tahun</th>
                                <th class="px-4 py-3">Kejadian Risiko &amp; Sasaran</th>
                                <th class="px-4 py-3">Kategori · Area Dampak</th>
                                <th class="whitespace-nowrap px-4 py-3">Besaran</th>
                                <th class="whitespace-nowrap px-4 py-3">IRU &amp; Status</th>
                                <th class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($risiko as $r)
                                @php
                                    $evalAdm = $r->evaluasiUntukPeriode($bulan ?? null, null, (int) $r->tahun);
                                    $besaranAdm = $evalAdm ? (int) $evalAdm->besaran_risiko : (int) $r->besaran_risiko;
                                    $klasifikasi = \App\Models\Risiko::klasifikasi($besaranAdm);
                                @endphp
                                <tr class="align-top transition hover:bg-slate-50/80">
                                    <td class="px-4 py-3 text-center">
                                        <div class="font-bold text-[#005FAC]">
                                            #{{ ($risiko->firstItem() ?? 1) + $loop->index }}</div>
                                        <div class="text-xs text-slate-400">ID {{ $r->id }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <div class="font-medium text-slate-900">
                                            {{ $r->bidang?->nama ?? 'Tidak di-assign' }}</div>
                                        <div class="text-xs text-slate-500">Tahun {{ $r->tahun }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('risiko.show', $r) }}"
                                            class="font-medium text-slate-900 hover:text-[#005FAC] hover:underline">
                                            {{ \Illuminate\Support\Str::limit($r->kejadian_risiko, 90) }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ \Illuminate\Support\Str::limit($r->sasaran, 95) }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        <div class="font-medium text-slate-800">{{ $r->kategori_risiko ?? '-' }}</div>
                                        <div class="text-slate-500">
                                            {{ $r->area_dampak ?? (\App\Models\Risiko::areaDampakUntuk($r->bobot_area_dampak) ?? '-') }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-900">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full"
                                                style="background-color: {{ $klasifikasi['hex'] }}"></span>
                                            {{ $besaranAdm }}
                                            <span
                                                class="text-xs font-normal text-slate-500">({{ $klasifikasi['label'] }})</span>
                                        </span>
                                        @if ($evalAdm)
                                            <div class="mt-0.5 text-[11px] font-medium text-[#005FAC]">Nilai
                                                {{ $bulanSingkat[$evalAdm->bulan] ?? '' }} (LK
                                                {{ $evalAdm->level_kemungkinan }} · LD {{ $evalAdm->level_dampak }})</div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs">
                                        <div
                                            class="{{ $r->indikatorIru->count() > 0 ? 'text-emerald-700' : 'text-red-700' }} font-medium">
                                            {{ $r->indikatorIru->count() }} IRU
                                        </div>
                                        <div class="{{ $r->is_aktif ? 'text-slate-500' : 'text-amber-700' }}">
                                            {{ $r->is_aktif ? 'Berlaku' : 'Nonaktif' }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5"><a
                                                class="inline-flex h-8 items-center rounded-lg border border-[#005FAC]/30 bg-white px-3 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5"
                                                href="{{ route('risiko.show', $r) }}">Detail</a><a
                                                class="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                                                href="{{ route('risiko.edit', $r) }}">Ubah</a></div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada data kejadian
                                        risiko untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div>{{ $risiko->links() }}</div>
        @endif
    </div>
@endsection
