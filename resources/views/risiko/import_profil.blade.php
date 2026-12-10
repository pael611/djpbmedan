@extends('layouts.app')
@section('title', 'Impor PDF Profil dan Peta Risiko')
@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('risiko.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-[#005FAC]">
                    &larr; Kembali ke Daftar Kejadian Risiko
                </a>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#005FAC]">Impor PDF Profil &amp; Peta Risiko</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    Unggah dokumen <strong>Formulir Profil dan Peta Risiko (PDF)</strong> agar seluruh kejadian risiko,
                    besaran, residual harapan, dan IRU terbaca otomatis.
                </p>
            </div>
        </div>

        {{-- Langkah 1: Unggah Dokumen PDF --}}
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <form method="POST" action="{{ route('risiko.import-profil.preview') }}" enctype="multipart/form-data"
                class="flex flex-wrap items-end gap-4">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="dokumen_pdf" class="mb-1.5 block text-xs font-semibold text-slate-700">
                        1. Pilih Dokumen PDF Profil dan Peta Risiko (ekspor INCRIMA)
                    </label>
                    <input id="dokumen_pdf" type="file" name="dokumen_pdf" accept=".pdf,application/pdf" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                </div>
                <button type="submit"
                    class="inline-flex h-10 items-center rounded-lg bg-[#005FAC] px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#004b8a]">
                    Baca Dokumen PDF
                </button>
            </form>
        </section>

        {{-- Langkah 2: Pratinjau & Assign Bidang --}}
        @if (!empty($preview))
            @php
                $items = $preview['items'] ?? [];
                $jumlahYa = collect($items)->where('keputusan_mitigasi', true)->count();
                $jumlahTidak = collect($items)->where('keputusan_mitigasi', false)->count();
            @endphp
            <form method="POST" action="{{ route('risiko.import-profil.store') }}" class="space-y-4">
                @csrf
                <div class="rounded-2xl border border-[#005FAC]/20 bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="text-base font-bold text-[#005FAC]">2. Pratinjau Hasil Pembacaan PDF</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                @if (!empty($preview['unit_organisasi']))
                                    {{ $preview['unit_organisasi'] }} ·
                                @endif
                                Ditemukan <strong>{{ count($items) }} kejadian risiko</strong>
                                (<span class="font-semibold text-emerald-700">{{ $jumlahYa }} Ya: di-assign ke
                                    bidang</span> ·
                                <span class="text-slate-600">{{ $jumlahTidak }} Tidak: tidak di-assign</span>).
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="text-xs font-semibold text-slate-600">
                                Periode Tahun
                                <input type="number" name="tahun" min="2020" max="2100"
                                    value="{{ old('tahun', $preview['tahun']) }}" required
                                    class="ml-1.5 h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm font-bold text-slate-900 focus:border-[#005FAC] focus:outline-none">
                            </label>
                            <button type="submit"
                                class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-[#004b8a]">
                                Impor &amp; Tetapkan Tahun {{ $preview['tahun'] }}
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="w-9 px-2 py-2.5 text-center">Impor</th>
                                    <th class="w-12 px-2 py-2.5 text-center">No.</th>
                                    <th class="min-w-[210px] px-2.5 py-2.5">Kejadian &amp; Sasaran Organisasi</th>
                                    <th class="min-w-[120px] px-2.5 py-2.5">Dampak &amp; Kategori</th>
                                    <th class="whitespace-nowrap px-2.5 py-2.5 text-center">LK · LD · B (LR) · Prio</th>
                                    <th class="whitespace-nowrap px-2.5 py-2.5 text-center">Residual (LK/LD/LR)</th>
                                    <th class="min-w-[180px] px-2.5 py-2.5">IRU &amp; Batasan</th>
                                    <th class="min-w-[165px] px-2.5 py-2.5">Keputusan &amp; Assign Bidang</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($items as $i => $row)
                                    @php
                                        $mit = (bool) $row['keputusan_mitigasi'];
                                        $klas = \App\Models\Risiko::klasifikasi((int) $row['besaran_risiko']);
                                    @endphp
                                    <tr class="align-top {{ $mit ? 'bg-white' : 'bg-slate-50/70' }}">
                                        <td class="px-2 py-3 text-center">
                                            <input type="hidden" name="items[{{ $i }}][pilih]" value="0">
                                            <input type="checkbox" name="items[{{ $i }}][pilih]" value="1"
                                                checked class="h-4 w-4 accent-[#005FAC]">
                                        </td>
                                        <td class="px-2 py-3 text-center font-bold text-[#005FAC]">
                                            {{ $row['kode_risiko'] }}
                                            <input type="hidden" name="items[{{ $i }}][kode_risiko]"
                                                value="{{ $row['kode_risiko'] }}">
                                        </td>
                                        <td class="px-2.5 py-3">
                                            <div class="font-semibold text-slate-900">{{ $row['kejadian_risiko'] }}</div>
                                            <div class="mt-0.5 text-[11px] text-slate-500">{{ $row['sasaran'] }}</div>
                                            <input type="hidden" name="items[{{ $i }}][kejadian_risiko]"
                                                value="{{ $row['kejadian_risiko'] }}">
                                            <input type="hidden" name="items[{{ $i }}][penyebab]"
                                                value="{{ $row['penyebab'] ?? '' }}">
                                            <input type="hidden" name="items[{{ $i }}][sistem_pengendalian]"
                                                value="{{ $row['sistem_pengendalian'] ?? '' }}">
                                            <input type="hidden" name="items[{{ $i }}][penjelasan_lk]"
                                                value="{{ $row['penjelasan_lk'] ?? '' }}">
                                            <input type="hidden" name="items[{{ $i }}][penjelasan_ld]"
                                                value="{{ $row['penjelasan_ld'] ?? '' }}">
                                            <input type="hidden" name="items[{{ $i }}][sasaran]"
                                                value="{{ $row['sasaran'] }}">
                                        </td>
                                        <td class="px-2.5 py-3">
                                            <div class="font-medium text-slate-800">{{ $row['dampak'] ?: '-' }}</div>
                                            <div class="mt-0.5 text-[11px] text-slate-500">
                                                {{ $row['kategori_risiko'] ?? '-' }} ·
                                                {{ $row['jenis_risiko'] === 'upside' ? 'Upside' : 'Downside' }}
                                            </div>
                                            <input type="hidden" name="items[{{ $i }}][area_dampak]"
                                                value="{{ $row['area_dampak'] }}">
                                            <input type="hidden" name="items[{{ $i }}][bobot_area_dampak]"
                                                value="{{ $row['bobot_area_dampak'] }}">
                                            <input type="hidden" name="items[{{ $i }}][kategori_risiko]"
                                                value="{{ $row['kategori_risiko'] }}">
                                            <input type="hidden" name="items[{{ $i }}][jenis_risiko]"
                                                value="{{ $row['jenis_risiko'] }}">
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3 text-center">
                                            <div class="inline-flex items-center gap-1 font-bold text-slate-900">
                                                <span class="h-2 w-2 rounded-full"
                                                    style="background-color: {{ $klas['hex'] }}"></span>
                                                {{ $row['level_kemungkinan'] }}×{{ $row['level_dampak'] }} =
                                                {{ $row['besaran_risiko'] }}
                                            </div>
                                            <div class="mt-0.5 text-[11px] text-slate-500">
                                                LR {{ $row['level_risiko'] ?? '-' }} · Prio
                                                #{{ $row['prioritas_risiko'] ?? '-' }}
                                            </div>
                                            <input type="hidden" name="items[{{ $i }}][level_kemungkinan]"
                                                value="{{ $row['level_kemungkinan'] }}">
                                            <input type="hidden" name="items[{{ $i }}][level_dampak]"
                                                value="{{ $row['level_dampak'] }}">
                                            <input type="hidden" name="items[{{ $i }}][level_risiko]"
                                                value="{{ $row['level_risiko'] }}">
                                            <input type="hidden" name="items[{{ $i }}][prioritas_risiko]"
                                                value="{{ $row['prioritas_risiko'] }}">
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3 text-center text-slate-700">
                                            {{ $row['residual_lk'] ?? '-' }} / {{ $row['residual_ld'] ?? '-' }} /
                                            {{ $row['residual_lr'] ?? '-' }}
                                            <input type="hidden" name="items[{{ $i }}][residual_lk]"
                                                value="{{ $row['residual_lk'] }}">
                                            <input type="hidden" name="items[{{ $i }}][residual_ld]"
                                                value="{{ $row['residual_ld'] }}">
                                            <input type="hidden" name="items[{{ $i }}][residual_lr]"
                                                value="{{ $row['residual_lr'] }}">
                                        </td>
                                        <td class="px-2.5 py-3">
                                            @if (!empty($row['iru_nama']))
                                                <div class="font-medium text-slate-800">{{ $row['iru_nama'] }}</div>
                                                <div class="mt-0.5 text-[11px] text-slate-500">
                                                    {{ strtoupper((string) ($row['iru_polarisasi'] ?? '-')) }} ·
                                                    {{ $row['iru_batasan_raw'] }}
                                                </div>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                            <input type="hidden" name="items[{{ $i }}][iru_nama]"
                                                value="{{ $row['iru_nama'] }}">
                                            <input type="hidden" name="items[{{ $i }}][iru_satuan]"
                                                value="{{ $row['iru_satuan'] }}">
                                            <input type="hidden" name="items[{{ $i }}][iru_polarisasi]"
                                                value="{{ $row['iru_polarisasi'] }}">
                                            <input type="hidden" name="items[{{ $i }}][iru_batas_aman]"
                                                value="{{ $row['iru_batas_aman'] }}">
                                            <input type="hidden" name="items[{{ $i }}][iru_batas_atas]"
                                                value="{{ $row['iru_batas_atas'] }}">
                                            <input type="hidden" name="items[{{ $i }}][iru_batas_bawah]"
                                                value="{{ $row['iru_batas_bawah'] }}">
                                        </td>
                                        <td class="px-2.5 py-3">
                                            <input type="hidden" name="items[{{ $i }}][keputusan_mitigasi]"
                                                value="{{ $mit ? '1' : '0' }}">
                                            @if ($mit)
                                                <div class="mb-1 text-[11px] font-bold text-emerald-700">Ya: Assign ke
                                                    Bidang:</div>
                                                <select name="items[{{ $i }}][bidang_id]" required
                                                    class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                                    <option value="">-- Pilih Bidang --</option>
                                                    @foreach ($bidangList as $b)
                                                        <option value="{{ $b->id }}" @selected(old("items.{$i}.bidang_id", $row['bidang_id']) == $b->id)>
                                                            {{ $b->nama }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span
                                                    class="inline-flex rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                                    Tidak (Tidak di-assign)
                                                </span>
                                                <input type="hidden" name="items[{{ $i }}][bidang_id]"
                                                    value="">
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex items-center justify-end border-t border-slate-100 pt-4">
                        <button type="submit"
                            class="inline-flex h-10 items-center rounded-lg bg-[#005FAC] px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#004b8a]">
                            Simpan &amp; Assign Kejadian Risiko Tahun {{ $preview['tahun'] }}
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection
