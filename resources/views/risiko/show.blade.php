@extends('layouts.app')
@section('title', 'Risiko #' . $risiko->id)
@section('content')
@php
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $statusLabel = [
        'pending' => 'Menunggu validasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];
    $richTextClass = 'rich-text-content min-w-0 break-words text-sm text-slate-800 [&_p]:mb-1.5 [&_ol]:my-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:my-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_li]:pl-0.5 [&_a]:break-all [&_a]:text-[#005FAC] [&_a]:underline [&_strong]:font-semibold [&_b]:font-semibold [&_em]:italic [&_i]:italic';
    $fieldClass = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none';
    $btnBuktiClass = 'inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50';
    $btnSetujuClass = 'inline-flex h-8 items-center rounded-lg bg-emerald-700 px-3 text-xs font-semibold text-white transition hover:bg-emerald-800';
    $btnTolakClass = 'inline-flex h-8 items-center rounded-lg border border-red-300 bg-white px-3 text-xs font-semibold text-red-700 transition hover:bg-red-50';
@endphp

<div class="space-y-5">
    {{-- Breadcrumb & Header --}}
    <div>
        <a href="{{ route('risiko.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-[#005FAC]">
            &larr; Kembali ke Daftar Kejadian Risiko
        </a>
        <div class="mt-1.5 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Risiko #{{ $risiko->id }}</h1>
                <p class="text-sm text-slate-500">{{ $risiko->bidang->nama }} · Triwulan {{ $risiko->triwulan }}/{{ $risiko->tahun }} · {{ \App\Models\Risiko::JENIS_RISIKO[$risiko->jenis_risiko] ?? $risiko->jenis_risiko }}</p>
            </div>
            @if (auth()->user()->isPrivileged())
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('risiko.edit', $risiko) }}"
                       class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                        Ubah Risiko
                    </a>
                    <form method="POST" action="{{ route('risiko.destroy', $risiko) }}"
                          onsubmit="return confirm('Hapus kejadian risiko beserta mitigasinya?')">
                        @csrf @method('DELETE')
                        <button class="inline-flex h-9 items-center rounded-lg border border-red-300 bg-white px-3.5 text-sm font-medium text-red-700 transition hover:bg-red-50">
                            Hapus
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    @unless (auth()->user()->isPrivileged())
        <p class="rounded-lg border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/80 px-4 py-2.5 text-sm text-amber-900">
            Sebagai PIC Bidang, Anda dapat melaporkan nilai aktual IRU dan perkembangan progres mitigasi bulanan beserta bukti. Jika pengajuan ditolak, gunakan tombol <strong>Perbaiki / Ajukan Ulang</strong>.
        </p>
    @endunless

    {{-- Ringkasan Risiko --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-5">
            <div class="min-w-0 lg:col-span-2">
                <div class="mb-1 text-xs font-medium text-slate-500">Kejadian Risiko</div>
                <div class="font-semibold text-slate-900">{{ $risiko->kejadian_risiko }}</div>
            </div>
            <div class="min-w-0">
                <div class="mb-1 text-xs font-medium text-slate-500">Sasaran</div>
                <div class="text-slate-700">{{ $risiko->sasaran }}</div>
            </div>
            <div class="min-w-0">
                <div class="mb-1 text-xs font-medium text-slate-500">Besaran &amp; Selera Risiko</div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-slate-600">{{ $risiko->level_kemungkinan }} × {{ $risiko->level_dampak }} =</span>
                    @include('partials.badge', ['besaran' => $risiko->besaran_risiko])
                </div>
                <div class="mt-0.5 text-xs {{ $risiko->isRisikoUtama() ? 'text-amber-700' : 'text-slate-500' }}">
                    {{ $risiko->label_selera_risiko }}
                </div>
            </div>
            <div class="min-w-0">
                <div class="mb-1 text-xs font-medium text-slate-500">Kategori &amp; Prioritas Area</div>
                <div class="font-medium text-slate-800">{{ $risiko->kategori_risiko ?? '—' }}</div>
                <div class="text-xs text-slate-500">{{ $risiko->area_dampak ?? (\App\Models\Risiko::areaDampakUntuk($risiko->bobot_area_dampak) ?? '—') }}</div>
            </div>
        </div>
    </section>

    {{-- Navigasi Tab Bagian --}}
    <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 pb-2 text-sm" role="tablist" aria-label="Bagian detail risiko">
        <button type="button" data-section-tab="all" role="tab" aria-selected="true"
            class="rounded-lg bg-[#005FAC] px-3.5 py-1.5 font-semibold text-white transition">
            Semua Bagian
        </button>
        <button type="button" data-section-tab="evaluasi" role="tab" aria-selected="false"
            class="rounded-lg px-3.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
            Evaluasi
        </button>
        <button type="button" data-section-tab="iru" role="tab" aria-selected="false"
            class="rounded-lg px-3.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
            IRU ({{ $risiko->indikatorIru->count() }})
        </button>
        <button type="button" data-section-tab="mitigasi" role="tab" aria-selected="false"
            class="rounded-lg px-3.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
            Mitigasi ({{ $risiko->rencana->count() }})
        </button>
        <button type="button" data-section-tab="led" role="tab" aria-selected="false"
            class="rounded-lg px-3.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
            Kejadian LED ({{ $risiko->kejadianLed->count() }})
        </button>
        <button type="button" data-section-tab="rekomendasi" role="tab" aria-selected="false"
            class="rounded-lg px-3.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
            Rekomendasi ({{ $risiko->rekomendasiRisiko->count() }})
        </button>
        <button type="button" data-section-tab="riwayat" role="tab" aria-selected="false"
            class="rounded-lg px-3.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
            Riwayat Historis ({{ $risiko->riwayatPerubahan->count() }})
        </button>
    </div>

    {{-- 1. Evaluasi Risiko Lanjutan (Bulanan & Triwulanan) --}}
    <section data-section-panel="evaluasi" class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-bold text-[#005FAC]">Evaluasi Risiko Lanjutan</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Evaluasi LK {{ $bulanEvaluasi ? ($daftarBulan[$bulanEvaluasi] . ' ' . $tahunEvaluasi) : ('Triwulan ' . $triwulanEvaluasi . '/' . $tahunEvaluasi) }} berdasarkan IRU dan LED terverifikasi.
                </p>
            </div>
            <form method="GET" action="{{ route('risiko.show', $risiko) }}" class="flex flex-wrap items-end gap-2.5">
                <label class="text-xs font-medium text-slate-600">
                    <span class="mb-1 block">Bulan</span>
                    <select name="bulan" onchange="this.form.submit()" class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                        <option value="">Semua Bulan</option>
                        @foreach ($daftarBulan as $nomorBulan => $namaBulan)
                            <option value="{{ $nomorBulan }}" @selected($bulanEvaluasi === $nomorBulan)>{{ $namaBulan }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-medium text-slate-600">
                    <span class="mb-1 block">Triwulan</span>
                    <select name="triwulan" onchange="this.form.submit()" class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                        @foreach ([1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'] as $nomor => $nama)
                            <option value="{{ $nomor }}" @selected($triwulanEvaluasi === $nomor)>Triwulan {{ $nama }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-medium text-slate-600">
                    <span class="mb-1 block">Tahun</span>
                    <input type="number" name="tahun" min="2020" max="2100" value="{{ $tahunEvaluasi }}"
                           onchange="this.form.submit()" class="h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                </label>
                <noscript><button class="h-9 rounded-lg border border-slate-300 px-3 text-sm">Tampilkan</button></noscript>
            </form>
        </div>

        <div class="mt-4 grid gap-3 text-sm md:grid-cols-2">
            <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                <div class="text-xs font-medium text-slate-500">Risiko Awal Tahun (P<sub>y</sub>)</div>
                <div class="mt-1 font-semibold text-slate-900">LK {{ $risiko->level_kemungkinan }} · LD {{ $risiko->level_dampak }} · Besaran {{ $risiko->besaran_risiko }} ({{ $risiko->klasifikasi['label'] }})</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                <div class="text-xs font-medium text-slate-500">Acuan LK Sebelum Evaluasi</div>
                @if ($rekomendasiSebelumnya)
                    <div class="mt-1 font-semibold text-slate-900">
                        Triwulan {{ $rekomendasiSebelumnya->triwulan }}/{{ $rekomendasiSebelumnya->tahun }} · LK {{ $levelKemungkinanSebelumnya }}{{ $rekomendasiSebelumnya->rekomendasi_besaran ? ' · Besaran ' . $rekomendasiSebelumnya->rekomendasi_besaran : '' }}
                    </div>
                @else
                    <div class="mt-1 text-slate-700">Belum ada evaluasi sebelumnya (mengacu pada LK awal tahun).</div>
                @endif
            </div>
        </div>

        @if ($adaPeringatanKemungkinan)
            <div role="alert" class="mt-4 rounded-lg border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/80 p-3.5 text-sm text-amber-950">
                <p class="font-semibold">Perlu meninjau kembali estimasi Level Kemungkinan (LK): saran LK {{ $levelKemungkinanSebelumnya }} → {{ $saranLevelKemungkinan }}.</p>
                @if ($indikatorWaspada->isNotEmpty())
                    <p class="mt-1 text-xs sm:text-sm">IRU Waspada/Awas: {{ $indikatorWaspada->pluck('nama_indikator')->join(', ') }}.</p>
                @endif
                @if ($kejadianLedTerverifikasi->isNotEmpty())
                    <p class="mt-1 text-xs sm:text-sm">Terdapat {{ $kejadianLedTerverifikasi->count() }} kejadian LED terverifikasi pada periode ini.</p>
                @endif
                @if ($levelKemungkinanSebelumnya >= 5)
                    <p class="mt-1 text-xs sm:text-sm">LK sudah pada tingkat tertinggi; tinjau ulang penyebab dan data historis.</p>
                @endif
            </div>
        @else
            <p class="mt-4 rounded-lg border border-emerald-200 border-l-4 border-l-emerald-600 bg-emerald-50/70 px-4 py-2.5 text-sm text-emerald-900">
                Tidak ada IRU Waspada/Awas atau kejadian LED terverifikasi pada periode ini.
            </p>
        @endif

        @if ($indikatorTanpaDataTerkini->isNotEmpty())
            <p class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">
                Belum ada nilai aktual terverifikasi 6 bulan terakhir untuk: {{ $indikatorTanpaDataTerkini->pluck('nama_indikator')->join(', ') }}.
            </p>
        @endif
    </section>

    {{-- 2. Indikator Risiko Utama (IRU) --}}
    <section data-section-panel="iru" class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-bold text-[#005FAC]">Indikator Risiko Utama (IRU)</h2>
                <p class="mt-0.5 text-xs text-slate-500">Ketetapan IRU diatur oleh Admin di awal tahun (dapat diubah). PIC mengisi laporan nilai aktual bulanan beserta bukti.</p>
            </div>
            @if (in_array($risiko->kejadian_risiko, \App\Models\Risiko::DAFTAR_KEJADIAN_RISIKO, true))
                <a href="{{ route('risiko.manual-iru-pdf', ['kejadian_risiko' => $risiko->kejadian_risiko, 'tahun' => $tahunEvaluasi, 'bidang_id' => $risiko->bidang_id]) }}"
                   class="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    Cetak PDF Manual IRU
                </a>
            @endif
        </div>

        @if (auth()->user()->isAdministrator())
        <details class="mt-4">
            <summary class="inline-flex cursor-pointer items-center text-sm font-semibold text-[#005FAC] hover:underline">+ Tambah Indikator IRU</summary>
            <form method="POST" action="{{ route('indikator-iru.store', $risiko) }}" data-iru-form
                  class="mt-3 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm md:grid-cols-3">
                @csrf
                <label class="block text-xs font-medium text-slate-600">Nama indikator
                    <input name="nama_indikator" required maxlength="150" value="{{ old('nama_indikator') }}" class="{{ $fieldClass }}">
                </label>
                <label class="block text-xs font-medium text-slate-600">Satuan
                    <input name="satuan" required maxlength="50" value="{{ old('satuan') }}" class="{{ $fieldClass }}">
                </label>
                <label class="block text-xs font-medium text-slate-600">Jenis konsolidasi periode
                    <select name="jenis_konsolidasi" class="{{ $fieldClass }}">
                        @foreach (\App\Models\IndikatorRisiko::JENIS_KONSOLIDASI as $kodeKonsolidasi => $labelKonsolidasi)
                            <option value="{{ $kodeKonsolidasi }}" @selected(old('jenis_konsolidasi', 'tidak_ada') === $kodeKonsolidasi)>{{ $labelKonsolidasi }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-medium text-slate-600 md:col-span-3">Jenis Polarisasi IRU
                    <select name="polarisasi" required data-polarisasi-select class="{{ $fieldClass }}">
                        <option value="minimize" @selected(old('polarisasi', 'minimize') === 'minimize')>Minimize — Batas Aman &amp; Batas Atas</option>
                        <option value="maximize" @selected(old('polarisasi') === 'maximize')>Maximize — Batas Aman &amp; Batas Bawah</option>
                        <option value="stabilize" @selected(old('polarisasi') === 'stabilize')>Stabilize — Batas Aman (A &amp; B), Batas Atas &amp; Batas Bawah</option>
                    </select>
                    <span data-polarisasi-hint class="mt-1 block text-xs font-normal text-slate-500"></span>
                </label>
                <label data-iru-field="minimize,maximize" class="block text-xs font-medium text-slate-600">BM · Batas Aman
                    <input type="number" step="any" name="batas_aman" value="{{ old('batas_aman') }}" class="{{ $fieldClass }}">
                </label>
                <label data-iru-field="stabilize" class="block text-xs font-medium text-slate-600">BM atas · Batas Aman (A)
                    <input type="number" step="any" name="batas_aman_atas" value="{{ old('batas_aman_atas') }}" class="{{ $fieldClass }}">
                </label>
                <label data-iru-field="stabilize" class="block text-xs font-medium text-slate-600">BM bawah · Batas Aman (B)
                    <input type="number" step="any" name="batas_aman_bawah" value="{{ old('batas_aman_bawah') }}" class="{{ $fieldClass }}">
                </label>
                <label data-iru-field="minimize,stabilize" class="block text-xs font-medium text-slate-600">BA · Batas Atas
                    <input type="number" step="any" name="batas_atas" value="{{ old('batas_atas') }}" class="{{ $fieldClass }}">
                </label>
                <label data-iru-field="maximize,stabilize" class="block text-xs font-medium text-slate-600">BB · Batas Bawah
                    <input type="number" step="any" name="batas_bawah" value="{{ old('batas_bawah') }}" class="{{ $fieldClass }}">
                </label>
                <label class="block text-xs font-medium text-slate-600">Periode pemantauan
                    <select name="periode_pemantauan" required class="{{ $fieldClass }}">
                        <option value="bulanan" @selected(old('periode_pemantauan', 'bulanan') === 'bulanan')>Bulanan</option>
                        <option value="triwulanan" @selected(old('periode_pemantauan') === 'triwulanan')>Triwulanan</option>
                        <option value="semesteran" @selected(old('periode_pemantauan') === 'semesteran')>Semesteran</option>
                    </select>
                </label>
                <label class="block text-xs font-medium text-slate-600">Penanggung jawab
                    <input name="penanggung_jawab" maxlength="150" value="{{ old('penanggung_jawab') }}" class="{{ $fieldClass }}">
                </label>
                <label class="block text-xs font-medium text-slate-600">Penyedia data
                    <input name="penyedia_data" maxlength="150" value="{{ old('penyedia_data') }}" class="{{ $fieldClass }}">
                </label>
                <label class="block text-xs font-medium text-slate-600 md:col-span-3">Formula
                    <textarea name="formula" rows="2" class="{{ $fieldClass }}">{{ old('formula') }}</textarea>
                </label>
                <label class="block text-xs font-medium text-slate-600 md:col-span-3">Definisi
                    <textarea name="definisi" rows="2" class="{{ $fieldClass }}">{{ old('definisi') }}</textarea>
                </label>
                <label class="block text-xs font-medium text-slate-600 md:col-span-3">Sumber data
                    <textarea name="sumber_data" rows="2" class="{{ $fieldClass }}">{{ old('sumber_data') }}</textarea>
                </label>
                <div class="md:col-span-3">
                    <button class="rounded-lg bg-[#005FAC] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan Indikator</button>
                </div>
            </form>
        </details>
        @else
            <p class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs text-slate-600">
                Penetapan dan perubahan ketetapan IRU dilakukan oleh Admin. Silakan isi laporan nilai aktual bulanan disertai bukti pendukung.
            </p>
        @endif

        <div class="mt-4 space-y-4">
            @forelse ($risiko->indikatorIru as $indikator)
                @php
                    $pengukuranTerbaru = $indikator->pemantauanIru->where('status_verifikasi', 'approved')->first();
                    $statusIru = $pengukuranTerbaru ? $indikator->statusUntuk((float) $pengukuranTerbaru->nilai_aktual) : null;
                @endphp
                <article class="rounded-lg border border-slate-200 p-4 text-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-900">{{ $indikator->nama_indikator }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ ucfirst($indikator->polarisasi) }} · {{ ucfirst($indikator->periode_pemantauan) }} · Satuan: {{ $indikator->satuan }}
                                @if ($statusIru)
                                    · Status: <strong @class([
                                        'text-emerald-700' => $statusIru === 'Aman',
                                        'text-amber-700' => $statusIru === 'Waspada',
                                        'text-red-700' => $statusIru === 'Awas',
                                    ])>{{ $statusIru }}</strong>
                                @else
                                    · Belum ada data terverifikasi 6 bulan terakhir
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <a href="{{ route('indikator-iru.manual-pdf', ['indikatorRisiko' => $indikator, 'tahun' => $tahunEvaluasi]) }}"
                               class="font-semibold text-[#005FAC] hover:underline">Cetak PDF</a>
                            @if (auth()->user()->isAdministrator())
                                <form method="POST" action="{{ route('indikator-iru.destroy', $indikator) }}"
                                      onsubmit="return confirm('Hapus indikator IRU ini?')">
                                    @csrf @method('DELETE')
                                    <button class="font-medium text-red-700 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if ($indikator->definisi)
                        <p class="mt-2 text-slate-700">{{ $indikator->definisi }}</p>
                    @endif
                    <p class="mt-1.5 text-xs text-slate-600">
                        BM: {{ $indikator->polarisasi === 'stabilize' ? $indikator->batas_aman_bawah . '–' . $indikator->batas_aman_atas : $indikator->batas_aman }}
                        · BA: {{ $indikator->batas_atas ?? '—' }}
                        · BB: {{ $indikator->batas_bawah ?? '—' }}
                        · PJ: {{ $indikator->penanggung_jawab ?: '—' }}
                    </p>

                    @if (auth()->user()->isAdministrator())
                    <div class="mt-3 border-t border-slate-100 pt-2.5">
                        <details>
                            <summary class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">Ubah ketetapan indikator</summary>
                            <form method="POST" action="{{ route('indikator-iru.update', $indikator) }}" data-iru-form
                                  class="mt-2 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm md:grid-cols-3">
                                @csrf @method('PUT')
                                <label class="block text-xs font-medium text-slate-600">Nama indikator<input name="nama_indikator" required maxlength="150" value="{{ $indikator->nama_indikator }}" class="{{ $fieldClass }}"></label>
                                <label class="block text-xs font-medium text-slate-600">Satuan<input name="satuan" required maxlength="50" value="{{ $indikator->satuan }}" class="{{ $fieldClass }}"></label>
                                <label class="block text-xs font-medium text-slate-600">Jenis konsolidasi periode
                                    <select name="jenis_konsolidasi" class="{{ $fieldClass }}">
                                        @foreach (\App\Models\IndikatorRisiko::JENIS_KONSOLIDASI as $kodeKonsolidasi => $labelKonsolidasi)
                                            <option value="{{ $kodeKonsolidasi }}" @selected(($indikator->jenis_konsolidasi ?? 'tidak_ada') === $kodeKonsolidasi)>{{ $labelKonsolidasi }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600 md:col-span-3">Jenis Polarisasi IRU
                                    <select name="polarisasi" required data-polarisasi-select class="{{ $fieldClass }}">
                                        <option value="minimize" @selected($indikator->polarisasi === 'minimize')>Minimize — Batas Aman &amp; Batas Atas</option>
                                        <option value="maximize" @selected($indikator->polarisasi === 'maximize')>Maximize — Batas Aman &amp; Batas Bawah</option>
                                        <option value="stabilize" @selected($indikator->polarisasi === 'stabilize')>Stabilize — Batas Aman (A &amp; B), Batas Atas &amp; Batas Bawah</option>
                                    </select>
                                    <span data-polarisasi-hint class="mt-1 block text-xs font-normal text-slate-500"></span>
                                </label>
                                <label data-iru-field="minimize,maximize" class="block text-xs font-medium text-slate-600">BM · Batas Aman<input type="number" step="any" name="batas_aman" value="{{ $indikator->batas_aman }}" class="{{ $fieldClass }}"></label>
                                <label data-iru-field="stabilize" class="block text-xs font-medium text-slate-600">BM atas · Batas Aman (A)<input type="number" step="any" name="batas_aman_atas" value="{{ $indikator->batas_aman_atas }}" class="{{ $fieldClass }}"></label>
                                <label data-iru-field="stabilize" class="block text-xs font-medium text-slate-600">BM bawah · Batas Aman (B)<input type="number" step="any" name="batas_aman_bawah" value="{{ $indikator->batas_aman_bawah }}" class="{{ $fieldClass }}"></label>
                                <label data-iru-field="minimize,stabilize" class="block text-xs font-medium text-slate-600">BA · Batas Atas<input type="number" step="any" name="batas_atas" value="{{ $indikator->batas_atas }}" class="{{ $fieldClass }}"></label>
                                <label data-iru-field="maximize,stabilize" class="block text-xs font-medium text-slate-600">BB · Batas Bawah<input type="number" step="any" name="batas_bawah" value="{{ $indikator->batas_bawah }}" class="{{ $fieldClass }}"></label>
                                <label class="block text-xs font-medium text-slate-600">Periode pemantauan
                                    <select name="periode_pemantauan" required class="{{ $fieldClass }}">
                                        @foreach (['bulanan' => 'Bulanan', 'triwulanan' => 'Triwulanan', 'semesteran' => 'Semesteran'] as $value => $label)
                                            <option value="{{ $value }}" @selected($indikator->periode_pemantauan === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600">Penanggung jawab<input name="penanggung_jawab" maxlength="150" value="{{ $indikator->penanggung_jawab }}" class="{{ $fieldClass }}"></label>
                                <label class="block text-xs font-medium text-slate-600">Penyedia data<input name="penyedia_data" maxlength="150" value="{{ $indikator->penyedia_data }}" class="{{ $fieldClass }}"></label>
                                <label class="block text-xs font-medium text-slate-600 md:col-span-3">Formula<textarea name="formula" rows="2" class="{{ $fieldClass }}">{{ $indikator->formula }}</textarea></label>
                                <label class="block text-xs font-medium text-slate-600 md:col-span-3">Definisi<textarea name="definisi" rows="2" class="{{ $fieldClass }}">{{ $indikator->definisi }}</textarea></label>
                                <label class="block text-xs font-medium text-slate-600 md:col-span-3">Sumber data<textarea name="sumber_data" rows="2" class="{{ $fieldClass }}">{{ $indikator->sumber_data }}</textarea></label>
                                <div class="md:col-span-3">
                                    <button class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan Perubahan</button>
                                </div>
                            </form>
                        </details>
                    </div>
                    @endif

                    @if ($indikator->pemantauanIru->isNotEmpty())
                        <div class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                            <div class="text-xs font-semibold text-slate-500">Laporan Nilai Aktual (6 Bulan Terakhir)</div>
                            @foreach ($indikator->pemantauanIru as $pengukuran)
                                @php($statusPengukuran = $indikator->statusUntuk((float) $pengukuran->nilai_aktual))
                                <div class="rounded-lg border {{ $pengukuran->status_verifikasi === 'rejected' ? 'border-red-200 bg-red-50/40' : 'border-slate-200 bg-slate-50/70' }} p-3 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-900">
                                            {{ $pengukuran->tanggal_pengukuran->format('d/m/Y') }} — {{ $pengukuran->nilai_aktual }} ({{ $statusPengukuran }})
                                            <span @class([
                                                'ml-1 font-normal',
                                                'text-emerald-700' => $pengukuran->status_verifikasi === 'approved',
                                                'text-amber-700' => $pengukuran->status_verifikasi === 'pending',
                                                'text-red-700' => $pengukuran->status_verifikasi === 'rejected',
                                            ])>· {{ $statusLabel[$pengukuran->status_verifikasi] ?? $pengukuran->status_verifikasi }}</span>
                                        </span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($pengukuran->bukti_path)
                                                <a class="{{ $btnBuktiClass }}" href="{{ route('pemantauan-iru.evidence', $pengukuran) }}">Lihat Bukti</a>
                                            @endif
                                            @if (auth()->user()->isPrivileged() && $pengukuran->status_verifikasi === 'pending')
                                                <form method="POST" action="{{ route('pemantauan-iru.verify', $pengukuran) }}">
                                                    @csrf
                                                    <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">Setuju</button>
                                                </form>
                                                <button type="button" data-reject-trigger
                                                    data-reject-action="{{ route('pemantauan-iru.verify', $pengukuran) }}"
                                                    data-reject-field="catatan_verifikasi"
                                                    data-reject-title="Tolak Laporan Aktual IRU"
                                                    class="{{ $btnTolakClass }}">Tolak</button>
                                            @endif
                                            @if (auth()->user()->isPrivileged())
                                                <form method="POST" action="{{ route('pemantauan-iru.destroy', $pengukuran) }}"
                                                      onsubmit="return confirm('Hapus nilai aktual ini?')">
                                                    @csrf @method('DELETE')
                                                    <button class="font-medium text-red-700 hover:underline">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($pengukuran->jenis_pegawai_perbaikan || $pengukuran->jumlah_pegawai_perbaikan)
                                        <p class="mt-1 text-slate-600">Perbaikan: {{ $pengukuran->jenis_pegawai_perbaikan ?: '—' }} ({{ $pengukuran->jumlah_pegawai_perbaikan ?? '—' }} pegawai)</p>
                                    @endif
                                    @if ($pengukuran->catatan_evaluasi)
                                        <p class="mt-1 text-slate-600">Evaluasi: {{ $pengukuran->catatan_evaluasi }}</p>
                                    @endif
                                    @if ($pengukuran->catatan_verifikasi)
                                        <p class="mt-1.5 font-medium text-red-700">Alasan penolakan: {{ $pengukuran->catatan_verifikasi }}</p>
                                    @endif

                                    @if ($pengukuran->status_verifikasi === 'rejected')
                                        <details class="mt-2.5 border-t border-red-200/70 pt-2">
                                            <summary class="inline-flex cursor-pointer items-center rounded-lg bg-[#005FAC] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                                                Perbaiki / Ajukan Ulang
                                            </summary>
                                            <form method="POST" action="{{ route('pemantauan-iru.resubmit', $pengukuran) }}" enctype="multipart/form-data" class="mt-2.5 grid gap-2 md:grid-cols-4">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="tahun" value="{{ $pengukuran->tanggal_pengukuran->year }}">
                                                <label class="block">Tanggal<input type="date" name="tanggal_pengukuran" value="{{ $pengukuran->tanggal_pengukuran->toDateString() }}" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                <label class="block">Nilai aktual<input type="number" step="any" name="nilai_aktual" value="{{ $pengukuran->nilai_aktual }}" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                <label class="block">Jenis pegawai<input name="jenis_pegawai_perbaikan" maxlength="150" value="{{ $pengukuran->jenis_pegawai_perbaikan }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                <label class="block">Jumlah pegawai<input type="number" name="jumlah_pegawai_perbaikan" min="1" max="65535" value="{{ $pengukuran->jumlah_pegawai_perbaikan }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                <label class="block md:col-span-2">Catatan<textarea name="catatan" rows="1" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">{{ $pengukuran->catatan }}</textarea></label>
                                                <label class="block md:col-span-2">Evaluasi perbaikan<textarea name="catatan_evaluasi" rows="1" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">{{ $pengukuran->catatan_evaluasi }}</textarea></label>
                                                <label class="block md:col-span-4">Bukti perbaikan (opsional jika tetap memakai bukti lama)<input type="file" name="bukti_iru" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                <div class="md:col-span-4"><button class="rounded-lg bg-[#005FAC] px-3.5 py-1.5 font-semibold text-white hover:bg-[#004b8a]">Kirim Pengajuan Ulang</button></div>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <details class="mt-3">
                        <summary class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">+ Catat Nilai Aktual Bulanan</summary>
                        <form method="POST" action="{{ route('pemantauan-iru.store', $indikator) }}" enctype="multipart/form-data" class="mt-2 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm md:grid-cols-4">
                            @csrf
                            <input type="hidden" name="tahun" value="{{ $tahunEvaluasi }}">
                            <label class="block text-xs font-medium text-slate-600">Bulan laporan
                                <select name="bulan" class="{{ $fieldClass }}">
                                    @foreach ($daftarBulan as $n => $nama)
                                        <option value="{{ $n }}" @selected(($bulanEvaluasi ?? now()->month) == $n)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-xs font-medium text-slate-600">Tanggal pengukuran<input type="date" name="tanggal_pengukuran" max="{{ now()->toDateString() }}" required class="{{ $fieldClass }}"></label>
                            <label class="block text-xs font-medium text-slate-600">Nilai aktual<input type="number" step="any" name="nilai_aktual" required class="{{ $fieldClass }}"></label>
                            <label class="block text-xs font-medium text-slate-600">Jumlah pegawai<input type="number" name="jumlah_pegawai_perbaikan" min="1" max="65535" class="{{ $fieldClass }}"></label>
                            <label class="block text-xs font-medium text-slate-600 md:col-span-2">Jenis pegawai perbaikan<input name="jenis_pegawai_perbaikan" maxlength="150" placeholder="Opsional" class="{{ $fieldClass }}"></label>
                            <label class="block text-xs font-medium text-slate-600 md:col-span-2">Catatan<textarea name="catatan" rows="2" class="{{ $fieldClass }}"></textarea></label>
                            <label class="block text-xs font-medium text-slate-600 md:col-span-4">Evaluasi setelah perbaikan<textarea name="catatan_evaluasi" rows="2" class="{{ $fieldClass }}"></textarea></label>
                            <label class="block text-xs font-medium text-slate-600 md:col-span-4">Bukti pendukung {{ auth()->user()->isAdministrator() ? '(opsional)' : '(wajib)' }}<input type="file" name="bukti_iru" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" @required(! auth()->user()->isAdministrator()) class="{{ $fieldClass }}"></label>
                            <div class="md:col-span-4"><button class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan Nilai</button></div>
                        </form>
                    </details>
                </article>
            @empty
                <p class="text-sm text-slate-500">Belum ada indikator IRU untuk risiko ini.</p>
            @endforelse
        </div>
    </section>

    {{-- 3. Rencana & Progres Mitigasi (Perbulanan + Perbaiki/Ajukan Ulang) --}}
    <section data-section-panel="mitigasi" class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-bold text-[#005FAC]">Rencana &amp; Progres Mitigasi Bulanan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Catat perkembangan progres mitigasi setiap bulan beserta bukti pendukung.</p>
        </div>

        {{-- Form Tambah Rencana Mitigasi --}}
        <form method="POST" action="{{ route('rencana.store', $risiko) }}" enctype="multipart/form-data"
              data-quill-form class="mt-4 space-y-3 rounded-lg border border-slate-200 bg-slate-50/80 p-4 text-sm">
            @csrf
            <div class="min-w-0">
                <p class="mb-1.5 text-xs font-semibold text-slate-700">Tambah Rencana Mitigasi Baru</p>
                <div class="overflow-hidden rounded-lg bg-white">
                    <div id="rencana-store-editor" data-quill-editor data-quill-name="deskripsi_rencana"
                         data-quill-label="Deskripsi rencana mitigasi" data-quill-placeholder="Tuliskan rencana mitigasi…"
                         class="min-h-[92px] [&_.ql-editor]:min-h-[92px]"></div>
                </div>
                <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">Deskripsi rencana mitigasi wajib diisi.</p>
            </div>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <label class="min-w-0 flex-1 text-xs font-medium text-slate-600">
                    Bukti pendukung (opsional)
                    <input type="file" name="bukti_mitigasi" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                </label>
                <button type="submit" class="rounded-lg bg-[#005FAC] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                    Tambah Rencana
                </button>
            </div>
        </form>

        {{-- Tambah Beberapa Rencana Mitigasi Sekaligus (per nomor rencana) --}}
        <details class="mt-3">
            <summary class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">+ Tambah Beberapa Rencana Mitigasi Sekaligus (Input Jumlah)</summary>
            <form method="POST" action="{{ route('rencana.store', $risiko) }}" id="form-multi-rencana"
                  class="mt-2.5 space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm">
                @csrf
                <div class="flex flex-wrap items-center gap-3">
                    <label for="jumlah-rencana-input" class="text-xs font-medium text-slate-700">Jumlah Rencana Mitigasi</label>
                    <input id="jumlah-rencana-input" type="number" min="1" max="15" value="2"
                           class="h-8 w-20 rounded-lg border border-slate-300 bg-white px-2 text-center text-sm text-slate-800">
                    <span class="text-xs text-slate-500">Tiap nomor rencana akan memiliki kolom progres &amp; lampiran bukti masing-masing.</span>
                </div>
                <div id="multi-rencana-container" class="space-y-2.5"></div>
                <div>
                    <button type="submit" class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                        Simpan Semua Rencana
                    </button>
                </div>
            </form>
        </details>

        {{-- Daftar Rencana Mitigasi --}}
        <div class="mt-5 space-y-4">
            @forelse ($risiko->rencana as $rencana)
                <article class="rounded-xl border {{ $rencana->status_verifikasi === 'rejected' ? 'border-red-200 bg-red-50/20' : 'border-slate-200' }} p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 text-sm">
                        <div class="font-semibold text-slate-900">
                            Rencana #{{ $rencana->nomor_rencana ?? $loop->iteration }}
                            <span @class([
                                'font-normal',
                                'text-emerald-700' => $rencana->status_verifikasi === 'approved',
                                'text-amber-700' => $rencana->status_verifikasi === 'pending',
                                'text-red-700' => $rencana->status_verifikasi === 'rejected',
                            ])>· {{ $statusLabel[$rencana->status_verifikasi] ?? 'Belum divalidasi' }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @if ($rencana->bukti_path)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('rencana.evidence', $rencana) }}">Lihat Bukti</a>
                            @endif
                            @if (auth()->user()->isPrivileged() && $rencana->status_verifikasi === 'pending')
                                <form method="POST" action="{{ route('rencana.verify', $rencana) }}">
                                    @csrf
                                    <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">Setuju</button>
                                </form>
                                <button type="button" data-reject-trigger
                                    data-reject-action="{{ route('rencana.verify', $rencana) }}"
                                    data-reject-field="catatan_verifikasi"
                                    data-reject-title="Tolak Rencana Mitigasi"
                                    class="{{ $btnTolakClass }}">Tolak</button>
                            @endif
                            <form method="POST" action="{{ route('rencana.destroy', $rencana) }}" onsubmit="return confirm('Hapus rencana ini?')">
                                @csrf @method('DELETE')
                                <button class="font-medium text-red-700 hover:underline">{{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}</button>
                            </form>
                        </div>
                    </div>

                    <div class="mt-3 {{ $richTextClass }}">
                        {!! $rencana->deskripsi_rencana !!}
                    </div>

                    @if ($rencana->catatan_verifikasi)
                        <p class="mt-2 text-xs font-medium text-red-700">Alasan penolakan: {{ $rencana->catatan_verifikasi }}</p>
                    @endif

                    @if ($rencana->status_verifikasi === 'rejected')
                        <details class="mt-3 border-t border-red-200/70 pt-2.5">
                            <summary class="inline-flex cursor-pointer items-center rounded-lg bg-[#005FAC] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                                Perbaiki / Ajukan Ulang
                            </summary>
                            <form method="POST" action="{{ route('rencana.resubmit', $rencana) }}" enctype="multipart/form-data"
                                  data-quill-form class="mt-3 space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm">
                                @csrf @method('PUT')
                                <div class="min-w-0">
                                    <div class="overflow-hidden rounded-lg bg-white">
                                        <div data-quill-editor data-quill-name="deskripsi_rencana"
                                             data-quill-label="Perbaikan rencana mitigasi"
                                             data-quill-initial="{{ base64_encode($rencana->deskripsi_rencana) }}"
                                             data-quill-placeholder="Perbaiki deskripsi rencana mitigasi…"
                                             class="min-h-[88px] [&_.ql-editor]:min-h-[88px]"></div>
                                    </div>
                                    <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">Deskripsi rencana mitigasi wajib diisi.</p>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <input type="file" name="bukti_mitigasi" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                           class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                                    <button type="submit" class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#004b8a]">
                                        Kirim Pengajuan Ulang
                                    </button>
                                </div>
                            </form>
                        </details>
                    @else
                        <details class="mt-3 border-t border-slate-100 pt-2.5">
                            <summary class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">{{ auth()->user()->isPrivileged() ? 'Ubah rencana' : 'Ajukan perubahan rencana' }}</summary>
                            <form method="POST" action="{{ route('rencana.update', $rencana) }}" enctype="multipart/form-data"
                                  data-quill-form class="mt-3 space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm">
                                @csrf @method('PUT')
                                <div class="min-w-0">
                                    <div class="overflow-hidden rounded-lg bg-white">
                                        <div data-quill-editor data-quill-name="deskripsi_rencana"
                                             data-quill-label="Deskripsi rencana mitigasi"
                                             data-quill-initial="{{ base64_encode($rencana->deskripsi_rencana) }}"
                                             data-quill-placeholder="Tuliskan rencana mitigasi…"
                                             class="min-h-[88px] [&_.ql-editor]:min-h-[88px]"></div>
                                    </div>
                                    <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">Deskripsi rencana mitigasi wajib diisi.</p>
                                </div>
                                <div class="flex flex-wrap items-end justify-between gap-3">
                                    <label class="min-w-0 flex-1 text-xs font-medium text-slate-600">
                                        Bukti pendukung (opsional)
                                        <input type="file" name="bukti_mitigasi" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                               class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                                    </label>
                                    <button type="submit" class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#004b8a]">
                                        {{ auth()->user()->isPrivileged() ? 'Simpan' : 'Ajukan Ubah' }}
                                    </button>
                                </div>
                            </form>
                        </details>
                    @endif

                    {{-- Daftar Progres Mitigasi Bulanan --}}
                    <div class="mt-4 border-t border-slate-200 pt-4">
                        <div class="mb-2 text-xs font-semibold text-slate-500">Progres Mitigasi Bulanan</div>
                        <div class="space-y-3">
                            @forelse ($rencana->progres as $p)
                                <div class="rounded-lg border {{ $p->status_verifikasi === 'rejected' ? 'border-red-200 bg-red-50/40' : 'border-slate-200 bg-slate-50/70' }} p-3.5 text-sm">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="font-medium text-slate-900">
                                            {{ $bulan[$p->bulan] }} {{ $p->tahun }}
                                            <span @class([
                                                'font-normal',
                                                'text-emerald-700' => $p->status_verifikasi === 'approved',
                                                'text-amber-700' => $p->status_verifikasi === 'pending',
                                                'text-red-700' => $p->status_verifikasi === 'rejected',
                                            ])>· {{ $statusLabel[$p->status_verifikasi] ?? 'Belum divalidasi' }}</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            @if ($p->bukti_path || $p->file_bukti)
                                                <a class="{{ $btnBuktiClass }}" href="{{ route('progres.evidence', $p) }}">Lihat Bukti</a>
                                            @endif
                                            @if (auth()->user()->isPrivileged() && $p->status_verifikasi === 'pending')
                                                <form method="POST" action="{{ route('progres.verify', $p) }}">
                                                    @csrf
                                                    <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">Setuju</button>
                                                </form>
                                                <button type="button" data-reject-trigger
                                                    data-reject-action="{{ route('progres.verify', $p) }}"
                                                    data-reject-field="catatan_verifikasi"
                                                    data-reject-title="Tolak Progres Mitigasi"
                                                    class="{{ $btnTolakClass }}">Tolak</button>
                                            @endif
                                            <form method="POST" action="{{ route('progres.destroy', $p) }}" onsubmit="return confirm('Hapus progres ini?')">
                                                @csrf @method('DELETE')
                                                <button class="font-medium text-red-700 hover:underline">{{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}</button>
                                            </form>
                                        </div>
                                    </div>

                                    <div class="mt-2 {{ $richTextClass }}">
                                        {!! $p->deskripsi_progres !!}
                                    </div>

                                    @if ($p->catatan_verifikasi)
                                        <p class="mt-1.5 text-xs font-medium text-red-700">Alasan penolakan: {{ $p->catatan_verifikasi }}</p>
                                    @endif

                                    @if ($p->status_verifikasi === 'rejected')
                                        <details class="mt-3 border-t border-red-200/70 pt-2.5">
                                            <summary class="inline-flex cursor-pointer items-center rounded-lg bg-[#005FAC] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                                                Perbaiki / Ajukan Ulang
                                            </summary>
                                            <form method="POST" action="{{ route('progres.resubmit', $p) }}" enctype="multipart/form-data"
                                                  data-quill-form class="mt-2.5 grid gap-3 rounded-lg border border-slate-200 bg-white p-3.5 text-sm md:grid-cols-2">
                                                @csrf @method('PUT')
                                                <label class="block text-xs font-medium text-slate-600">Bulan
                                                    <select name="bulan" required class="{{ $fieldClass }}">
                                                        @foreach ($daftarBulan as $n => $nama)
                                                            <option value="{{ $n }}" @selected((int) $p->bulan === $n)>{{ $nama }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <label class="block text-xs font-medium text-slate-600">Tahun<input type="number" name="tahun" min="2020" max="2100" value="{{ $p->tahun }}" required class="{{ $fieldClass }}"></label>
                                                <div class="min-w-0 md:col-span-2">
                                                    <p class="mb-1 text-xs font-medium text-slate-600">Perbaikan deskripsi progres</p>
                                                    <div class="overflow-hidden rounded-lg bg-white">
                                                        <div data-quill-editor data-quill-name="deskripsi_progres"
                                                             data-quill-label="Perbaikan deskripsi progres mitigasi"
                                                             data-quill-initial="{{ base64_encode($p->deskripsi_progres) }}"
                                                             data-quill-placeholder="Perbaiki deskripsi progres…"
                                                             class="min-h-[88px] [&_.ql-editor]:min-h-[88px]"></div>
                                                    </div>
                                                    <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">Deskripsi progres wajib diisi.</p>
                                                </div>
                                                <label class="block text-xs font-medium text-slate-600 md:col-span-2">Bukti perbaikan (opsional jika tetap memakai bukti lama)
                                                    <input type="file" name="bukti_mitigasi" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="{{ $fieldClass }}">
                                                </label>
                                                <div class="md:col-span-2">
                                                    <button type="submit" class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#004b8a]">Kirim Pengajuan Ulang</button>
                                                </div>
                                            </form>
                                        </details>
                                    @else
                                        <details class="mt-3 border-t border-slate-200 pt-2.5">
                                            <summary class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">{{ auth()->user()->isPrivileged() ? 'Ubah progres' : 'Ajukan ubah progres' }}</summary>
                                            <form method="POST" action="{{ route('progres.update', $p) }}" enctype="multipart/form-data"
                                                  data-quill-form class="mt-2.5 grid gap-3 rounded-lg border border-slate-200 bg-white p-3.5 text-sm md:grid-cols-2">
                                                @csrf @method('PUT')
                                                <label class="block text-xs font-medium text-slate-600">Bulan
                                                    <select name="bulan" required class="{{ $fieldClass }}">
                                                        @foreach ($daftarBulan as $n => $nama)
                                                            <option value="{{ $n }}" @selected((int) $p->bulan === $n)>{{ $nama }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <label class="block text-xs font-medium text-slate-600">Tahun<input type="number" name="tahun" min="2020" max="2100" value="{{ $p->tahun }}" required class="{{ $fieldClass }}"></label>
                                                <div class="min-w-0 md:col-span-2">
                                                    <p class="mb-1 text-xs font-medium text-slate-600">Deskripsi progres</p>
                                                    <div class="overflow-hidden rounded-lg bg-white">
                                                        <div data-quill-editor data-quill-name="deskripsi_progres"
                                                             data-quill-label="Deskripsi progres mitigasi"
                                                             data-quill-initial="{{ base64_encode($p->deskripsi_progres) }}"
                                                             data-quill-placeholder="Tuliskan progres mitigasi…"
                                                             class="min-h-[88px] [&_.ql-editor]:min-h-[88px]"></div>
                                                    </div>
                                                    <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">Deskripsi progres wajib diisi.</p>
                                                </div>
                                                <input type="file" name="bukti_mitigasi" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                                       @required(! auth()->user()->isPrivileged()) class="md:col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                                <div class="md:col-span-2">
                                                    <button type="submit" class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#004b8a]">Simpan</button>
                                                </div>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">Belum ada progres tercatat.</p>
                            @endforelse
                        </div>

                        {{-- Form Tambah Progres Bulanan --}}
                        <details class="mt-3">
                            <summary class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">+ Tambah Progres Bulanan</summary>
                            <form method="POST" action="{{ route('progres.store', $rencana) }}" enctype="multipart/form-data"
                                  data-quill-form class="mt-2.5 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm md:grid-cols-4">
                                @csrf
                                <select name="bulan" class="h-9 rounded-lg border border-slate-300 bg-white px-2.5" required>
                                    @foreach ($daftarBulan as $n => $nama)
                                        <option value="{{ $n }}" @selected(($bulanEvaluasi ?? now()->month) == $n)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                                <input type="number" name="tahun" value="{{ $tahunEvaluasi }}" class="h-9 rounded-lg border border-slate-300 bg-white px-2.5" required>
                                <input type="file" name="bukti_mitigasi" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                       class="md:col-span-2 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                                <div class="min-w-0 md:col-span-4">
                                    <p class="mb-1 text-xs font-medium text-slate-600">Deskripsi progres</p>
                                    <div class="overflow-hidden rounded-lg bg-white">
                                        <div id="progres-store-editor-{{ $rencana->id }}" data-quill-editor
                                             data-quill-name="deskripsi_progres" data-quill-label="Deskripsi progres mitigasi"
                                             data-quill-placeholder="Tuliskan progres mitigasi bulanan…"
                                             class="min-h-[88px] [&_.ql-editor]:min-h-[88px]"></div>
                                    </div>
                                    <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">Deskripsi progres wajib diisi.</p>
                                </div>
                                <div class="md:col-span-4">
                                    <button type="submit" class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#004b8a]">Simpan Progres</button>
                                </div>
                            </form>
                        </details>
                    </div>
                </article>
            @empty
                <p class="text-sm text-slate-500">Belum ada rencana mitigasi.</p>
            @endforelse
        </div>
    </section>

    {{-- 4. Loss Event Database (LED) --}}
    <section data-section-panel="led" class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-bold text-[#005FAC]">Loss Event Database (LED)</h2>
            <p class="mt-0.5 text-xs text-slate-500">Pencatatan kejadian risiko pada periode evaluasi. Pengajuan bidang wajib disertai bukti.</p>
        </div>

        <details class="mt-4">
            <summary class="inline-flex cursor-pointer text-sm font-semibold text-[#005FAC] hover:underline">+ Catat Kejadian LED</summary>
            <form method="POST" action="{{ route('kejadian-led.store', $risiko) }}" enctype="multipart/form-data"
                  class="mt-3 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm md:grid-cols-2">
                @csrf
                <label class="block text-xs font-medium text-slate-600">Waktu kejadian<input type="datetime-local" name="terjadi_pada" required max="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $fieldClass }}"></label>
                <label class="block text-xs font-medium text-slate-600">Waktu pelaporan (opsional)<input type="datetime-local" name="dilaporkan_pada" max="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $fieldClass }}"></label>
                <div class="md:col-span-2">
                    <input type="hidden" name="kejadian_luar_biasa" value="0">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="kejadian_luar_biasa" value="1" class="accent-[#005FAC]"> Kejadian luar biasa (KLB)</label>
                </div>
                <label class="block text-xs font-medium text-slate-600 md:col-span-2">Uraian kejadian<textarea name="uraian_kejadian" rows="2" required class="{{ $fieldClass }}"></textarea></label>
                <label class="block text-xs font-medium text-slate-600">Dampak<textarea name="dampak" rows="2" required class="{{ $fieldClass }}"></textarea></label>
                <label class="block text-xs font-medium text-slate-600">Tindakan mitigasi<textarea name="tindakan_mitigasi" rows="2" class="{{ $fieldClass }}"></textarea></label>
                <label class="block text-xs font-medium text-slate-600 md:col-span-2">Kondisi setelah mitigasi<textarea name="kondisi_setelah_mitigasi" rows="2" class="{{ $fieldClass }}"></textarea></label>
                @unless (auth()->user()->isPrivileged())
                    <label class="block text-xs font-medium text-slate-600 md:col-span-2">Bukti kejadian (PDF/gambar/dokumen, maks. 10 MB)
                        <input type="file" name="bukti_kejadian" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="{{ $fieldClass }}">
                    </label>
                @endunless
                <div class="md:col-span-2"><button class="rounded-lg bg-[#005FAC] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan Kejadian</button></div>
            </form>
        </details>

        <div class="mt-4 space-y-3">
            @forelse ($risiko->kejadianLed as $kejadian)
                <article class="rounded-lg border border-slate-200 p-4 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="font-semibold text-slate-900">
                            {{ $kejadian->terjadi_pada->format('d/m/Y H:i') }}
                            <span class="font-normal text-slate-500">· {{ $statusLabel[$kejadian->status_verifikasi] ?? $kejadian->status_verifikasi }}</span>
                            @if ($kejadian->kejadian_luar_biasa)
                                <span @class(['font-medium', 'text-red-700' => $kejadian->terlambatDilaporkan(), 'text-slate-600' => ! $kejadian->terlambatDilaporkan()])>
                                    · KLB ({{ $kejadian->dilaporkan_pada ? ($kejadian->terlambatDilaporkan() ? 'Terlambat' : 'Tepat waktu') : ($kejadian->terlambatDilaporkan() ? 'Terlambat dilaporkan' : 'Belum dilaporkan') }})
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @if ($kejadian->bukti_path)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('kejadian-led.evidence', $kejadian) }}">Lihat Bukti</a>
                            @endif
                            @if (auth()->user()->isPrivileged() && $kejadian->bukti_path && $kejadian->status_verifikasi === 'pending')
                                <form method="POST" action="{{ route('kejadian-led.verify', $kejadian) }}">
                                    @csrf
                                    <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">Setuju</button>
                                </form>
                                <button type="button" data-reject-trigger
                                    data-reject-action="{{ route('kejadian-led.verify', $kejadian) }}"
                                    data-reject-field="catatan_verifikasi"
                                    data-reject-title="Tolak Bukti Kejadian LED"
                                    class="{{ $btnTolakClass }}">Tolak</button>
                            @endif
                            <form method="POST" action="{{ route('kejadian-led.destroy', $kejadian) }}" onsubmit="return confirm('Hapus kejadian ini?')">
                                @csrf @method('DELETE')
                                <button class="font-medium text-red-700 hover:underline">{{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}</button>
                            </form>
                        </div>
                    </div>

                    <p class="mt-2 text-slate-800">{{ $kejadian->uraian_kejadian }}</p>
                    <p class="mt-1 text-slate-600">Dampak: {{ $kejadian->dampak }}</p>
                    @if ($kejadian->tindakan_mitigasi)
                        <p class="mt-1 text-slate-600">Mitigasi: {{ $kejadian->tindakan_mitigasi }}</p>
                    @endif
                    @if ($kejadian->kondisi_setelah_mitigasi)
                        <p class="mt-1 text-slate-600">Kondisi setelah mitigasi: {{ $kejadian->kondisi_setelah_mitigasi }}</p>
                    @endif
                    @if ($kejadian->catatan_verifikasi)
                        <p class="mt-1 text-xs font-medium text-red-700">Catatan validasi: {{ $kejadian->catatan_verifikasi }}</p>
                    @endif
                </article>
            @empty
                <p class="text-sm text-slate-500">Tidak ada kejadian LED pada periode ini.</p>
            @endforelse
        </div>
    </section>

    {{-- 5. Rekomendasi Risiko Triwulanan --}}
    <section data-section-panel="rekomendasi" class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-bold text-[#005FAC]">Rekomendasi Risiko Triwulanan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Penetapan rekomendasi dan proyeksi level risiko triwulanan oleh Admin atau SKKI.</p>
        </div>

        @if (auth()->user()->isPrivileged())
            <form method="POST" action="{{ route('rekomendasi.store', $risiko) }}" class="mt-4 grid gap-3 text-sm md:grid-cols-4">
                @csrf
                <input type="hidden" name="triwulan" value="{{ $triwulanRekomendasiBerikutnya }}">
                <input type="hidden" name="tahun" value="{{ $tahunRekomendasiBerikutnya }}">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 md:col-span-2">
                    <div class="text-xs text-slate-500">Periode Rekomendasi Berikutnya</div>
                    <div class="font-semibold text-slate-900">Triwulan {{ ['I', 'II', 'III', 'IV'][$triwulanRekomendasiBerikutnya - 1] }} / {{ $tahunRekomendasiBerikutnya }}</div>
                </div>
                <label class="block text-xs font-medium text-slate-600">Level kemungkinan (opsional)
                    <select name="rekomendasi_level_kemungkinan" class="{{ $fieldClass }}">
                        <option value="">Tidak diisi</option>
                        @for ($i = 1; $i <= 5; $i++)
                            <option value="{{ $i }}" @selected(old('rekomendasi_level_kemungkinan') == $i)>{{ $i }}</option>
                        @endfor
                    </select>
                </label>
                <label class="block text-xs font-medium text-slate-600">Level dampak (opsional)
                    <select name="rekomendasi_level_dampak" class="{{ $fieldClass }}">
                        <option value="">Tidak diisi</option>
                        @for ($i = 1; $i <= 5; $i++)
                            <option value="{{ $i }}" @selected(old('rekomendasi_level_dampak') == $i)>{{ $i }}</option>
                        @endfor
                    </select>
                </label>
                <label class="block text-xs font-medium text-slate-600 md:col-span-4">Uraian rekomendasi
                    <textarea name="deskripsi_rekomendasi" rows="2" required class="{{ $fieldClass }}">{{ old('deskripsi_rekomendasi') }}</textarea>
                </label>
                <div class="md:col-span-4">
                    <button class="rounded-lg bg-[#005FAC] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan Rekomendasi</button>
                </div>
            </form>
        @endif

        @if ($risiko->rekomendasiRisiko->isNotEmpty())
            <div class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                @foreach ($risiko->rekomendasiRisiko as $rekomendasi)
                    <article class="rounded-lg border border-slate-200 p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-semibold text-slate-900">
                                Triwulan {{ $rekomendasi->triwulan }}/{{ $rekomendasi->tahun }}
                                @if ($rekomendasi->rekomendasi_besaran)
                                    <span class="ml-1 font-normal text-slate-600">
                                        ({{ $rekomendasi->rekomendasi_level_kemungkinan }} × {{ $rekomendasi->rekomendasi_level_dampak }} = {{ $rekomendasi->rekomendasi_besaran }})
                                    </span>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('rekomendasi.destroy', $rekomendasi) }}" onsubmit="return confirm('Hapus rekomendasi ini?')">
                                @csrf @method('DELETE')
                                <button class="text-xs font-medium text-red-700 hover:underline">{{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}</button>
                            </form>
                        </div>
                        <p class="mt-2 text-slate-700">{{ $rekomendasi->deskripsi_rekomendasi }}</p>
                        <details class="mt-3 border-t border-slate-100 pt-2">
                            <summary class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">{{ auth()->user()->isPrivileged() ? 'Ubah rekomendasi' : 'Ajukan perubahan rekomendasi' }}</summary>
                            <form method="POST" action="{{ route('rekomendasi.update', $rekomendasi) }}" class="mt-2 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 md:grid-cols-4">
                                @csrf @method('PUT')
                                <label class="block text-xs font-medium text-slate-600">Triwulan
                                    <select name="triwulan" required class="{{ $fieldClass }}">
                                        @foreach ([1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'] as $nomor => $nama)
                                            <option value="{{ $nomor }}" @selected((int) $rekomendasi->triwulan === $nomor)>Triwulan {{ $nama }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600">Tahun<input type="number" name="tahun" min="2020" max="2100" value="{{ $rekomendasi->tahun }}" required class="{{ $fieldClass }}"></label>
                                <label class="block text-xs font-medium text-slate-600">Level kemungkinan
                                    <select name="rekomendasi_level_kemungkinan" class="{{ $fieldClass }}">
                                        <option value="">Tidak diisi</option>
                                        @for ($i = 1; $i <= 5; $i++)
                                            <option value="{{ $i }}" @selected((int) $rekomendasi->rekomendasi_level_kemungkinan === $i)>{{ $i }}</option>
                                        @endfor
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600">Level dampak
                                    <select name="rekomendasi_level_dampak" class="{{ $fieldClass }}">
                                        <option value="">Tidak diisi</option>
                                        @for ($i = 1; $i <= 5; $i++)
                                            <option value="{{ $i }}" @selected((int) $rekomendasi->rekomendasi_level_dampak === $i)>{{ $i }}</option>
                                        @endfor
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600 md:col-span-4">Uraian rekomendasi<textarea name="deskripsi_rekomendasi" rows="2" required class="{{ $fieldClass }}">{{ $rekomendasi->deskripsi_rekomendasi }}</textarea></label>
                                <div class="md:col-span-4"><button class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#004b8a]">{{ auth()->user()->isPrivileged() ? 'Simpan Perubahan' : 'Ajukan Perubahan' }}</button></div>
                            </form>
                        </details>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- 6. Riwayat Historis (Backup Ditolak, Edit, Hapus, Ajukan Ulang) --}}
    <section data-section-panel="riwayat" class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="border-b border-slate-100 pb-3">
            <h2 class="text-base font-bold text-[#005FAC]">Riwayat Historis</h2>
            <p class="mt-0.5 text-xs text-slate-500">Catatan otomatis untuk setiap data yang ditolak, diubah, dihapus, atau diajukan ulang beserta tanggalnya.</p>
        </div>
        <div class="mt-3 divide-y divide-slate-100 text-xs">
            @forelse ($risiko->riwayatPerubahan as $log)
                <div class="py-3">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ $log->label_aksi }} · {{ $log->ringkasan }}</span>
                        <span class="text-slate-500">{{ $log->terjadi_pada?->format('d/m/Y H:i') }} · {{ $log->pelaku?->name ?? 'Sistem' }}</span>
                    </div>
                    @if ($log->alasan)
                        <p class="mt-1 text-red-700">Alasan: {{ $log->alasan }}</p>
                    @endif
                </div>
            @empty
                <p class="py-4 text-sm text-slate-500">Belum ada riwayat penolakan, perubahan, atau penghapusan pada risiko ini.</p>
            @endforelse
        </div>
    </section>
</div>

@include('partials.reject_modal')

<script>
    (function () {
        const tabs = document.querySelectorAll('[data-section-tab]');
        const panels = document.querySelectorAll('[data-section-panel]');

        if (tabs.length && panels.length) {
            const setActiveTab = (target) => {
                tabs.forEach((btn) => {
                    const active = btn.getAttribute('data-section-tab') === target;
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                    btn.classList.toggle('bg-[#005FAC]', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('font-semibold', active);
                    btn.classList.toggle('text-slate-600', !active);
                    btn.classList.toggle('font-medium', !active);
                    btn.classList.toggle('hover:bg-slate-100', !active);
                });

                panels.forEach((panel) => {
                    const show = target === 'all' || panel.getAttribute('data-section-panel') === target;
                    panel.classList.toggle('hidden', !show);
                });
            };

            tabs.forEach((btn) => {
                btn.addEventListener('click', () => setActiveTab(btn.getAttribute('data-section-tab')));
            });
        }
    })();

    (function () {
        const hints = {
            minimize: 'Polarisasi Minimize: hanya menggunakan Batas Aman (BM) dan Batas Atas (BA). Nilai aktual diharapkan semakin rendah.',
            maximize: 'Polarisasi Maximize: hanya menggunakan Batas Aman (BM) dan Batas Bawah (BB). Nilai aktual diharapkan semakin tinggi.',
            stabilize: 'Polarisasi Stabilize: menggunakan Batas Aman (A & B), Batas Atas (BA), dan Batas Bawah (BB). Nilai aktual diharapkan berada dalam rentang aman.'
        };

        function syncIruForm(form) {
            const select = form.querySelector('[data-polarisasi-select]');
            if (!select) return;
            const mode = select.value;
            const hintEl = form.querySelector('[data-polarisasi-hint]');
            if (hintEl) {
                hintEl.textContent = hints[mode] || '';
            }

            form.querySelectorAll('[data-iru-field]').forEach((wrapper) => {
                const allowed = wrapper.getAttribute('data-iru-field').split(',');
                const visible = allowed.includes(mode);
                wrapper.classList.toggle('hidden', !visible);
                wrapper.querySelectorAll('input, select, textarea').forEach((input) => {
                    input.disabled = !visible;
                    input.required = visible;
                });
            });
        }

        document.querySelectorAll('[data-iru-form]').forEach((form) => {
            const select = form.querySelector('[data-polarisasi-select]');
            if (select) {
                select.addEventListener('change', () => syncIruForm(form));
            }
            syncIruForm(form);
        });
    })();

    (function () {
        if (typeof Quill === 'undefined') return;

        const Link = Quill.import('formats/link');
        const originalSanitize = Link.sanitize;

        Link.sanitize = function (url) {
            const trimmed = (url || '').trim();
            if (!trimmed) return 'about:blank';

            const normalized = /^https?:\/\//i.test(trimmed)
                ? trimmed
                : (/^[a-z0-9.-]+\.[a-z]{2,}/i.test(trimmed) ? 'https://' + trimmed : trimmed);

            let parsed;
            try {
                parsed = new URL(normalized);
            } catch (error) {
                if (error instanceof TypeError) return 'about:blank';
                throw error;
            }

            if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
                return originalSanitize.call(this, parsed.href);
            }

            return 'about:blank';
        };

        const toolbarOptions = [
            ['bold', 'italic'],
            ['link'],
            [{ list: 'ordered' }, { list: 'bullet' }]
        ];

        document.querySelectorAll('form[data-quill-form]').forEach((form) => {
            const editors = [];

            form.querySelectorAll('[data-quill-editor]').forEach((el) => {
                const fieldName = el.getAttribute('data-quill-name');
                const placeholder = el.getAttribute('data-quill-placeholder') || '';
                const errorEl = el.closest('[data-quill-form]')?.querySelector('[data-quill-error]');
                const initialHTML = el.getAttribute('data-quill-initial');

                const quill = new Quill(el, {
                    theme: 'snow',
                    placeholder,
                    modules: { toolbar: toolbarOptions },
                });

                quill.root.setAttribute('aria-label', el.getAttribute('data-quill-label') || fieldName);
                quill.root.setAttribute('aria-required', 'true');

                if (initialHTML !== null) {
                    const bytes = Uint8Array.from(atob(initialHTML), (character) => character.charCodeAt(0));
                    quill.clipboard.dangerouslyPasteHTML(new TextDecoder().decode(bytes));
                }

                quill.on('text-change', () => {
                    const isEmpty = quill.getText().trim().length === 0;
                    if (!isEmpty) {
                        if (errorEl) errorEl.classList.add('hidden');
                        quill.root.setAttribute('aria-invalid', 'false');
                    }
                });

                editors.push({ quill, fieldName, errorEl });
            });

            form.addEventListener('submit', (event) => {
                let valid = true;
                let firstEmptyEditor = null;
                editors.forEach(({ quill, errorEl }) => {
                    const isEmpty = quill.getText().trim().length === 0;
                    if (errorEl) errorEl.classList.toggle('hidden', !isEmpty);
                    quill.root.setAttribute('aria-invalid', isEmpty ? 'true' : 'false');
                    if (isEmpty) {
                        valid = false;
                        firstEmptyEditor = firstEmptyEditor || quill;
                    }
                });
                if (!valid) {
                    event.preventDefault();
                    firstEmptyEditor.root.focus();
                }
            });

            form.addEventListener('formdata', (event) => {
                editors.forEach(({ quill, fieldName }) => {
                    const html = typeof quill.getSemanticHTML === 'function'
                        ? quill.getSemanticHTML()
                        : quill.root.innerHTML;
                    event.formData.set(fieldName, html);
                });
            });
        });
    })();

    (function () {
        const countInput = document.getElementById('jumlah-rencana-input');
        const container = document.getElementById('multi-rencana-container');
        if (!countInput || !container) return;

        const renderFields = () => {
            const total = Math.max(1, Math.min(15, parseInt(countInput.value || '1', 10)));
            const existingValues = Array.from(container.querySelectorAll('textarea')).map((el) => el.value);
            container.innerHTML = '';

            for (let i = 0; i < total; i++) {
                const wrap = document.createElement('label');
                wrap.className = 'block text-xs font-medium text-slate-700';
                wrap.textContent = 'Rencana Mitigasi #' + (i + 1);

                const ta = document.createElement('textarea');
                ta.name = 'rencana_items[]';
                ta.rows = 2;
                ta.required = true;
                ta.placeholder = 'Tuliskan langkah mitigasi nomor ' + (i + 1) + '…';
                ta.value = existingValues[i] || '';
                ta.className = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none';

                wrap.appendChild(ta);
                container.appendChild(wrap);
            }
        };

        countInput.addEventListener('input', renderFields);
        renderFields();
    })();
</script>
@endsection
