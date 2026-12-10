@extends('layouts.app')
@section('title', 'Risiko #' . $risiko->id)
@section('content')
    @php
        $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $romawiTw = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
        $bulanAktifInput = $bulanEvaluasi ?? now()->month;
        $triwulanAktifInput = (int) ceil($bulanAktifInput / 3);
        $statusLabel = [
            'pending' => 'Menunggu validasi',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];
        $richTextClass =
            'rich-text-content min-w-0 break-words text-sm leading-relaxed text-slate-800 [&_p]:mb-1.5 [&_ol]:my-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:my-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_li]:pl-0.5 [&_a]:break-all [&_a]:text-[#005FAC] [&_a]:underline [&_strong]:font-semibold [&_b]:font-semibold [&_em]:italic [&_i]:italic';
        $fieldClass =
            'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/15';
        $formulirMitigasiDisetujui = $risiko->formulirMitigasiDisetujui();
        $statusFormulirLabel = $risiko->statusFormulirMitigasiLabel();
        $terkunciFormulir = !auth()->user()->isPrivileged() && !$formulirMitigasiDisetujui;
        $btnBuktiClass =
            'inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50';
        $btnUbahClass =
            'inline-flex h-8 items-center rounded-lg border border-[#005FAC]/35 bg-white px-3 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5';
        $btnPerbaikiClass =
            'inline-flex h-8 items-center rounded-lg bg-[#005FAC] px-3 text-xs font-semibold text-white transition hover:bg-[#004b8a]';
        $btnHapusClass =
            'inline-flex h-8 items-center rounded-lg border border-red-300 bg-white px-3 text-xs font-semibold text-red-700 transition hover:bg-red-50';
        $btnSetujuClass =
            'inline-flex h-8 items-center rounded-lg bg-emerald-700 px-3 text-xs font-semibold text-white transition hover:bg-emerald-800';
        $btnTolakClass =
            'inline-flex h-8 items-center rounded-lg border border-red-300 bg-white px-3 text-xs font-semibold text-red-700 transition hover:bg-red-50';
    @endphp

    <div class="space-y-6">
        @if (!$risiko->is_aktif)
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FAB715] bg-amber-50/80 px-4 py-3 text-xs text-amber-950">
                <div>
                    <span class="font-bold text-[#005FAC]">Status Kejadian Risiko: Nonaktif</span>
                    <span class="ml-1">Kejadian risiko ini tidak ditampilkan pada Dashboard, portal Bidang, maupun ekspor
                        PDF/PPTX.</span>
                </div>
                @if (auth()->user()->isPrivileged())
                    <a href="{{ route('risiko.penetapan', ['tahun' => $risiko->tahun]) }}"
                        class="font-semibold text-[#005FAC] hover:underline">
                        Kelola di Penetapan Risiko &rarr;
                    </a>
                @endif
            </div>
        @endif

        {{-- Header Sederhana & Ringkas --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 space-y-1">
                <a href="{{ route('risiko.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-[#005FAC]">
                    &larr; Kembali ke Daftar Risiko
                </a>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $risiko->kejadian_risiko }}</h1>
                <p class="text-sm text-slate-500">
                    {{ $risiko->bidang?->nama ?? 'Tidak di-assign' }} · Tahun {{ $risiko->tahun }} (4 Triwulan)
                </p>
            </div>
            @if (auth()->user()->isPrivileged())
                <div class="flex shrink-0 items-center gap-2">
                    <a href="{{ route('risiko.edit', $risiko) }}"
                        class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50">
                        Ubah Risiko
                    </a>
                    <form method="POST" action="{{ route('risiko.destroy', $risiko) }}"
                        onsubmit="return confirm('Hapus kejadian risiko beserta mitigasinya?')">
                        @csrf @method('DELETE')
                        <button
                            class="inline-flex h-9 items-center rounded-lg border border-red-300 bg-white px-3.5 text-sm font-semibold text-red-700 shadow-xs transition hover:bg-red-50">
                            Hapus
                        </button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Kartu Ringkasan Risiko --}}
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="grid gap-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div class="min-w-0 lg:col-span-2">
                    <div class="text-xs font-medium text-slate-400">Sasaran Organisasi</div>
                    <div class="mt-1 font-medium text-slate-800">{{ $risiko->sasaran }}</div>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-slate-400">Besaran Risiko</div>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        @include('partials.badge', [
                            'besaran' => !empty($evaluasiBulanAktif)
                                ? (int) $evaluasiBulanAktif->besaran_risiko
                                : (int) $risiko->besaran_risiko,
                        ])
                        <span class="text-xs text-slate-500">(LK {{ $risiko->level_kemungkinan }} × LD
                            {{ $risiko->level_dampak }})</span>
                    </div>
                    <div
                        class="mt-1 text-xs {{ $risiko->isRisikoUtama() ? 'font-medium text-amber-700' : 'text-slate-500' }}">
                        {{ $risiko->label_selera_risiko }}
                    </div>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-slate-400">Kategori &amp; Area Dampak</div>
                    <div class="mt-1 font-medium text-slate-800">{{ $risiko->kategori_risiko ?? '-' }}</div>
                    <div class="text-xs text-slate-500">
                        {{ $risiko->area_dampak ?? (\App\Models\Risiko::areaDampakUntuk($risiko->bobot_area_dampak) ?? '-') }}
                    </div>
                    @if ($risiko->residual_lk || $risiko->residual_ld || $risiko->residual_lr)
                        <div class="mt-1.5 text-[11px] text-slate-500">
                            Residual Harapan: <strong>LK {{ $risiko->residual_lk ?? '-' }} · LD
                                {{ $risiko->residual_ld ?? '-' }} · LR {{ $risiko->residual_lr ?? '-' }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        @if (!empty($periodeTerkunci) && !auth()->user()->isPrivileged())
            <div role="status"
                class="rounded-xl border border-amber-300 border-l-4 border-l-amber-500 bg-amber-50 px-4 py-2.5 text-xs font-medium text-amber-900">
                Periode <strong>{{ $daftarBulan[$bulanAktifInput] ?? $bulanAktifInput }} {{ $tahunEvaluasi }}</strong>
                telah dikunci oleh Admin setelah Rapat UPR. Pengisian atau perubahan pada bulan ini ditutup sementara.
            </div>
        @endif

        {{-- Navigasi Tab Bagian (Fokus Kewajiban Bulanan untuk PIC, Penuh untuk Admin/SKKI) --}}
        <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100/80 p-1.5 text-sm"
            role="tablist" aria-label="Bagian detail risiko"
            data-default-tab="{{ auth()->user()->isPrivileged() ? 'all' : 'kewajiban' }}">
            @unless (auth()->user()->isPrivileged())
                <button type="button" data-section-tab="kewajiban" role="tab" aria-selected="true"
                    class="rounded-lg bg-[#005FAC] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition sm:text-sm">
                    Kewajiban Bulanan (Mitigasi &amp; IRU)
                </button>
            @endunless
            <button type="button" data-section-tab="all" role="tab"
                aria-selected="{{ auth()->user()->isPrivileged() ? 'true' : 'false' }}"
                class="rounded-lg {{ auth()->user()->isPrivileged() ? 'bg-[#005FAC] font-semibold text-white shadow-xs' : 'font-medium text-slate-600 hover:bg-white hover:text-slate-900' }} px-3.5 py-1.5 text-xs transition sm:text-sm">
                Semua
            </button>
            <button type="button" data-section-tab="mitigasi" role="tab" aria-selected="false"
                class="rounded-lg px-3.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900 sm:text-sm">
                Mitigasi ({{ $risiko->rencana->count() }})
            </button>
            <button type="button" data-section-tab="iru" role="tab" aria-selected="false"
                class="rounded-lg px-3.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900 sm:text-sm">
                IRU ({{ $risiko->indikatorIru->count() }})
            </button>
            <button type="button" data-section-tab="evaluasi" role="tab" aria-selected="false"
                class="rounded-lg px-3.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900 sm:text-sm">
                Evaluasi
            </button>
            <button type="button" data-section-tab="led" role="tab" aria-selected="false"
                class="rounded-lg px-3.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900 sm:text-sm">
                LED ({{ $risiko->kejadianLed->count() }})
            </button>
            <button type="button" data-section-tab="rekomendasi" role="tab" aria-selected="false"
                class="rounded-lg px-3.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900 sm:text-sm">
                Rekomendasi ({{ $risiko->rekomendasiRisiko->count() }})
            </button>
            <button type="button" data-section-tab="riwayat" role="tab" aria-selected="false"
                class="rounded-lg px-3.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900 sm:text-sm">
                Riwayat ({{ $risiko->riwayatPerubahan->count() }})
            </button>
        </div>

        {{-- 1. Evaluasi Risiko Lanjutan (Bulanan & Triwulanan) --}}
        <section data-section-panel="evaluasi" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">Evaluasi Risiko Lanjutan</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Evaluasi LK
                        {{ $bulanEvaluasi ? $daftarBulan[$bulanEvaluasi] . ' ' . $tahunEvaluasi : 'Triwulan ' . $triwulanEvaluasi . '/' . $tahunEvaluasi }}
                        berdasarkan IRU dan LED terverifikasi.
                    </p>
                </div>
                <form method="GET" action="{{ route('risiko.show', $risiko) }}" class="flex flex-wrap items-end gap-2.5">
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Bulan</span>
                        <select name="bulan" onchange="this.form.submit()"
                            class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                            <option value="">Semua Bulan</option>
                            @foreach ($daftarBulan as $nomorBulan => $namaBulan)
                                <option value="{{ $nomorBulan }}" @selected($bulanEvaluasi === $nomorBulan)>{{ $namaBulan }} (TW
                                    {{ $romawiTw[(int) ceil($nomorBulan / 3)] }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Tahun</span>
                        <input type="number" name="tahun" min="2020" max="2100" value="{{ $tahunEvaluasi }}"
                            onchange="this.form.submit()"
                            class="h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                    </label>
                    <div
                        class="flex h-9 items-center rounded-lg border border-[#005FAC]/20 bg-[#005FAC]/5 px-3 text-xs font-semibold text-[#005FAC]">
                        Triwulan {{ $romawiTw[$triwulanEvaluasi] ?? $triwulanEvaluasi }} (otomatis)
                    </div>
                    <noscript><button
                            class="h-9 rounded-lg border border-slate-300 px-3 text-sm">Tampilkan</button></noscript>
                </form>
            </div>

            <div class="mt-4 grid gap-3 text-sm md:grid-cols-3">
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <div class="text-xs font-medium text-slate-500">Risiko Awal Tahun
                        (P{{ substr((string) $tahunEvaluasi, -2) }})</div>
                    <div class="mt-1 font-semibold text-slate-900">Besaran
                        {{ $risiko->nilai_tahun_sebelumnya ?? $risiko->besaran_risiko }}</div>
                </div>
                <div class="rounded-lg border border-[#005FAC]/20 bg-[#005FAC]/5 px-4 py-3">
                    <div class="text-xs font-medium text-[#005FAC]">Nilai Bulanan Terkini (Admin)</div>
                    @if (!empty($evaluasiBulanAktif))
                        @php
                            $klasEvalAktif = \App\Models\Risiko::klasifikasi((int) $evaluasiBulanAktif->besaran_risiko);
                        @endphp
                        <div class="mt-1 font-semibold text-slate-900">
                            {{ $daftarBulan[$evaluasiBulanAktif->bulan] ?? '' }}: LK
                            {{ $evaluasiBulanAktif->level_kemungkinan }} · LD {{ $evaluasiBulanAktif->level_dampak }} ·
                            Besaran {{ $evaluasiBulanAktif->besaran_risiko }} ({{ $klasEvalAktif['label'] }})
                        </div>
                    @else
                        <div class="mt-1 font-semibold text-slate-900">LK {{ $risiko->level_kemungkinan }} · LD
                            {{ $risiko->level_dampak }} · Besaran {{ $risiko->besaran_risiko }}
                            ({{ $risiko->klasifikasi['label'] }})</div>
                    @endif
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <div class="text-xs font-medium text-slate-500">Acuan LK Sebelum Evaluasi</div>
                    @if ($rekomendasiSebelumnya)
                        <div class="mt-1 font-semibold text-slate-900">
                            Triwulan {{ $rekomendasiSebelumnya->triwulan }}/{{ $rekomendasiSebelumnya->tahun }} · LK
                            {{ $levelKemungkinanSebelumnya }}{{ $rekomendasiSebelumnya->rekomendasi_besaran ? ' · Besaran ' . $rekomendasiSebelumnya->rekomendasi_besaran : '' }}
                        </div>
                    @else
                        <div class="mt-1 text-slate-700">Belum ada evaluasi sebelumnya (mengacu pada LK awal tahun).</div>
                    @endif
                </div>
            </div>

            @if ($risiko->evaluasiBulanan->isNotEmpty())
                <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50/60 px-4 py-3">
                    <div class="mb-2 text-xs font-semibold text-slate-600">Riwayat Besaran Risiko Bulanan
                        ({{ $tahunEvaluasi }})</div>
                    <div class="grid grid-cols-4 gap-1.5 sm:grid-cols-6 lg:grid-cols-12">
                        @foreach ($daftarBulan as $noBln => $namaBln)
                            @php
                                $evBln = $risiko->evaluasiBulanan->firstWhere('bulan', $noBln);
                                $klBln = $evBln ? \App\Models\Risiko::klasifikasi((int) $evBln->besaran_risiko) : null;
                            @endphp
                            <div class="rounded-md border border-slate-200 bg-white px-2 py-1.5 text-center"
                                title="{{ $namaBln }} {{ $tahunEvaluasi }}{{ $evBln ? ': LK ' . $evBln->level_kemungkinan . ' × LD ' . $evBln->level_dampak . ' = ' . $evBln->besaran_risiko : ': Belum dinilai' }}">
                                <div class="text-[10px] font-medium text-slate-500">{{ substr($namaBln, 0, 3) }}</div>
                                @if ($evBln && $klBln)
                                    <span
                                        class="mt-1 inline-flex min-w-[22px] items-center justify-center rounded px-1 py-0.5 text-[11px] font-bold {{ $klBln['teks'] }}"
                                        style="background-color: {{ $klBln['hex'] }}">
                                        {{ $evBln->besaran_risiko }}
                                    </span>
                                @else
                                    <div class="mt-1 text-[11px] text-slate-300">-</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($adaPeringatanKemungkinan)
                <div role="alert"
                    class="mt-4 rounded-lg border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/80 p-3.5 text-sm text-amber-950">
                    <p class="font-semibold">Perlu meninjau kembali estimasi Level Kemungkinan (LK): saran LK
                        {{ $levelKemungkinanSebelumnya }} → {{ $saranLevelKemungkinan }}.</p>
                    @if ($indikatorWaspada->isNotEmpty())
                        <p class="mt-1 text-xs sm:text-sm">IRU Waspada/Awas:
                            {{ $indikatorWaspada->pluck('nama_indikator')->join(', ') }}.</p>
                    @endif
                    @if ($kejadianLedTerverifikasi->isNotEmpty())
                        <p class="mt-1 text-xs sm:text-sm">Terdapat {{ $kejadianLedTerverifikasi->count() }} kejadian LED
                            terverifikasi pada periode ini.</p>
                    @endif
                    @if ($levelKemungkinanSebelumnya >= 5)
                        <p class="mt-1 text-xs sm:text-sm">LK sudah pada tingkat tertinggi; tinjau ulang penyebab dan data
                            historis.</p>
                    @endif
                </div>
            @else
                <p
                    class="mt-4 rounded-lg border border-emerald-200 border-l-4 border-l-emerald-600 bg-emerald-50/70 px-4 py-2.5 text-sm text-emerald-900">
                    Tidak ada IRU Waspada/Awas atau kejadian LED terverifikasi pada periode ini.
                </p>
            @endif

            @if ($indikatorTanpaDataTerkini->isNotEmpty())
                <p class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">
                    Belum ada nilai aktual terverifikasi 6 bulan terakhir untuk:
                    {{ $indikatorTanpaDataTerkini->pluck('nama_indikator')->join(', ') }}.
                </p>
            @endif
        </section>

        {{-- 2. Indikator Risiko Utama (IRU) --}}
        <section data-section-panel="iru" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">Indikator Risiko Utama (IRU)</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Ketetapan IRU diatur oleh Admin di awal tahun (dapat diubah).
                        PIC mengisi laporan nilai aktual bulanan beserta bukti.</p>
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
                    <summary
                        class="inline-flex cursor-pointer items-center text-sm font-semibold text-[#005FAC] hover:underline">
                        + Tambah Indikator IRU</summary>
                    <form method="POST" action="{{ route('indikator-iru.store', $risiko) }}" data-iru-form
                        class="mt-3 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm md:grid-cols-3">
                        @csrf
                        <label class="block text-xs font-medium text-slate-600">Nama indikator
                            <input name="nama_indikator" required maxlength="150" value="{{ old('nama_indikator') }}"
                                class="{{ $fieldClass }}">
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Satuan
                            <input name="satuan" required maxlength="50" value="{{ old('satuan') }}"
                                class="{{ $fieldClass }}">
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Jenis konsolidasi periode
                            <select name="jenis_konsolidasi" class="{{ $fieldClass }}">
                                @foreach (\App\Models\IndikatorRisiko::JENIS_KONSOLIDASI as $kodeKonsolidasi => $labelKonsolidasi)
                                    <option value="{{ $kodeKonsolidasi }}" @selected(old('jenis_konsolidasi', 'tidak_ada') === $kodeKonsolidasi)>
                                        {{ $labelKonsolidasi }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600 md:col-span-3">Jenis Polarisasi IRU
                            <select name="polarisasi" required data-polarisasi-select class="{{ $fieldClass }}">
                                <option value="minimize" @selected(old('polarisasi', 'minimize') === 'minimize')>Minimize: Batas Aman &amp; Batas Atas
                                </option>
                                <option value="maximize" @selected(old('polarisasi') === 'maximize')>Maximize: Batas Aman &amp; Batas
                                    Bawah</option>
                                <option value="stabilize" @selected(old('polarisasi') === 'stabilize')>Stabilize: Batas Aman (A &amp; B),
                                    Batas Atas &amp; Batas Bawah</option>
                            </select>
                            <span data-polarisasi-hint class="mt-1 block text-xs font-normal text-slate-500"></span>
                        </label>
                        <label data-iru-field="minimize,maximize" class="block text-xs font-medium text-slate-600">BM ·
                            Batas Aman
                            <input type="number" step="any" name="batas_aman" value="{{ old('batas_aman') }}"
                                class="{{ $fieldClass }}">
                        </label>
                        <label data-iru-field="stabilize" class="block text-xs font-medium text-slate-600">BM atas · Batas
                            Aman (A)
                            <input type="number" step="any" name="batas_aman_atas"
                                value="{{ old('batas_aman_atas') }}" class="{{ $fieldClass }}">
                        </label>
                        <label data-iru-field="stabilize" class="block text-xs font-medium text-slate-600">BM bawah ·
                            Batas Aman (B)
                            <input type="number" step="any" name="batas_aman_bawah"
                                value="{{ old('batas_aman_bawah') }}" class="{{ $fieldClass }}">
                        </label>
                        <label data-iru-field="minimize,stabilize" class="block text-xs font-medium text-slate-600">BA ·
                            Batas Atas
                            <input type="number" step="any" name="batas_atas" value="{{ old('batas_atas') }}"
                                class="{{ $fieldClass }}">
                        </label>
                        <label data-iru-field="maximize,stabilize" class="block text-xs font-medium text-slate-600">BB ·
                            Batas Bawah
                            <input type="number" step="any" name="batas_bawah" value="{{ old('batas_bawah') }}"
                                class="{{ $fieldClass }}">
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Periode pemantauan
                            <select name="periode_pemantauan" required class="{{ $fieldClass }}">
                                <option value="bulanan" @selected(old('periode_pemantauan', 'bulanan') === 'bulanan')>Bulanan</option>
                                <option value="triwulanan" @selected(old('periode_pemantauan') === 'triwulanan')>Triwulanan</option>
                                <option value="semesteran" @selected(old('periode_pemantauan') === 'semesteran')>Semesteran</option>
                            </select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Penanggung jawab
                            <input name="penanggung_jawab" maxlength="150" value="{{ old('penanggung_jawab') }}"
                                class="{{ $fieldClass }}">
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Penyedia data
                            <input name="penyedia_data" maxlength="150" value="{{ old('penyedia_data') }}"
                                class="{{ $fieldClass }}">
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
                            <button
                                class="rounded-lg bg-[#005FAC] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan
                                Indikator</button>
                        </div>
                    </form>
                </details>
            @else
                <p class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs text-slate-600">
                    Penetapan dan perubahan ketetapan IRU dilakukan oleh Admin. Silakan isi laporan nilai aktual bulanan
                    disertai bukti pendukung.
                </p>
            @endif

            <div class="mt-4 space-y-4">
                @forelse ($risiko->indikatorIru as $indikator)
                    @php
                        $pengukuranTerbaru = $indikator->pemantauanIru->where('status_verifikasi', 'approved')->first();
                        $statusIru = $pengukuranTerbaru
                            ? $indikator->statusUntuk((float) $pengukuranTerbaru->nilai_aktual)
                            : null;
                    @endphp
                    <article class="rounded-lg border border-slate-200 p-4 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-semibold text-slate-900">{{ $indikator->nama_indikator }}</h3>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ ucfirst($indikator->polarisasi) }} · {{ ucfirst($indikator->periode_pemantauan) }}
                                    · Satuan: {{ $indikator->satuan }}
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
                            BM:
                            {{ $indikator->polarisasi === 'stabilize' ? $indikator->batas_aman_bawah . '–' . $indikator->batas_aman_atas : $indikator->batas_aman }}
                            · BA: {{ $indikator->batas_atas ?? '-' }}
                            · BB: {{ $indikator->batas_bawah ?? '-' }}
                            · PJ: {{ $indikator->penanggung_jawab ?: '-' }}
                        </p>

                        @if (auth()->user()->isAdministrator())
                            <div class="mt-3 border-t border-slate-100 pt-2.5">
                                <details>
                                    <summary
                                        class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">
                                        Ubah ketetapan indikator</summary>
                                    <form method="POST" action="{{ route('indikator-iru.update', $indikator) }}"
                                        data-iru-form
                                        class="mt-2 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm md:grid-cols-3">
                                        @csrf @method('PUT')
                                        <label class="block text-xs font-medium text-slate-600">Nama indikator<input
                                                name="nama_indikator" required maxlength="150"
                                                value="{{ $indikator->nama_indikator }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label class="block text-xs font-medium text-slate-600">Satuan<input
                                                name="satuan" required maxlength="50" value="{{ $indikator->satuan }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label class="block text-xs font-medium text-slate-600">Jenis konsolidasi periode
                                            <select name="jenis_konsolidasi" class="{{ $fieldClass }}">
                                                @foreach (\App\Models\IndikatorRisiko::JENIS_KONSOLIDASI as $kodeKonsolidasi => $labelKonsolidasi)
                                                    <option value="{{ $kodeKonsolidasi }}" @selected(($indikator->jenis_konsolidasi ?? 'tidak_ada') === $kodeKonsolidasi)>
                                                        {{ $labelKonsolidasi }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label class="block text-xs font-medium text-slate-600 md:col-span-3">Jenis
                                            Polarisasi IRU
                                            <select name="polarisasi" required data-polarisasi-select
                                                class="{{ $fieldClass }}">
                                                <option value="minimize" @selected($indikator->polarisasi === 'minimize')>Minimize: Batas Aman
                                                    &amp; Batas Atas</option>
                                                <option value="maximize" @selected($indikator->polarisasi === 'maximize')>Maximize: Batas Aman
                                                    &amp; Batas Bawah</option>
                                                <option value="stabilize" @selected($indikator->polarisasi === 'stabilize')>Stabilize: Batas
                                                    Aman (A &amp; B), Batas Atas &amp; Batas Bawah</option>
                                            </select>
                                            <span data-polarisasi-hint
                                                class="mt-1 block text-xs font-normal text-slate-500"></span>
                                        </label>
                                        <label data-iru-field="minimize,maximize"
                                            class="block text-xs font-medium text-slate-600">BM · Batas Aman<input
                                                type="number" step="any" name="batas_aman"
                                                value="{{ $indikator->batas_aman }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label data-iru-field="stabilize"
                                            class="block text-xs font-medium text-slate-600">BM atas · Batas Aman (A)<input
                                                type="number" step="any" name="batas_aman_atas"
                                                value="{{ $indikator->batas_aman_atas }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label data-iru-field="stabilize"
                                            class="block text-xs font-medium text-slate-600">BM bawah · Batas Aman
                                            (B)<input type="number" step="any" name="batas_aman_bawah"
                                                value="{{ $indikator->batas_aman_bawah }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label data-iru-field="minimize,stabilize"
                                            class="block text-xs font-medium text-slate-600">BA · Batas Atas<input
                                                type="number" step="any" name="batas_atas"
                                                value="{{ $indikator->batas_atas }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label data-iru-field="maximize,stabilize"
                                            class="block text-xs font-medium text-slate-600">BB · Batas Bawah<input
                                                type="number" step="any" name="batas_bawah"
                                                value="{{ $indikator->batas_bawah }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label class="block text-xs font-medium text-slate-600">Periode pemantauan
                                            <select name="periode_pemantauan" required class="{{ $fieldClass }}">
                                                @foreach (['bulanan' => 'Bulanan', 'triwulanan' => 'Triwulanan', 'semesteran' => 'Semesteran'] as $value => $label)
                                                    <option value="{{ $value }}" @selected($indikator->periode_pemantauan === $value)>
                                                        {{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label class="block text-xs font-medium text-slate-600">Penanggung jawab<input
                                                name="penanggung_jawab" maxlength="150"
                                                value="{{ $indikator->penanggung_jawab }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label class="block text-xs font-medium text-slate-600">Penyedia data<input
                                                name="penyedia_data" maxlength="150"
                                                value="{{ $indikator->penyedia_data }}"
                                                class="{{ $fieldClass }}"></label>
                                        <label class="block text-xs font-medium text-slate-600 md:col-span-3">Formula
                                            <textarea name="formula" rows="2" class="{{ $fieldClass }}">{{ $indikator->formula }}</textarea>
                                        </label>
                                        <label class="block text-xs font-medium text-slate-600 md:col-span-3">Definisi
                                            <textarea name="definisi" rows="2" class="{{ $fieldClass }}">{{ $indikator->definisi }}</textarea>
                                        </label>
                                        <label class="block text-xs font-medium text-slate-600 md:col-span-3">Sumber data
                                            <textarea name="sumber_data" rows="2" class="{{ $fieldClass }}">{{ $indikator->sumber_data }}</textarea>
                                        </label>
                                        <div class="md:col-span-3">
                                            <button
                                                class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan
                                                Perubahan</button>
                                        </div>
                                    </form>
                                </details>
                            </div>
                        @endif

                        @if ($indikator->pemantauanIru->isNotEmpty())
                            <div class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                                <div class="text-xs font-semibold text-slate-500">Laporan Nilai Aktual (6 Bulan Terakhir)
                                </div>
                                @foreach ($indikator->pemantauanIru as $pengukuran)
                                    @php
                                        $statusPengukuran = $indikator->statusUntuk((float) $pengukuran->nilai_aktual);
                                    @endphp
                                    <div
                                        class="rounded-lg border {{ $pengukuran->status_verifikasi === 'rejected' ? 'border-red-200 bg-red-50/40' : 'border-slate-200 bg-slate-50/70' }} p-3 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-semibold text-slate-900">
                                                {{ $pengukuran->tanggal_pengukuran->format('d/m/Y') }} |
                                                {{ $pengukuran->nilai_aktual }} ({{ $statusPengukuran }})
                                                <span @class([
                                                    'ml-1 font-normal',
                                                    'text-emerald-700' => $pengukuran->status_verifikasi === 'approved',
                                                    'text-amber-700' => $pengukuran->status_verifikasi === 'pending',
                                                    'text-red-700' => $pengukuran->status_verifikasi === 'rejected',
                                                ])>·
                                                    {{ $statusLabel[$pengukuran->status_verifikasi] ?? $pengukuran->status_verifikasi }}</span>
                                            </span>
                                            <div class="flex flex-wrap items-center gap-2">
                                                @foreach ($pengukuran->semuaBuktiPaths() as $idxBukti => $pathBukti)
                                                    <a class="{{ $btnBuktiClass }}"
                                                        href="{{ route('pemantauan-iru.evidence', ['pemantauanIru' => $pengukuran, 'index' => $idxBukti]) }}">
                                                        {{ count($pengukuran->semuaBuktiPaths()) > 1 ? 'Bukti ' . ($idxBukti + 1) : 'Lihat Bukti' }}
                                                    </a>
                                                @endforeach
                                                @if (auth()->user()->isPrivileged() && $pengukuran->status_verifikasi === 'pending')
                                                    <form method="POST"
                                                        action="{{ route('pemantauan-iru.verify', $pengukuran) }}">
                                                        @csrf
                                                        <button name="status_verifikasi" value="approved"
                                                            class="{{ $btnSetujuClass }}">Setuju</button>
                                                    </form>
                                                    <button type="button" data-reject-trigger
                                                        data-reject-action="{{ route('pemantauan-iru.verify', $pengukuran) }}"
                                                        data-reject-field="catatan_verifikasi"
                                                        data-reject-title="Tolak Laporan Aktual IRU"
                                                        class="{{ $btnTolakClass }}">Tolak</button>
                                                @endif
                                                <button type="button"
                                                    data-toggle-target="edit-iru-{{ $pengukuran->id }}"
                                                    class="inline-flex h-7 items-center rounded-md border border-[#005FAC]/30 bg-white px-2.5 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5">
                                                    {{ auth()->user()->isPrivileged() ? 'Ubah' : 'Ajukan Ubah' }}
                                                </button>
                                                <form method="POST"
                                                    action="{{ route('pemantauan-iru.destroy', $pengukuran) }}"
                                                    onsubmit="return confirm('{{ auth()->user()->isPrivileged() ? 'Hapus nilai aktual IRU ini?' : 'Ajukan penghapusan nilai aktual IRU ini ke Admin?' }}')">
                                                    @csrf @method('DELETE')
                                                    <button
                                                        class="inline-flex h-7 items-center rounded-md border border-red-200 bg-white px-2.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                                        {{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        <div id="edit-iru-{{ $pengukuran->id }}"
                                            class="mt-2.5 hidden rounded-lg border border-slate-200 bg-white p-3">
                                            <form method="POST"
                                                action="{{ route('pemantauan-iru.update', $pengukuran) }}"
                                                enctype="multipart/form-data" class="grid gap-2 md:grid-cols-4">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="tahun"
                                                    value="{{ $pengukuran->tanggal_pengukuran->year }}">
                                                <label class="block">Tanggal
                                                    <input type="date" name="tanggal_pengukuran"
                                                        value="{{ $pengukuran->tanggal_pengukuran->toDateString() }}"
                                                        max="{{ now()->toDateString() }}" required
                                                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">
                                                </label>
                                                <label class="block">Nilai aktual
                                                    <input type="number" step="any" name="nilai_aktual"
                                                        value="{{ $pengukuran->nilai_aktual }}" required
                                                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">
                                                </label>
                                                <label class="block">Jenis pegawai
                                                    <input name="jenis_pegawai_perbaikan" maxlength="150"
                                                        value="{{ $pengukuran->jenis_pegawai_perbaikan }}"
                                                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">
                                                </label>
                                                <label class="block">Jumlah pegawai
                                                    <input type="number" name="jumlah_pegawai_perbaikan" min="1"
                                                        max="65535"
                                                        value="{{ $pengukuran->jumlah_pegawai_perbaikan }}"
                                                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">
                                                </label>
                                                <label class="block md:col-span-2">Catatan
                                                    <textarea name="catatan" rows="1" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">{{ $pengukuran->catatan }}</textarea>
                                                </label>
                                                <label class="block md:col-span-2">Evaluasi perbaikan
                                                    <textarea name="catatan_evaluasi" rows="1"
                                                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">{{ $pengukuran->catatan_evaluasi }}</textarea>
                                                </label>
                                                <label class="block md:col-span-4">Bukti pendukung
                                                    {{ $pengukuran->bukti_path ? '(opsional, kosongkan untuk tetap memakai bukti lama)' : (auth()->user()->isAdministrator() ? '(opsional)' : '(wajib)') }}
                                                    <input type="file" name="bukti_iru[]" multiple data-max-files="5"
                                                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">
                                                </label>
                                                <div class="flex items-center justify-end gap-2 md:col-span-4">
                                                    <button type="button"
                                                        data-toggle-target="edit-iru-{{ $pengukuran->id }}"
                                                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                                                    <button
                                                        class="rounded-lg bg-[#005FAC] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#004b8a]">
                                                        {{ auth()->user()->isPrivileged() ? 'Simpan Perubahan' : 'Kirim Pengajuan Ubah' }}
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                        @if ($pengukuran->jenis_pegawai_perbaikan || $pengukuran->jumlah_pegawai_perbaikan)
                                            <p class="mt-1 text-slate-600">Perbaikan:
                                                {{ $pengukuran->jenis_pegawai_perbaikan ?: '-' }}
                                                ({{ $pengukuran->jumlah_pegawai_perbaikan ?? '-' }} pegawai)</p>
                                        @endif
                                        @if ($pengukuran->catatan_evaluasi)
                                            <p class="mt-1 text-slate-600">Evaluasi: {{ $pengukuran->catatan_evaluasi }}
                                            </p>
                                        @endif
                                        @if ($pengukuran->catatan_verifikasi)
                                            <p class="mt-1.5 font-medium text-red-700">Alasan penolakan:
                                                {{ $pengukuran->catatan_verifikasi }}</p>
                                        @endif

                                        @if ($pengukuran->status_verifikasi === 'rejected')
                                            <details class="mt-2.5 border-t border-red-200/70 pt-2">
                                                <summary
                                                    class="inline-flex cursor-pointer items-center rounded-lg bg-[#005FAC] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                                                    Perbaiki / Ajukan Ulang
                                                </summary>
                                                <form method="POST"
                                                    action="{{ route('pemantauan-iru.resubmit', $pengukuran) }}"
                                                    enctype="multipart/form-data"
                                                    class="mt-2.5 grid gap-2 md:grid-cols-4">
                                                    @csrf @method('PUT')
                                                    <input type="hidden" name="tahun"
                                                        value="{{ $pengukuran->tanggal_pengukuran->year }}">
                                                    <label class="block">Tanggal<input type="date"
                                                            name="tanggal_pengukuran"
                                                            value="{{ $pengukuran->tanggal_pengukuran->toDateString() }}"
                                                            required
                                                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                    <label class="block">Nilai aktual<input type="number"
                                                            step="any" name="nilai_aktual"
                                                            value="{{ $pengukuran->nilai_aktual }}" required
                                                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                    <label class="block">Jenis pegawai<input
                                                            name="jenis_pegawai_perbaikan" maxlength="150"
                                                            value="{{ $pengukuran->jenis_pegawai_perbaikan }}"
                                                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                    <label class="block">Jumlah pegawai<input type="number"
                                                            name="jumlah_pegawai_perbaikan" min="1" max="65535"
                                                            value="{{ $pengukuran->jumlah_pegawai_perbaikan }}"
                                                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                    <label class="block md:col-span-2">Catatan
                                                        <textarea name="catatan" rows="1" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">{{ $pengukuran->catatan }}</textarea>
                                                    </label>
                                                    <label class="block md:col-span-2">Evaluasi perbaikan
                                                        <textarea name="catatan_evaluasi" rows="1"
                                                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">{{ $pengukuran->catatan_evaluasi }}</textarea>
                                                    </label>
                                                    <label class="block md:col-span-4">Bukti perbaikan (opsional jika tetap
                                                        memakai bukti lama)<input type="file" name="bukti_iru[]"
                                                            multiple data-max-files="5"
                                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
                                                    <div class="md:col-span-4"><button
                                                            class="rounded-lg bg-[#005FAC] px-3.5 py-1.5 font-semibold text-white hover:bg-[#004b8a]">Kirim
                                                            Pengajuan Ulang</button></div>
                                                </form>
                                            </details>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Ringkasan Pengisian IRU Bulanan (Jan–Des) --}}
                        @php
                            $catatanIruTahun = ($iruTahunanPerIndikator ?? collect())->get($indikator->id, collect());
                        @endphp
                        <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-2">
                            <div class="mb-1.5 text-[11px] font-semibold text-slate-500">Status Pengisian IRU Bulanan
                                ({{ $tahunEvaluasi }})</div>
                            <div class="grid grid-cols-6 gap-1.5 text-center text-[11px] sm:grid-cols-12">
                                @for ($m = 1; $m <= 12; $m++)
                                    @php
                                        $itemBulan = $catatanIruTahun->first(
                                            fn($x) => $x->tanggal_pengukuran &&
                                                (int) $x->tanggal_pengukuran->month === $m,
                                        );
                                    @endphp
                                    <div @class([
                                        'rounded-md border px-1 py-1 font-medium',
                                        'border-emerald-200 bg-emerald-50 text-emerald-800' =>
                                            $itemBulan && $itemBulan->status_verifikasi === 'approved',
                                        'border-amber-200 bg-amber-50 text-amber-800' =>
                                            $itemBulan && $itemBulan->status_verifikasi === 'pending',
                                        'border-red-200 bg-red-50 text-red-700' =>
                                            $itemBulan && $itemBulan->status_verifikasi === 'rejected',
                                        'border-slate-200 bg-white text-slate-400' => !$itemBulan,
                                    ])
                                        title="{{ $daftarBulan[$m] }} {{ $tahunEvaluasi }}: {{ $itemBulan ? $itemBulan->nilai_aktual . ' (' . ($statusLabel[$itemBulan->status_verifikasi] ?? $itemBulan->status_verifikasi) . ')' : 'Belum diisi' }}">
                                        <div>{{ $bulan[$m] }}</div>
                                        <div class="text-[10px]">{{ $itemBulan ? $itemBulan->nilai_aktual : '-' }}</div>
                                    </div>
                                @endfor
                            </div>
                        </div>

                        @if ($terkunciFormulir)
                            <div
                                class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#FAB715] bg-amber-50/70 px-3.5 py-2.5 text-xs text-amber-950">
                                <div>
                                    <strong>Pengisian IRU dikunci:</strong> Formulir Mitigasi Risiko untuk kejadian ini
                                    berstatus <strong>{{ $statusFormulirLabel }}</strong>. Lengkapi dan tunggu persetujuan
                                    Admin terlebih dahulu.
                                </div>
                                <a href="{{ route('formulir-mitigasi.index', ['tahun' => $risiko->tahun]) }}"
                                    class="inline-flex h-7 shrink-0 items-center rounded-lg bg-[#005FAC] px-3 font-semibold text-white transition hover:bg-[#004b8a]">
                                    Buka Formulir Mitigasi &rarr;
                                </a>
                            </div>
                        @else
                            <details class="mt-3">
                                <summary
                                    class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">
                                    + Catat Nilai Aktual Bulanan</summary>
                                <form method="POST" action="{{ route('pemantauan-iru.store', $indikator) }}"
                                    enctype="multipart/form-data" data-iru-monthly-form
                                    data-iru-year="{{ $tahunEvaluasi }}"
                                    class="mt-2 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm md:grid-cols-4">
                                    @csrf
                                    <input type="hidden" name="tahun" value="{{ $tahunEvaluasi }}">
                                    <label class="block text-xs font-medium text-slate-600">Bulan laporan
                                        <select name="bulan" data-iru-month-select class="{{ $fieldClass }}">
                                            @foreach ($daftarBulan as $n => $nama)
                                                <option value="{{ $n }}" @selected($bulanAktifInput == $n)>
                                                    {{ $nama }} (TW {{ $romawiTw[(int) ceil($n / 3)] }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600">Tanggal pengukuran<input
                                            type="date" name="tanggal_pengukuran" data-iru-date-input
                                            max="{{ now()->toDateString() }}" required
                                            class="{{ $fieldClass }}"></label>
                                    <label class="block text-xs font-medium text-slate-600">Nilai aktual<input
                                            type="number" step="any" name="nilai_aktual" required
                                            class="{{ $fieldClass }}"></label>
                                    <label class="block text-xs font-medium text-slate-600">Jumlah pegawai<input
                                            type="number" name="jumlah_pegawai_perbaikan" min="1" max="65535"
                                            class="{{ $fieldClass }}"></label>
                                    <label class="block text-xs font-medium text-slate-600 md:col-span-2">Jenis pegawai
                                        perbaikan<input name="jenis_pegawai_perbaikan" maxlength="150"
                                            placeholder="Opsional" class="{{ $fieldClass }}"></label>
                                    <label class="block text-xs font-medium text-slate-600 md:col-span-2">Catatan
                                        <textarea name="catatan" rows="2" class="{{ $fieldClass }}"></textarea>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600 md:col-span-4">Evaluasi setelah
                                        perbaikan
                                        <textarea name="catatan_evaluasi" rows="2" class="{{ $fieldClass }}"></textarea>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600 md:col-span-4">Bukti pendukung
                                        {{ auth()->user()->isAdministrator() ? '(opsional)' : '(wajib)' }}<input
                                            type="file" name="bukti_iru[]" multiple data-max-files="5"
                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" @required(!auth()->user()->isAdministrator())
                                            class="{{ $fieldClass }}"></label>
                                    <div class="md:col-span-4 flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-[11px] text-slate-500">Maksimal 5 file bukti pendukung
                                            (PDF/JPG/PNG/DOCX/XLSX, maks. 10 MB/file).</span>
                                        <button
                                            class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan
                                            Nilai</button>
                                    </div>
                                </form>
                            </details>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada indikator IRU untuk risiko ini.</p>
                @endforelse
            </div>
        </section>

        {{-- 3. Rencana & Progres Mitigasi --}}
        <section data-section-panel="mitigasi"
            class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">Rencana &amp; Progres Mitigasi</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Berlaku 1 tahun penuh ({{ $risiko->tahun }} · 4 Triwulan).
                        Laporkan progres rencana tiap bulan.</p>
                </div>
            </div>

            {{-- Form Tambah Rencana Mitigasi --}}
            @if ($terkunciFormulir)
                <div
                    class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FAB715] bg-amber-50/70 p-4 text-xs text-amber-950">
                    <div>
                        <div class="font-bold text-[#005FAC]">Pengisian Rencana Mitigasi Dikunci</div>
                        <p class="mt-0.5">Formulir Mitigasi Risiko untuk kejadian ini berstatus
                            <strong>{{ $statusFormulirLabel }}</strong>. Bidang wajib melengkapi Formulir Mitigasi dan
                            menunggu persetujuan Admin sebelum menambah atau mengubah rencana mitigasi.</p>
                    </div>
                    <a href="{{ route('formulir-mitigasi.index', ['tahun' => $risiko->tahun]) }}"
                        class="inline-flex h-9 shrink-0 items-center rounded-lg bg-[#005FAC] px-4 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                        Lengkapi Formulir Mitigasi &rarr;
                    </a>
                </div>
            @else
                <form method="POST" action="{{ route('rencana.store', $risiko) }}" enctype="multipart/form-data"
                    data-quill-form class="mt-4 space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-sm">
                    @csrf
                    <div class="min-w-0">
                        <p class="mb-1.5 text-xs font-semibold text-slate-700">Tambah Rencana Mitigasi</p>
                        <div class="overflow-hidden rounded-lg bg-white">
                            <div id="rencana-store-editor" data-quill-editor data-quill-name="deskripsi_rencana"
                                data-quill-label="Deskripsi rencana mitigasi"
                                data-quill-placeholder="Tuliskan langkah rencana mitigasi…"
                                class="min-h-[84px] [&_.ql-editor]:min-h-[84px]"></div>
                        </div>
                        <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">Deskripsi rencana
                            mitigasi wajib diisi.</p>
                    </div>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <label class="min-w-0 flex-1 text-xs font-medium text-slate-600">
                            Lampiran bukti (opsional, maks. 5 file)
                            <input type="file" name="bukti_mitigasi[]" multiple data-max-files="5"
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        </label>
                        <button type="submit"
                            class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                            Tambah Rencana
                        </button>
                    </div>
                </form>

                {{-- Tambah Beberapa Rencana Sekaligus --}}
                <details class="mt-3">
                    <summary class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">+
                        Tambah Beberapa Rencana Sekaligus</summary>
                    <form method="POST" action="{{ route('rencana.store', $risiko) }}" id="form-multi-rencana"
                        class="mt-2.5 space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                        @csrf
                        <div class="flex flex-wrap items-center gap-3">
                            <label for="jumlah-rencana-input" class="text-xs font-medium text-slate-700">Jumlah
                                Rencana</label>
                            <input id="jumlah-rencana-input" type="number" min="1" max="15"
                                value="2"
                                class="h-8 w-20 rounded-lg border border-slate-300 bg-white px-2 text-center text-sm text-slate-800">
                        </div>
                        <div id="multi-rencana-container" class="space-y-2.5"></div>
                        <button type="submit"
                            class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                            Simpan Semua Rencana
                        </button>
                    </form>
                </details>
            @endif

            {{-- Daftar Rencana Mitigasi & Progres Tercatat --}}
            <div class="mt-5 space-y-4">
                @forelse ($risiko->rencana as $rencana)
                    <article
                        class="rounded-xl border {{ $rencana->status_verifikasi === 'rejected' ? 'border-red-200 bg-red-50/20' : 'border-slate-200 bg-white' }} p-4">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900">Rencana
                                    #{{ $rencana->nomor_rencana ?? $loop->iteration }}</span>
                                <span @class([
                                    'text-xs font-medium',
                                    'text-emerald-700' => $rencana->status_verifikasi === 'approved',
                                    'text-amber-700' => $rencana->status_verifikasi === 'pending',
                                    'text-red-700' => $rencana->status_verifikasi === 'rejected',
                                ])>·
                                    {{ $statusLabel[$rencana->status_verifikasi] ?? 'Belum divalidasi' }}</span>
                            </div>

                            {{-- Tombol Aksi Rencana Sejajar --}}
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach ($rencana->semuaBuktiPaths() as $idxRencanaBukti => $pathRencanaBukti)
                                    <a class="{{ $btnBuktiClass }}"
                                        href="{{ route('rencana.evidence', ['rencana' => $rencana, 'index' => $idxRencanaBukti]) }}">
                                        {{ count($rencana->semuaBuktiPaths()) > 1 ? 'Bukti ' . ($idxRencanaBukti + 1) : 'Lihat Bukti' }}
                                    </a>
                                @endforeach
                                @if (auth()->user()->isPrivileged() && $rencana->status_verifikasi === 'pending')
                                    <form method="POST" action="{{ route('rencana.verify', $rencana) }}">
                                        @csrf
                                        <button name="status_verifikasi" value="approved"
                                            class="{{ $btnSetujuClass }}">Setuju</button>
                                    </form>
                                    <button type="button" data-reject-trigger
                                        data-reject-action="{{ route('rencana.verify', $rencana) }}"
                                        data-reject-field="catatan_verifikasi" data-reject-title="Tolak Rencana Mitigasi"
                                        class="{{ $btnTolakClass }}">Tolak</button>
                                @endif
                                <button type="button" data-toggle-target="edit-rencana-{{ $rencana->id }}"
                                    class="{{ $rencana->status_verifikasi === 'rejected' ? $btnPerbaikiClass : $btnUbahClass }}">
                                    @if ($rencana->status_verifikasi === 'rejected')
                                        Perbaiki / Ajukan Ulang
                                    @else
                                        {{ auth()->user()->isPrivileged() ? 'Ubah' : 'Ajukan Ubah' }}
                                    @endif
                                </button>
                                <form method="POST" action="{{ route('rencana.destroy', $rencana) }}"
                                    onsubmit="return confirm('Hapus rencana ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                        class="{{ $btnHapusClass }}">{{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}</button>
                                </form>
                            </div>
                        </div>

                        <div class="mt-3 {{ $richTextClass }}">
                            {!! $rencana->deskripsi_rencana !!}
                        </div>

                        @if ($rencana->catatan_verifikasi)
                            <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-700">Alasan
                                penolakan: {{ $rencana->catatan_verifikasi }}</p>
                        @endif

                        {{-- Panel Ubah / Ajukan Ulang Rencana (Terbuka saat tombol sejajar diklik) --}}
                        <div id="edit-rencana-{{ $rencana->id }}" class="mt-3 hidden border-t border-slate-100 pt-3">
                            @if ($rencana->status_verifikasi === 'rejected')
                                <form method="POST" action="{{ route('rencana.resubmit', $rencana) }}"
                                    enctype="multipart/form-data" data-quill-form
                                    class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm">
                                    @csrf @method('PUT')
                                    <div class="min-w-0">
                                        <p class="mb-1 text-xs font-semibold text-slate-700">Perbaiki Rencana Mitigasi</p>
                                        <div class="overflow-hidden rounded-lg bg-white">
                                            <div data-quill-editor data-quill-name="deskripsi_rencana"
                                                data-quill-label="Perbaikan rencana mitigasi"
                                                data-quill-initial="{{ base64_encode($rencana->deskripsi_rencana) }}"
                                                data-quill-placeholder="Perbaiki deskripsi rencana mitigasi…"
                                                class="min-h-[84px] [&_.ql-editor]:min-h-[84px]"></div>
                                        </div>
                                        <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">
                                            Deskripsi rencana mitigasi wajib diisi.</p>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <input type="file" name="bukti_mitigasi[]" multiple data-max-files="5"
                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                            class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        <button type="submit"
                                            class="inline-flex h-8 items-center rounded-lg bg-[#005FAC] px-4 text-xs font-semibold text-white hover:bg-[#004b8a]">
                                            Kirim Pengajuan Ulang
                                        </button>
                                    </div>
                                </form>
                            @else
                                <form method="POST" action="{{ route('rencana.update', $rencana) }}"
                                    enctype="multipart/form-data" data-quill-form
                                    class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm">
                                    @csrf @method('PUT')
                                    <div class="min-w-0">
                                        <p class="mb-1 text-xs font-semibold text-slate-700">
                                            {{ auth()->user()->isPrivileged() ? 'Ubah Rencana Mitigasi' : 'Ajukan Perubahan Rencana' }}
                                        </p>
                                        <div class="overflow-hidden rounded-lg bg-white">
                                            <div data-quill-editor data-quill-name="deskripsi_rencana"
                                                data-quill-label="Deskripsi rencana mitigasi"
                                                data-quill-initial="{{ base64_encode($rencana->deskripsi_rencana) }}"
                                                data-quill-placeholder="Tuliskan rencana mitigasi…"
                                                class="min-h-[84px] [&_.ql-editor]:min-h-[84px]"></div>
                                        </div>
                                        <p data-quill-error role="alert" class="mt-1 hidden text-xs text-red-600">
                                            Deskripsi rencana mitigasi wajib diisi.</p>
                                    </div>
                                    <div class="flex flex-wrap items-end justify-between gap-3">
                                        <label class="min-w-0 flex-1 text-xs font-medium text-slate-600">
                                            Lampiran bukti (opsional, maks. 5 file)
                                            <input type="file" name="bukti_mitigasi[]" multiple data-max-files="5"
                                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        </label>
                                        <button type="submit"
                                            class="inline-flex h-8 items-center rounded-lg bg-[#005FAC] px-4 text-xs font-semibold text-white hover:bg-[#004b8a]">
                                            {{ auth()->user()->isPrivileged() ? 'Simpan' : 'Ajukan Ubah' }}
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>

                        {{-- Progres Tercatat pada Rencana Ini --}}
                        <div class="mt-4 border-t border-slate-100 pt-3.5">
                            <div class="mb-2 text-xs font-semibold text-slate-500">Riwayat Progres</div>
                            <div class="space-y-2.5">
                                @forelse ($rencana->progres as $p)
                                    <div
                                        class="rounded-xl border {{ $p->status_verifikasi === 'rejected' ? 'border-red-200 bg-red-50/40' : 'border-slate-200 bg-slate-50/70' }} p-3.5 text-sm">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span
                                                    class="font-semibold text-slate-900">{{ $bulan[$p->bulan] ?? $p->bulan }}
                                                    {{ $p->tahun }}</span>
                                                <span @class([
                                                    'text-xs font-medium',
                                                    'text-emerald-700' => $p->status_verifikasi === 'approved',
                                                    'text-amber-700' => $p->status_verifikasi === 'pending',
                                                    'text-red-700' => $p->status_verifikasi === 'rejected',
                                                ])>·
                                                    {{ $statusLabel[$p->status_verifikasi] ?? 'Belum divalidasi' }}</span>
                                            </div>

                                            {{-- Tombol Aksi Progres Sejajar --}}
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if ($p->semuaBuktiPaths() !== [])
                                                    @foreach ($p->semuaBuktiPaths() as $idxBukti => $pathBukti)
                                                        <a class="{{ $btnBuktiClass }}"
                                                            href="{{ route('progres.evidence', ['progres' => $p, 'index' => $idxBukti]) }}">
                                                            {{ count($p->semuaBuktiPaths()) > 1 ? 'Bukti ' . ($idxBukti + 1) : 'Lihat Bukti' }}
                                                        </a>
                                                    @endforeach
                                                @elseif ($p->file_bukti)
                                                    <a class="{{ $btnBuktiClass }}"
                                                        href="{{ route('progres.evidence', $p) }}">Lihat Bukti</a>
                                                @endif
                                                @if (auth()->user()->isPrivileged() && $p->status_verifikasi === 'pending')
                                                    <form method="POST" action="{{ route('progres.verify', $p) }}">
                                                        @csrf
                                                        <button name="status_verifikasi" value="approved"
                                                            class="{{ $btnSetujuClass }}">Setuju</button>
                                                    </form>
                                                    <button type="button" data-reject-trigger
                                                        data-reject-action="{{ route('progres.verify', $p) }}"
                                                        data-reject-field="catatan_verifikasi"
                                                        data-reject-title="Tolak Progres Mitigasi"
                                                        class="{{ $btnTolakClass }}">Tolak</button>
                                                @endif
                                                <button type="button"
                                                    data-toggle-target="edit-progres-{{ $p->id }}"
                                                    class="{{ $p->status_verifikasi === 'rejected' ? $btnPerbaikiClass : $btnUbahClass }}">
                                                    @if ($p->status_verifikasi === 'rejected')
                                                        Perbaiki / Ajukan Ulang
                                                    @else
                                                        {{ auth()->user()->isPrivileged() ? 'Ubah' : 'Ajukan Ubah' }}
                                                    @endif
                                                </button>
                                                <form method="POST" action="{{ route('progres.destroy', $p) }}"
                                                    onsubmit="return confirm('Hapus progres ini?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                        class="{{ $btnHapusClass }}">{{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}</button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="mt-2 {{ $richTextClass }}">
                                            {!! $p->deskripsi_progres !!}
                                        </div>

                                        @if ($p->catatan_verifikasi)
                                            <p
                                                class="mt-1.5 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700">
                                                Alasan penolakan: {{ $p->catatan_verifikasi }}</p>
                                        @endif

                                        {{-- Panel Ubah / Ajukan Ulang Progres (Pilihan Bulan Hanya Triwulan Risiko) --}}
                                        <div id="edit-progres-{{ $p->id }}"
                                            class="mt-3 hidden border-t border-slate-200 pt-3">
                                            @if ($p->status_verifikasi === 'rejected')
                                                <form method="POST" action="{{ route('progres.resubmit', $p) }}"
                                                    enctype="multipart/form-data" data-quill-form
                                                    class="grid gap-3 rounded-lg border border-slate-200 bg-white p-3.5 text-sm md:grid-cols-2">
                                                    @csrf @method('PUT')
                                                    <label class="block text-xs font-medium text-slate-600">Bulan
                                                        <select name="bulan" required class="{{ $fieldClass }}">
                                                            @foreach ($daftarBulan as $n => $nama)
                                                                <option value="{{ $n }}"
                                                                    @selected((int) $p->bulan === $n)>{{ $nama }} (TW
                                                                    {{ $romawiTw[(int) ceil($n / 3)] }})</option>
                                                            @endforeach
                                                        </select>
                                                    </label>
                                                    <label class="block text-xs font-medium text-slate-600">Tahun
                                                        <input type="number" name="tahun" min="2020"
                                                            max="2100" value="{{ $p->tahun }}" required
                                                            class="{{ $fieldClass }}">
                                                    </label>
                                                    <div class="min-w-0 md:col-span-2">
                                                        <p class="mb-1 text-xs font-medium text-slate-600">Perbaikan
                                                            deskripsi progres</p>
                                                        <div class="overflow-hidden rounded-lg bg-white">
                                                            <div data-quill-editor data-quill-name="deskripsi_progres"
                                                                data-quill-label="Perbaikan deskripsi progres mitigasi"
                                                                data-quill-initial="{{ base64_encode($p->deskripsi_progres) }}"
                                                                data-quill-placeholder="Perbaiki deskripsi progres…"
                                                                class="min-h-[84px] [&_.ql-editor]:min-h-[84px]"></div>
                                                        </div>
                                                        <p data-quill-error role="alert"
                                                            class="mt-1 hidden text-xs text-red-600">Deskripsi progres
                                                            wajib diisi.</p>
                                                    </div>
                                                    <label
                                                        class="block text-xs font-medium text-slate-600 md:col-span-2">Bukti
                                                        perbaikan (opsional jika tetap memakai bukti lama)
                                                        <input type="file" name="bukti_mitigasi[]" multiple
                                                            data-max-files="5"
                                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                                            class="{{ $fieldClass }}">
                                                    </label>
                                                    <div class="md:col-span-2">
                                                        <button type="submit"
                                                            class="inline-flex h-8 items-center rounded-lg bg-[#005FAC] px-4 text-xs font-semibold text-white hover:bg-[#004b8a]">Kirim
                                                            Pengajuan Ulang</button>
                                                    </div>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('progres.update', $p) }}"
                                                    enctype="multipart/form-data" data-quill-form
                                                    class="grid gap-3 rounded-lg border border-slate-200 bg-white p-3.5 text-sm md:grid-cols-2">
                                                    @csrf @method('PUT')
                                                    <label class="block text-xs font-medium text-slate-600">Bulan
                                                        <select name="bulan" required class="{{ $fieldClass }}">
                                                            @foreach ($daftarBulan as $n => $nama)
                                                                <option value="{{ $n }}"
                                                                    @selected((int) $p->bulan === $n)>{{ $nama }} (TW
                                                                    {{ $romawiTw[(int) ceil($n / 3)] }})</option>
                                                            @endforeach
                                                        </select>
                                                    </label>
                                                    <label class="block text-xs font-medium text-slate-600">Tahun
                                                        <input type="number" name="tahun" min="2020"
                                                            max="2100" value="{{ $p->tahun }}" required
                                                            class="{{ $fieldClass }}">
                                                    </label>
                                                    <div class="min-w-0 md:col-span-2">
                                                        <p class="mb-1 text-xs font-medium text-slate-600">Deskripsi
                                                            progres</p>
                                                        <div class="overflow-hidden rounded-lg bg-white">
                                                            <div data-quill-editor data-quill-name="deskripsi_progres"
                                                                data-quill-label="Deskripsi progres mitigasi"
                                                                data-quill-initial="{{ base64_encode($p->deskripsi_progres) }}"
                                                                data-quill-placeholder="Tuliskan progres mitigasi…"
                                                                class="min-h-[84px] [&_.ql-editor]:min-h-[84px]"></div>
                                                        </div>
                                                        <p data-quill-error role="alert"
                                                            class="mt-1 hidden text-xs text-red-600">Deskripsi progres
                                                            wajib diisi.</p>
                                                    </div>
                                                    <label
                                                        class="block text-xs font-medium text-slate-600 md:col-span-2">Bukti
                                                        pendukung
                                                        {{ auth()->user()->isPrivileged() ? '(opsional)' : '(wajib)' }}
                                                        <input type="file" name="bukti_mitigasi[]" multiple
                                                            data-max-files="5"
                                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                                            @required(!auth()->user()->isPrivileged()) class="{{ $fieldClass }}">
                                                    </label>
                                                    <div class="md:col-span-2">
                                                        <button type="submit"
                                                            class="inline-flex h-8 items-center rounded-lg bg-[#005FAC] px-4 text-xs font-semibold text-white hover:bg-[#004b8a]">
                                                            {{ auth()->user()->isPrivileged() ? 'Simpan' : 'Ajukan Ubah' }}
                                                        </button>
                                                    </div>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">Belum ada progres tercatat.</p>
                                @endforelse
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-sm text-slate-500">
                        Belum ada rencana mitigasi.</p>
                @endforelse
            </div>

            {{-- Form Kirim Progres Mitigasi Sekaligus (1 Tombol Kirim | Rencana Kosong Tidak Dikirim) --}}
            @if ($terkunciFormulir)
                <div
                    class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FAB715] bg-amber-50/70 p-4 text-xs text-amber-950">
                    <div>
                        <div class="font-bold text-[#005FAC]">Pengisian Progres Mitigasi Dikunci</div>
                        <p class="mt-0.5">Formulir Mitigasi Risiko untuk kejadian ini berstatus
                            <strong>{{ $statusFormulirLabel }}</strong>. Bidang wajib melengkapi Formulir Mitigasi dan
                            menunggu persetujuan Admin sebelum melaporkan progres bulanan.</p>
                    </div>
                    <a href="{{ route('formulir-mitigasi.index', ['tahun' => $risiko->tahun]) }}"
                        class="inline-flex h-9 shrink-0 items-center rounded-lg bg-[#005FAC] px-4 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                        Lengkapi Formulir Mitigasi &rarr;
                    </a>
                </div>
            @elseif ($risiko->rencana->isNotEmpty())
                <form method="POST" action="{{ route('progres.store-batch', $risiko) }}" enctype="multipart/form-data"
                    data-quill-form data-batch-progres-form
                    class="mt-6 space-y-4 rounded-2xl border border-[#005FAC]/20 bg-[#005FAC]/[0.03] p-5 text-sm">
                    @csrf
                    <div class="flex flex-wrap items-end justify-between gap-3 border-b border-slate-200/80 pb-3.5">
                        <div>
                            <h3 class="text-sm font-bold text-[#005FAC]">Tambah Progres Mitigasi Bulanan</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Isi hanya rencana yang memiliki progres bulan ini.
                                Kolom yang kosong tidak akan dikirim ke database.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <label class="text-xs font-medium text-slate-600">
                                Bulan
                                <select name="bulan" required
                                    class="ml-1.5 h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                    @foreach ($daftarBulan as $n => $nama)
                                        <option value="{{ $n }}" @selected($bulanAktifInput === $n)>
                                            {{ $nama }} (TW {{ $romawiTw[(int) ceil($n / 3)] }})</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-xs font-medium text-slate-600">
                                Tahun
                                <input type="number" name="tahun" min="2020" max="2100"
                                    value="{{ $risiko->tahun }}" required
                                    class="ml-1.5 h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                            </label>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @foreach ($risiko->rencana as $rencana)
                            <div class="rounded-xl border border-slate-200 bg-white p-4"
                                data-batch-row="{{ $rencana->id }}">
                                <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="text-xs font-bold text-[#005FAC]">Rencana
                                        #{{ $rencana->nomor_rencana ?? $loop->iteration }}</span>
                                    <span
                                        class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($rencana->deskripsi_rencana), 85) }}</span>
                                </div>
                                <div class="overflow-hidden rounded-lg bg-white">
                                    <div id="progres-store-editor-{{ $rencana->id }}" data-quill-editor
                                        data-quill-optional="true"
                                        data-quill-name="progres_items[{{ $rencana->id }}][deskripsi_progres]"
                                        data-quill-label="Progres Rencana #{{ $rencana->nomor_rencana ?? $loop->iteration }}"
                                        data-quill-placeholder="Kosongkan jika belum ada progres pada bulan ini…"
                                        class="min-h-[76px] [&_.ql-editor]:min-h-[76px]"></div>
                                </div>
                                <div class="mt-2.5">
                                    <label class="block text-xs font-medium text-slate-600">
                                        Bukti pendukung (wajib jika progres diisi, maks. 5 file)
                                        <input type="file"
                                            name="progres_items[{{ $rencana->id }}][bukti_mitigasi][]" multiple
                                            data-max-files="5" data-batch-bukti="{{ $rencana->id }}"
                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                    </label>
                                    <p data-batch-row-error="{{ $rencana->id }}" role="alert"
                                        class="mt-1 hidden text-xs font-medium text-red-600"></p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p data-batch-error role="alert"
                        class="hidden rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-700"></p>

                    <div class="flex items-center justify-end">
                        <button type="submit"
                            class="inline-flex h-10 items-center rounded-lg bg-[#005FAC] px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#004b8a]">
                            Kirim Progres Mitigasi
                        </button>
                    </div>
                </form>
            @endif
        </section>

        {{-- 4. Loss Event Database (LED) --}}
        <section data-section-panel="led" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-[#005FAC]">Loss Event Database (LED)</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pencatatan kejadian risiko pada periode evaluasi. Pengajuan bidang
                    wajib disertai bukti.</p>
            </div>

            <details class="mt-4">
                <summary class="inline-flex cursor-pointer text-sm font-semibold text-[#005FAC] hover:underline">+ Catat
                    Kejadian LED</summary>
                <form method="POST" action="{{ route('kejadian-led.store', $risiko) }}" enctype="multipart/form-data"
                    class="mt-3 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm md:grid-cols-2">
                    @csrf
                    <label class="block text-xs font-medium text-slate-600">Waktu kejadian<input type="datetime-local"
                            name="terjadi_pada" required max="{{ now()->format('Y-m-d\TH:i') }}"
                            class="{{ $fieldClass }}"></label>
                    <label class="block text-xs font-medium text-slate-600">Waktu pelaporan (opsional)<input
                            type="datetime-local" name="dilaporkan_pada" max="{{ now()->format('Y-m-d\TH:i') }}"
                            class="{{ $fieldClass }}"></label>
                    <div class="md:col-span-2">
                        <input type="hidden" name="kejadian_luar_biasa" value="0">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700"><input type="checkbox"
                                name="kejadian_luar_biasa" value="1" class="accent-[#005FAC]"> Kejadian luar biasa
                            (KLB)</label>
                    </div>
                    <label class="block text-xs font-medium text-slate-600 md:col-span-2">Uraian kejadian
                        <textarea name="uraian_kejadian" rows="2" required class="{{ $fieldClass }}"></textarea>
                    </label>
                    <label class="block text-xs font-medium text-slate-600">Dampak
                        <textarea name="dampak" rows="2" required class="{{ $fieldClass }}"></textarea>
                    </label>
                    <label class="block text-xs font-medium text-slate-600">Tindakan mitigasi
                        <textarea name="tindakan_mitigasi" rows="2" class="{{ $fieldClass }}"></textarea>
                    </label>
                    <label class="block text-xs font-medium text-slate-600 md:col-span-2">Kondisi setelah mitigasi
                        <textarea name="kondisi_setelah_mitigasi" rows="2" class="{{ $fieldClass }}"></textarea>
                    </label>
                    @unless (auth()->user()->isPrivileged())
                        <label class="block text-xs font-medium text-slate-600 md:col-span-2">Bukti kejadian
                            (PDF/gambar/dokumen, maks. 10 MB)
                            <input type="file" name="bukti_kejadian" required
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="{{ $fieldClass }}">
                        </label>
                    @endunless
                    <div class="md:col-span-2"><button
                            class="rounded-lg bg-[#005FAC] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan
                            Kejadian</button></div>
                </form>
            </details>

            <div class="mt-4 space-y-3">
                @forelse ($risiko->kejadianLed as $kejadian)
                    <article class="rounded-lg border border-slate-200 p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-semibold text-slate-900">
                                {{ $kejadian->terjadi_pada->format('d/m/Y H:i') }}
                                <span class="font-normal text-slate-500">·
                                    {{ $statusLabel[$kejadian->status_verifikasi] ?? $kejadian->status_verifikasi }}</span>
                                @if ($kejadian->kejadian_luar_biasa)
                                    <span @class([
                                        'font-medium',
                                        'text-red-700' => $kejadian->terlambatDilaporkan(),
                                        'text-slate-600' => !$kejadian->terlambatDilaporkan(),
                                    ])>
                                        · KLB
                                        ({{ $kejadian->dilaporkan_pada ? ($kejadian->terlambatDilaporkan() ? 'Terlambat' : 'Tepat waktu') : ($kejadian->terlambatDilaporkan() ? 'Terlambat dilaporkan' : 'Belum dilaporkan') }})
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($kejadian->bukti_path)
                                    <a class="{{ $btnBuktiClass }}"
                                        href="{{ route('kejadian-led.evidence', $kejadian) }}">Lihat Bukti</a>
                                @endif
                                @if (auth()->user()->isPrivileged() && $kejadian->bukti_path && $kejadian->status_verifikasi === 'pending')
                                    <form method="POST" action="{{ route('kejadian-led.verify', $kejadian) }}">
                                        @csrf
                                        <button name="status_verifikasi" value="approved"
                                            class="{{ $btnSetujuClass }}">Setuju</button>
                                    </form>
                                    <button type="button" data-reject-trigger
                                        data-reject-action="{{ route('kejadian-led.verify', $kejadian) }}"
                                        data-reject-field="catatan_verifikasi"
                                        data-reject-title="Tolak Bukti Kejadian LED"
                                        class="{{ $btnTolakClass }}">Tolak</button>
                                @endif
                                <form method="POST" action="{{ route('kejadian-led.destroy', $kejadian) }}"
                                    onsubmit="return confirm('Hapus kejadian ini?')">
                                    @csrf @method('DELETE')
                                    <button
                                        class="font-medium text-red-700 hover:underline">{{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}</button>
                                </form>
                            </div>
                        </div>

                        <p class="mt-2 text-slate-800">{{ $kejadian->uraian_kejadian }}</p>
                        <p class="mt-1 text-slate-600">Dampak: {{ $kejadian->dampak }}</p>
                        @if ($kejadian->tindakan_mitigasi)
                            <p class="mt-1 text-slate-600">Mitigasi: {{ $kejadian->tindakan_mitigasi }}</p>
                        @endif
                        @if ($kejadian->kondisi_setelah_mitigasi)
                            <p class="mt-1 text-slate-600">Kondisi setelah mitigasi:
                                {{ $kejadian->kondisi_setelah_mitigasi }}</p>
                        @endif
                        @if ($kejadian->catatan_verifikasi)
                            <p class="mt-1 text-xs font-medium text-red-700">Catatan validasi:
                                {{ $kejadian->catatan_verifikasi }}</p>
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
                <p class="mt-0.5 text-xs text-slate-500">Penetapan rekomendasi dan proyeksi level risiko triwulanan oleh
                    Admin atau SKKI.</p>
            </div>

            @if (auth()->user()->isPrivileged())
                <form method="POST" action="{{ route('rekomendasi.store', $risiko) }}"
                    class="mt-4 grid gap-3 text-sm md:grid-cols-4">
                    @csrf
                    <label class="block text-xs font-medium text-slate-600">Triwulan rekomendasi
                        <select name="triwulan" required class="{{ $fieldClass }}">
                            @foreach ([1 => 'Triwulan I', 2 => 'Triwulan II', 3 => 'Triwulan III', 4 => 'Triwulan IV'] as $noTw => $labelTw)
                                <option value="{{ $noTw }}" @selected((int) old('triwulan', $triwulanRekomendasiBerikutnya) === $noTw)>{{ $labelTw }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-xs font-medium text-slate-600">Tahun rekomendasi
                        <input type="number" name="tahun" min="2020" max="2100" required
                            value="{{ old('tahun', $tahunRekomendasiBerikutnya) }}" class="{{ $fieldClass }}">
                    </label>
                    <label class="block text-xs font-medium text-slate-600">Level kemungkinan (opsional)
                        <select name="rekomendasi_level_kemungkinan" class="{{ $fieldClass }}">
                            <option value="">Tidak diisi</option>
                            @for ($i = 1; $i <= 5; $i++)
                                <option value="{{ $i }}" @selected(old('rekomendasi_level_kemungkinan') == $i)>{{ $i }}
                                </option>
                            @endfor
                        </select>
                    </label>
                    <label class="block text-xs font-medium text-slate-600">Level dampak (opsional)
                        <select name="rekomendasi_level_dampak" class="{{ $fieldClass }}">
                            <option value="">Tidak diisi</option>
                            @for ($i = 1; $i <= 5; $i++)
                                <option value="{{ $i }}" @selected(old('rekomendasi_level_dampak') == $i)>{{ $i }}
                                </option>
                            @endfor
                        </select>
                    </label>
                    <label class="block text-xs font-medium text-slate-600 md:col-span-4">Uraian rekomendasi
                        <textarea name="deskripsi_rekomendasi" rows="2" required class="{{ $fieldClass }}">{{ old('deskripsi_rekomendasi') }}</textarea>
                    </label>
                    <div class="md:col-span-4">
                        <button
                            class="rounded-lg bg-[#005FAC] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#004b8a]">Simpan
                            Rekomendasi</button>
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
                                            ({{ $rekomendasi->rekomendasi_level_kemungkinan }} ×
                                            {{ $rekomendasi->rekomendasi_level_dampak }} =
                                            {{ $rekomendasi->rekomendasi_besaran }})
                                        </span>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('rekomendasi.destroy', $rekomendasi) }}"
                                    onsubmit="return confirm('Hapus rekomendasi ini?')">
                                    @csrf @method('DELETE')
                                    <button
                                        class="text-xs font-medium text-red-700 hover:underline">{{ auth()->user()->isPrivileged() ? 'Hapus' : 'Ajukan Hapus' }}</button>
                                </form>
                            </div>
                            <p class="mt-2 text-slate-700">{{ $rekomendasi->deskripsi_rekomendasi }}</p>
                            <details class="mt-3 border-t border-slate-100 pt-2">
                                <summary
                                    class="inline-flex cursor-pointer text-xs font-semibold text-[#005FAC] hover:underline">
                                    {{ auth()->user()->isPrivileged() ? 'Ubah rekomendasi' : 'Ajukan perubahan rekomendasi' }}
                                </summary>
                                <form method="POST" action="{{ route('rekomendasi.update', $rekomendasi) }}"
                                    class="mt-2 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 md:grid-cols-4">
                                    @csrf @method('PUT')
                                    <label class="block text-xs font-medium text-slate-600">Triwulan
                                        <select name="triwulan" required class="{{ $fieldClass }}">
                                            @foreach ([1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'] as $nomor => $nama)
                                                <option value="{{ $nomor }}" @selected((int) $rekomendasi->triwulan === $nomor)>
                                                    Triwulan {{ $nama }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600">Tahun<input type="number"
                                            name="tahun" min="2020" max="2100"
                                            value="{{ $rekomendasi->tahun }}" required
                                            class="{{ $fieldClass }}"></label>
                                    <label class="block text-xs font-medium text-slate-600">Level kemungkinan
                                        <select name="rekomendasi_level_kemungkinan" class="{{ $fieldClass }}">
                                            <option value="">Tidak diisi</option>
                                            @for ($i = 1; $i <= 5; $i++)
                                                <option value="{{ $i }}" @selected((int) $rekomendasi->rekomendasi_level_kemungkinan === $i)>
                                                    {{ $i }}</option>
                                            @endfor
                                        </select>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600">Level dampak
                                        <select name="rekomendasi_level_dampak" class="{{ $fieldClass }}">
                                            <option value="">Tidak diisi</option>
                                            @for ($i = 1; $i <= 5; $i++)
                                                <option value="{{ $i }}" @selected((int) $rekomendasi->rekomendasi_level_dampak === $i)>
                                                    {{ $i }}</option>
                                            @endfor
                                        </select>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600 md:col-span-4">Uraian
                                        rekomendasi
                                        <textarea name="deskripsi_rekomendasi" rows="2" required class="{{ $fieldClass }}">{{ $rekomendasi->deskripsi_rekomendasi }}</textarea>
                                    </label>
                                    <div class="md:col-span-4"><button
                                            class="rounded-lg bg-[#005FAC] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#004b8a]">{{ auth()->user()->isPrivileged() ? 'Simpan Perubahan' : 'Ajukan Perubahan' }}</button>
                                    </div>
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
                <p class="mt-0.5 text-xs text-slate-500">Catatan otomatis untuk setiap data yang ditolak, diubah, dihapus,
                    atau diajukan ulang beserta tanggalnya.</p>
            </div>
            <div class="mt-3 divide-y divide-slate-100 text-xs">
                @forelse ($risiko->riwayatPerubahan as $log)
                    <div class="py-3">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="font-semibold text-slate-900">{{ $log->label_aksi }} ·
                                {{ $log->ringkasan }}</span>
                            <span class="text-slate-500">{{ $log->terjadi_pada?->format('d/m/Y H:i') }} ·
                                {{ $log->pelaku?->name ?? 'Sistem' }}</span>
                        </div>
                        @if ($log->alasan)
                            <p class="mt-1 text-red-700">Alasan: {{ $log->alasan }}</p>
                        @endif
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-500">Belum ada riwayat penolakan, perubahan, atau penghapusan pada
                        risiko ini.</p>
                @endforelse
            </div>
        </section>
    </div>

    @include('partials.reject_modal')

    <script>
        (function() {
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
                        const name = panel.getAttribute('data-section-panel');
                        const show = target === 'all' ||
                            (target === 'kewajiban' && (name === 'mitigasi' || name === 'iru')) ||
                            name === target;
                        panel.classList.toggle('hidden', !show);
                    });
                };

                tabs.forEach((btn) => {
                    btn.addEventListener('click', () => setActiveTab(btn.getAttribute('data-section-tab')));
                });

                const tablist = document.querySelector('[data-default-tab]');
                if (tablist) {
                    setActiveTab(tablist.getAttribute('data-default-tab') || 'all');
                }
            }
        })();

        (function() {
            const hints = {
                minimize: 'Minimize: isi Batas Aman (BM) dan Batas Atas (BA). Semakin kecil nilai aktual, semakin aman.',
                maximize: 'Maximize: isi Batas Aman (BM) dan Batas Bawah (BB). Semakin besar nilai aktual, semakin aman.',
                stabilize: 'Stabilize: isi BM Atas (A), BM Bawah (B), Batas Atas (BA), dan Batas Bawah (BB). Nilai aktual dijaga pada rentang aman.'
            };

            function syncIruForm(form) {
                if (!form) return;
                const select = form.querySelector('[data-polarisasi-select]');
                if (!select) return;
                const mode = (select.value || 'minimize').trim().toLowerCase();
                const hintEl = form.querySelector('[data-polarisasi-hint]');
                if (hintEl) {
                    hintEl.textContent = hints[mode] || '';
                }

                form.querySelectorAll('[data-iru-field]').forEach((wrapper) => {
                    const allowed = (wrapper.getAttribute('data-iru-field') || '')
                        .split(',')
                        .map((item) => item.trim().toLowerCase())
                        .filter(Boolean);
                    const visible = allowed.includes(mode);

                    wrapper.classList.toggle('hidden', !visible);
                    wrapper.classList.toggle('block', visible);
                    wrapper.hidden = !visible;
                    wrapper.style.display = visible ? '' : 'none';

                    wrapper.querySelectorAll('input, select, textarea').forEach((input) => {
                        input.disabled = !visible;
                        input.required = visible;
                    });
                });
            }

            function syncAllIruForms() {
                document.querySelectorAll('[data-iru-form]').forEach((form) => syncIruForm(form));
            }

            document.addEventListener('change', (event) => {
                const select = event.target.closest('[data-polarisasi-select]');
                if (!select) return;
                syncIruForm(select.closest('[data-iru-form]'));
            });

            document.querySelectorAll('details').forEach((detailsEl) => {
                detailsEl.addEventListener('toggle', () => {
                    if (detailsEl.open) {
                        detailsEl.querySelectorAll('[data-iru-form]').forEach((form) => syncIruForm(
                            form));
                    }
                });
            });

            syncAllIruForms();
        })();

        (function() {
            if (typeof Quill === 'undefined') return;

            const Link = Quill.import('formats/link');
            const originalSanitize = Link.sanitize;

            Link.sanitize = function(url) {
                const trimmed = (url || '').trim();
                if (!trimmed) return 'about:blank';

                const normalized = /^https?:\/\//i.test(trimmed) ?
                    trimmed :
                    (/^[a-z0-9.-]+\.[a-z]{2,}/i.test(trimmed) ? 'https://' + trimmed : trimmed);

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
                [{
                    list: 'ordered'
                }, {
                    list: 'bullet'
                }]
            ];

            document.querySelectorAll('form[data-iru-monthly-form]').forEach((form) => {
                const monthSel = form.querySelector('[data-iru-month-select]');
                const dateInput = form.querySelector('[data-iru-date-input]');
                const year = parseInt(form.getAttribute('data-iru-year') || String(new Date().getFullYear()),
                    10);
                if (!monthSel || !dateInput) return;

                const syncDate = () => {
                    const m = parseInt(monthSel.value || '1', 10);
                    const today = new Date();
                    const lastDay = new Date(year, m, 0).getDate();
                    let day = lastDay;
                    if (year === today.getFullYear() && m === (today.getMonth() + 1)) {
                        day = Math.min(today.getDate(), lastDay);
                    }
                    const mm = String(m).padStart(2, '0');
                    const dd = String(day).padStart(2, '0');
                    dateInput.value = `${year}-${mm}-${dd}`;
                };

                monthSel.addEventListener('change', syncDate);
                if (!dateInput.value) syncDate();
            });

            document.querySelectorAll('[data-toggle-target]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = btn.getAttribute('data-toggle-target');
                    const panel = targetId ? document.getElementById(targetId) : null;
                    if (panel) panel.classList.toggle('hidden');
                });
            });

            document.querySelectorAll('form[data-quill-form]').forEach((form) => {
                const isBatchForm = form.hasAttribute('data-batch-progres-form');
                const editors = [];

                form.querySelectorAll('[data-quill-editor]').forEach((el) => {
                    const fieldName = el.getAttribute('data-quill-name');
                    const isOptional = el.getAttribute('data-quill-optional') === 'true';
                    const placeholder = el.getAttribute('data-quill-placeholder') || '';
                    const errorEl = el.closest('[data-quill-form]')?.querySelector(
                    '[data-quill-error]');
                    const rowEl = el.closest('[data-batch-row]');
                    const rowId = rowEl ? rowEl.getAttribute('data-batch-row') : null;
                    const initialHTML = el.getAttribute('data-quill-initial');

                    const quill = new Quill(el, {
                        theme: 'snow',
                        placeholder,
                        modules: {
                            toolbar: toolbarOptions
                        },
                    });

                    quill.root.setAttribute('aria-label', el.getAttribute('data-quill-label') ||
                        fieldName);
                    quill.root.setAttribute('aria-required', isOptional ? 'false' : 'true');

                    if (initialHTML !== null) {
                        const bytes = Uint8Array.from(atob(initialHTML), (character) => character
                            .charCodeAt(0));
                        quill.clipboard.dangerouslyPasteHTML(new TextDecoder().decode(bytes));
                    }

                    quill.on('text-change', () => {
                        const isEmpty = quill.getText().trim().length === 0;
                        if (!isEmpty) {
                            if (errorEl) errorEl.classList.add('hidden');
                            quill.root.setAttribute('aria-invalid', 'false');
                            const batchErr = form.querySelector('[data-batch-error]');
                            if (batchErr) batchErr.classList.add('hidden');
                        }
                    });

                    editors.push({
                        quill,
                        fieldName,
                        errorEl,
                        isOptional,
                        rowId
                    });
                });

                form.addEventListener('submit', (event) => {
                    if (isBatchForm) {
                        const batchErr = form.querySelector('[data-batch-error]');
                        if (batchErr) batchErr.classList.add('hidden');

                        let filledCount = 0;
                        let missingFile = false;

                        editors.forEach(({
                            quill,
                            rowId
                        }) => {
                            const isEmpty = quill.getText().trim().length === 0;
                            const fileInput = rowId ? form.querySelector('[data-batch-bukti="' +
                                rowId + '"]') : null;
                            const rowErr = rowId ? form.querySelector(
                                '[data-batch-row-error="' + rowId + '"]') : null;
                            if (rowErr) rowErr.classList.add('hidden');

                            if (isEmpty) {
                                if (fileInput) fileInput.disabled = true;
                            } else {
                                filledCount++;
                                if (fileInput) {
                                    fileInput.disabled = false;
                                    if (!fileInput.files || fileInput.files.length === 0) {
                                        missingFile = true;
                                        if (rowErr) {
                                            rowErr.textContent =
                                                'Unggah bukti pendukung untuk rencana yang diisi.';
                                            rowErr.classList.remove('hidden');
                                        }
                                    }
                                }
                            }
                        });

                        if (filledCount === 0) {
                            event.preventDefault();
                            editors.forEach(({
                                rowId
                            }) => {
                                const fileInput = rowId ? form.querySelector(
                                    '[data-batch-bukti="' + rowId + '"]') : null;
                                if (fileInput) fileInput.disabled = false;
                            });
                            if (batchErr) {
                                batchErr.textContent =
                                    'Isi minimal satu progres rencana mitigasi sebelum mengirim.';
                                batchErr.classList.remove('hidden');
                            }
                            return;
                        }

                        if (missingFile) {
                            event.preventDefault();
                            editors.forEach(({
                                rowId
                            }) => {
                                const fileInput = rowId ? form.querySelector(
                                    '[data-batch-bukti="' + rowId + '"]') : null;
                                if (fileInput) fileInput.disabled = false;
                            });
                            return;
                        }

                        return;
                    }

                    let valid = true;
                    let firstEmptyEditor = null;
                    editors.forEach(({
                        quill,
                        errorEl
                    }) => {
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
                    editors.forEach(({
                        quill,
                        fieldName,
                        isOptional
                    }) => {
                        const isEmpty = quill.getText().trim().length === 0;
                        if (isOptional && isEmpty) {
                            event.formData.delete(fieldName);
                            return;
                        }
                        const html = typeof quill.getSemanticHTML === 'function' ?
                            quill.getSemanticHTML() :
                            quill.root.innerHTML;
                        event.formData.set(fieldName, html);
                    });
                });
            });
        })();

        (function() {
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
                    ta.className =
                        'mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none';

                    wrap.appendChild(ta);
                    container.appendChild(wrap);
                }
            };

            countInput.addEventListener('input', renderFields);
            renderFields();
        })();

        (function() {
            document.addEventListener('change', (event) => {
                const input = event.target.closest('input[type="file"][data-max-files]');
                if (!input) return;
                const max = parseInt(input.getAttribute('data-max-files') || '5', 10);
                if (input.files && input.files.length > max) {
                    alert('Maksimal ' + max + ' file bukti pendukung yang dapat diunggah sekaligus.');
                    input.value = '';
                }
            });
        })();
    </script>
@endsection
