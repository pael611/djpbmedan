@extends('layouts.app')
@section('title', auth()->user()->isKepalaBidang() ? 'Validasi Kepala Bidang' : 'Persetujuan & Final Approval')
@section('content')
    @php
        $isKabid = auth()->user()->isKepalaBidang();
        $btnLabelSetuju = $isKabid ? 'Validasi & Teruskan ke Admin' : 'Setuju (Final)';
        $richTextClass = 'rich-text-content mt-2 break-words text-sm leading-relaxed text-slate-800 [&_p]:mb-1 [&_ol]:my-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:my-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_li]:pl-1 [&_a]:break-all [&_a]:text-[#005FAC] [&_a]:underline [&_strong]:font-semibold [&_b]:font-semibold [&_em]:italic [&_i]:italic';
        $btnBuktiClass = 'inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50';
        $btnSetujuClass = 'inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-700 px-4 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-800';
        $btnTolakClass = 'inline-flex h-9 items-center gap-1.5 rounded-lg border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition hover:bg-red-50';

        $pendingPermintaanCount = $permintaan->getCollection()->filter(
            fn ($item) => $isKabid ? $item->status === 'pending_kabid' : $item->status === 'pending'
        )->count();

        $totalAntreanAktif = ($isKabid ? $pendingFormulir->total() : 0)
            + $pendingPlans->total()
            + $pendingProgress->total()
            + (! $isKabid ? $pendingIru->total() : 0)
            + $pendingPermintaanCount;
    @endphp

    <div class="space-y-5">
        {{-- Header & Alur 2 Tahap --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">
                        {{ $isKabid ? 'Validasi Kepala Bidang' : 'Persetujuan & Final Approval Admin' }}
                    </h1>
                    <p class="mt-1 max-w-3xl text-sm text-slate-600">
                        @if ($isKabid)
                            Periksa usulan rencana, progres bulanan, serta rincian perubahan atau penghapusan dari PIC bidang Anda. Setelah Anda validasi, usulan diteruskan ke Admin untuk pengesahan akhir.
                        @else
                            Tinjau rincian usulan yang telah divalidasi Kepala Bidang, laporan aktual IRU, serta permintaan ubah atau hapus agar perubahan resmi tercatat dan tersimpan dalam log riwayat.
                        @endif
                    </p>
                </div>
                <div class="rounded-xl border border-blue-100 bg-blue-50/70 px-4 py-2.5 text-right">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-blue-700">Total Menunggu Tindakan</p>
                    <p class="mt-0.5 text-2xl font-bold text-[#005FAC]">{{ $totalAntreanAktif }}</p>
                </div>
            </div>

            {{-- Stepper Alur Governance --}}
            <div class="mt-4 grid grid-cols-1 gap-2 border-t border-slate-100 pt-4 sm:grid-cols-3">
                <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">1</span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800">PIC Bidang Mengajukan</p>
                        <p class="truncate text-[11px] text-slate-500">Input baru, usulan ubah, atau hapus</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-xl border px-3.5 py-2.5 {{ $isKabid ? 'border-[#005FAC] bg-blue-50/80' : 'border-emerald-200 bg-emerald-50/50' }}">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $isKabid ? 'bg-[#005FAC] text-white' : 'bg-emerald-600 text-white' }}">2</span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold {{ $isKabid ? 'text-[#005FAC]' : 'text-emerald-800' }}">
                            Validasi Kepala Bidang {{ $isKabid ? '(Tahap Anda)' : '' }}
                        </p>
                        <p class="truncate text-[11px] text-slate-600">Cek kelengkapan & rincian perubahan</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-xl border px-3.5 py-2.5 {{ ! $isKabid ? 'border-[#005FAC] bg-blue-50/80' : 'border-slate-200 bg-slate-50/70' }}">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ ! $isKabid ? 'bg-[#005FAC] text-white' : 'bg-slate-200 text-slate-700' }}">3</span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold {{ ! $isKabid ? 'text-[#005FAC]' : 'text-slate-800' }}">
                            Final Approval Admin {{ ! $isKabid ? '(Tahap Anda)' : '' }}
                        </p>
                        <p class="truncate text-[11px] text-slate-600">Pengesahan resmi & catat log audit</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab Navigasi Cepat (Ramah Orang Awam) --}}
        <div class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200 bg-white p-2.5 shadow-xs" role="tablist" aria-label="Filter kategori persetujuan">
            <button type="button" data-filter-tab="all"
                class="filter-tab inline-flex items-center gap-2 rounded-xl bg-[#005FAC] px-3.5 py-2 text-xs font-semibold text-white transition">
                <span>Semua Antrean</span>
                <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px] font-bold">{{ $totalAntreanAktif }}</span>
            </button>

            @if ($isKabid)
                <button type="button" data-filter-tab="antrean-formulir"
                    class="filter-tab inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                    <span>Formulir Mitigasi</span>
                    <span class="rounded-full {{ $pendingFormulir->total() > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }} px-2 py-0.5 text-[11px] font-bold">{{ $pendingFormulir->total() }}</span>
                </button>
            @endif

            <button type="button" data-filter-tab="antrean-rencana"
                class="filter-tab inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                <span>Rencana Mitigasi</span>
                <span class="rounded-full {{ $pendingPlans->total() > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }} px-2 py-0.5 text-[11px] font-bold">{{ $pendingPlans->total() }}</span>
            </button>

            <button type="button" data-filter-tab="antrean-progres"
                class="filter-tab inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                <span>Progres Bulanan</span>
                <span class="rounded-full {{ $pendingProgress->total() > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }} px-2 py-0.5 text-[11px] font-bold">{{ $pendingProgress->total() }}</span>
            </button>

            @if (! $isKabid)
                <button type="button" data-filter-tab="antrean-iru"
                    class="filter-tab inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                    <span>Laporan IRU</span>
                    <span class="rounded-full {{ $pendingIru->total() > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }} px-2 py-0.5 text-[11px] font-bold">{{ $pendingIru->total() }}</span>
                </button>
            @endif

            <button type="button" data-filter-tab="antrean-permintaan"
                class="filter-tab inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                <span>Usulan Ubah & Hapus</span>
                <span class="rounded-full {{ $pendingPermintaanCount > 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-500' }} px-2 py-0.5 text-[11px] font-bold">{{ $pendingPermintaanCount }}</span>
            </button>

            <button type="button" data-filter-tab="riwayat-log"
                class="filter-tab inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                <span>Log Riwayat</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">{{ $riwayatTerbaru->count() }}</span>
            </button>
        </div>

        {{-- 0. Validasi Formulir Mitigasi (Khusus Antrean Kepala Bidang) --}}
        @if ($isKabid)
            <section id="antrean-formulir" data-filter-section="antrean-formulir" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-[#005FAC]">Antrean Formulir Mitigasi</h2>
                        <p class="text-xs text-slate-500">Pengisian formulir awal oleh PIC bidang sebelum rencana & progres dapat diisi.</p>
                    </div>
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-[#005FAC]">{{ $pendingFormulir->total() }} menunggu</span>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse ($pendingFormulir as $fm)
                        <article class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 text-sm">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <strong class="text-slate-900">{{ $fm->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ \Illuminate\Support\Str::limit($fm->risiko->kejadian_risiko, 90) }}</strong>
                                <span class="text-xs text-slate-500">Diisi oleh {{ $fm->pengisi?->name ?? 'PIC Bidang' }}</span>
                            </div>
                            <div class="mt-2 rounded-lg border border-slate-200/80 bg-white p-3">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Rencana Aksi</p>
                                <div class="mt-1 whitespace-pre-line text-xs text-slate-800">{{ $fm->rencana_aksi }}</div>
                                <p class="mt-2 text-xs text-slate-600">
                                    Opsi: <strong class="text-slate-800">{{ $fm->opsi_mitigasi }}</strong> · Output: <strong class="text-slate-800">{{ $fm->output }}</strong> · Target: <strong class="text-slate-800">{{ $fm->target }}</strong>
                                </p>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                                <form method="POST" action="{{ route('formulir-mitigasi.verify', $fm) }}">
                                    @csrf
                                    <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">{{ $btnLabelSetuju }}</button>
                                </form>
                                <button type="button" data-reject-trigger
                                    data-reject-action="{{ route('formulir-mitigasi.verify', $fm) }}"
                                    data-reject-field="catatan_verifikasi"
                                    data-reject-title="Tolak Formulir Mitigasi"
                                    class="{{ $btnTolakClass }}">
                                    Tolak
                                </button>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-5 text-center text-sm text-slate-500">Tidak ada formulir mitigasi yang menunggu validasi Kepala Bidang.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $pendingFormulir->links() }}</div>
            </section>
        @endif

        {{-- 1. Validasi Rencana Mitigasi --}}
        <section id="antrean-rencana" data-filter-section="antrean-rencana" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">
                        {{ $isKabid ? 'Antrean Rencana Mitigasi (Tahap Validasi Kepala Bidang)' : 'Antrean Rencana Mitigasi (Siap Final Approval Admin)' }}
                    </h2>
                    <p class="text-xs text-slate-500">Rencana mitigasi baru yang diajukan untuk pelaksanaan penanganan risiko.</p>
                </div>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-[#005FAC]">{{ $pendingPlans->total() }} menunggu</span>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingPlans as $rencana)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $rencana->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ \Illuminate\Support\Str::limit($rencana->risiko->kejadian_risiko, 85) }}</strong>
                            <span class="text-xs text-slate-500">Rencana #{{ $rencana->nomor_rencana ?? $rencana->id }} · {{ $rencana->user?->name ?? 'PIC Bidang' }}</span>
                        </div>
                        @if (! $isKabid && $rencana->disetujuiKabidOleh)
                            <p class="mt-1.5 inline-flex items-center gap-1.5 rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                Divalidasi Kepala Bidang: {{ $rencana->disetujuiKabidOleh->name }} ({{ $rencana->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                            </p>
                        @endif
                        <div class="mt-2 rounded-lg border border-slate-200/80 bg-white p-3">
                            <div class="{{ $richTextClass }} mt-0">{!! $rencana->deskripsi_rencana !!}</div>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            @if ($rencana->bukti_path)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('rencana.evidence', $rencana) }}">Lihat Bukti Rencana</a>
                            @endif
                            <form method="POST" action="{{ route('rencana.verify', $rencana) }}">
                                @csrf
                                <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">{{ $btnLabelSetuju }}</button>
                            </form>
                            <button type="button" data-reject-trigger
                                data-reject-action="{{ route('rencana.verify', $rencana) }}"
                                data-reject-field="catatan_verifikasi"
                                data-reject-title="Tolak Rencana Mitigasi"
                                class="{{ $btnTolakClass }}">
                                Tolak
                            </button>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-5 text-center text-sm text-slate-500">Tidak ada rencana mitigasi yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pendingPlans->links() }}</div>
        </section>

        {{-- 2. Validasi Progres Mitigasi --}}
        <section id="antrean-progres" data-filter-section="antrean-progres" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">
                        {{ $isKabid ? 'Antrean Progres Mitigasi Bulanan (Tahap Validasi Kepala Bidang)' : 'Antrean Progres Mitigasi Bulanan (Siap Final Approval Admin)' }}
                    </h2>
                    <p class="text-xs text-slate-500">Laporan realisasi bulanan beserta bukti pendukung dari PIC bidang.</p>
                </div>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-[#005FAC]">{{ $pendingProgress->total() }} menunggu</span>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingProgress as $progres)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $progres->rencana->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ \Illuminate\Support\Str::limit($progres->rencana->risiko->kejadian_risiko, 85) }}</strong>
                            <span class="text-xs text-slate-500">Bulan {{ $progres->bulan }}/{{ $progres->tahun }} · {{ $progres->user?->name ?? 'PIC Bidang' }}</span>
                        </div>
                        @if (! $isKabid && $progres->disetujuiKabidOleh)
                            <p class="mt-1.5 inline-flex items-center gap-1.5 rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                Divalidasi Kepala Bidang: {{ $progres->disetujuiKabidOleh->name }} ({{ $progres->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                            </p>
                        @endif
                        <div class="mt-2 rounded-lg border border-slate-200/80 bg-white p-3">
                            <div class="{{ $richTextClass }} mt-0">{!! $progres->deskripsi_progres !!}</div>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            @if ($progres->bukti_path || $progres->file_bukti)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('progres.evidence', $progres) }}">Lihat Bukti Progres</a>
                            @endif
                            <form method="POST" action="{{ route('progres.verify', $progres) }}">
                                @csrf
                                <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">{{ $btnLabelSetuju }}</button>
                            </form>
                            <button type="button" data-reject-trigger
                                data-reject-action="{{ route('progres.verify', $progres) }}"
                                data-reject-field="catatan_verifikasi"
                                data-reject-title="Tolak Progres Mitigasi"
                                class="{{ $btnTolakClass }}">
                                Tolak
                            </button>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-5 text-center text-sm text-slate-500">Tidak ada progres mitigasi yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pendingProgress->links() }}</div>
        </section>

        {{-- 3. Validasi Laporan Aktual IRU (Khusus Admin / SKKI) --}}
        @if (! $isKabid)
            <section id="antrean-iru" data-filter-section="antrean-iru" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-[#005FAC]">Antrean Laporan Aktual IRU</h2>
                        <p class="text-xs text-slate-500">Verifikasi nilai aktual Indikator Risiko Utama yang dilaporkan bidang.</p>
                    </div>
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-[#005FAC]">{{ $pendingIru->total() }} menunggu</span>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse ($pendingIru as $pengukuran)
                        @php
                            $statusIru = $pengukuran->indikatorRisiko->statusUntuk((float) $pengukuran->nilai_aktual);
                        @endphp
                        <article class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 text-sm">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <strong class="text-slate-900">{{ $pengukuran->indikatorRisiko->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ $pengukuran->indikatorRisiko->nama_indikator }}</strong>
                                <span class="text-xs text-slate-500">{{ $pengukuran->tanggal_pengukuran->format('d/m/Y') }} · {{ $pengukuran->user?->name ?? 'PIC Bidang' }}</span>
                            </div>
                            <p class="mt-2 text-slate-800">
                                Nilai Aktual: <strong>{{ $pengukuran->nilai_aktual }} {{ $pengukuran->indikatorRisiko->satuan }}</strong> ({{ $statusIru }})
                            </p>
                            @if ($pengukuran->catatan)
                                <p class="mt-1 text-xs text-slate-600">Catatan: {{ $pengukuran->catatan }}</p>
                            @endif
                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                                @if ($pengukuran->bukti_path)
                                    <a class="{{ $btnBuktiClass }}" href="{{ route('pemantauan-iru.evidence', $pengukuran) }}">Lihat Bukti IRU</a>
                                @endif
                                <form method="POST" action="{{ route('pemantauan-iru.verify', $pengukuran) }}">
                                    @csrf
                                    <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">Setuju</button>
                                </form>
                                <button type="button" data-reject-trigger
                                    data-reject-action="{{ route('pemantauan-iru.verify', $pengukuran) }}"
                                    data-reject-field="catatan_verifikasi"
                                    data-reject-title="Tolak Laporan Aktual IRU"
                                    class="{{ $btnTolakClass }}">
                                    Tolak
                                </button>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-5 text-center text-sm text-slate-500">Tidak ada laporan aktual IRU yang menunggu validasi.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $pendingIru->links() }}</div>
            </section>
        @endif

        {{-- 4. Permintaan Ubah / Hapus dengan Detail Perbandingan Sebelum vs Usulan --}}
        <section id="antrean-permintaan" data-filter-section="antrean-permintaan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">Permintaan Perubahan & Penghapusan Data</h2>
                    <p class="text-xs text-slate-500">Bandingkan bagian yang diubah atau periksa data yang akan dihapus sebelum menyetujui. Seluruh perubahan dan penghapusan otomatis tercatat di log riwayat.</p>
                </div>
                <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700">{{ $pendingPermintaanCount }} menunggu</span>
            </div>
            <div class="mt-4 space-y-4">
                @forelse ($permintaan as $item)
                    @php
                        $detail = $permintaanDetails[$item->id] ?? [
                            'judul' => strtoupper($item->action) . ' · ' . str_replace('_', ' ', $item->subject_type),
                            'bidang' => '-',
                            'kejadian_risiko' => $item->subjectDescription(),
                            'is_delete' => $item->action === 'delete',
                            'sebelum_rows' => [],
                            'sesudah_rows' => [],
                            'ada_bukti_baru' => false,
                        ];
                        $bolehTinjau = $isKabid
                            ? ($item->status === 'pending_kabid' && (int) $item->requested_by !== (int) auth()->id())
                            : ($item->status === 'pending' && (int) $item->requested_by !== (int) auth()->id());
                        $statusBadgeText = match ($item->status) {
                            'pending_kabid' => 'Menunggu Validasi Kepala Bidang',
                            'pending' => 'Menunggu Final Approval Admin',
                            'approved' => 'Disetujui (Tercatat di Log)',
                            'rejected' => 'Ditolak',
                            default => strtoupper((string) $item->status),
                        };
                        $statusBadgeClass = match ($item->status) {
                            'pending_kabid', 'pending' => 'bg-amber-100 text-amber-800',
                            'approved' => 'bg-emerald-100 text-emerald-800',
                            'rejected' => 'bg-rose-100 text-rose-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <article class="rounded-xl border {{ $detail['is_delete'] ? 'border-rose-200 bg-rose-50/20' : 'border-slate-200 bg-slate-50/40' }} p-4 text-sm">
                        {{-- Baris Judul & Status --}}
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide {{ $detail['is_delete'] ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white' }}">
                                    {{ $detail['is_delete'] ? 'Hapus Data' : 'Ubah Data' }}
                                </span>
                                <strong class="text-slate-900">{{ $detail['judul'] }}</strong>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusBadgeClass }}">
                                {{ $statusBadgeText }}
                            </span>
                        </div>

                        {{-- Informasi Konteks Risiko & Pengaju --}}
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
                            <span><strong class="text-slate-800">{{ $detail['bidang'] }}</strong></span>
                            <span>·</span>
                            <span>{{ \Illuminate\Support\Str::limit($detail['kejadian_risiko'], 110) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Diajukan oleh <strong class="text-slate-700">{{ $item->requester?->name ?? 'PIC Bidang' }}</strong> pada {{ $item->created_at?->format('d/m/Y H:i') }}
                        </p>

                        @if (! $isKabid && $item->disetujuiKabidOleh)
                            <p class="mt-1.5 inline-flex items-center gap-1.5 rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                Divalidasi Kepala Bidang: {{ $item->disetujuiKabidOleh->name }} ({{ $item->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                            </p>
                        @endif

                        {{-- Rincian Perubahan / Penghapusan --}}
                        @if ($detail['is_delete'])
                            <div class="mt-3 rounded-xl border border-rose-200 bg-white p-3.5">
                                <p class="text-xs font-bold uppercase tracking-wide text-rose-700">
                                    Data yang Akan Dihapus (Tetap Tersimpan di Log Riwayat)
                                </p>
                                @if (! empty($detail['sebelum_rows']))
                                    <dl class="mt-2 space-y-1.5 text-xs">
                                        @foreach ($detail['sebelum_rows'] as $row)
                                            <div class="grid grid-cols-1 gap-0.5 sm:grid-cols-4">
                                                <dt class="font-semibold text-slate-500">{{ $row['label'] }}</dt>
                                                <dd class="text-slate-800 sm:col-span-3">{{ $row['value'] }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @else
                                    <p class="mt-1.5 text-xs text-slate-500">Ringkasan data terlampir pada log riwayat.</p>
                                @endif
                            </div>
                        @else
                            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Kondisi Sebelumnya (Saat Ini)</p>
                                    @if (! empty($detail['sebelum_rows']))
                                        <dl class="mt-2 space-y-1.5 text-xs">
                                            @foreach ($detail['sebelum_rows'] as $row)
                                                <div>
                                                    <dt class="font-semibold text-slate-500">{{ $row['label'] }}</dt>
                                                    <dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $row['value'] }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @else
                                        <p class="mt-1.5 text-xs italic text-slate-400">Tidak ada teks sebelumnya.</p>
                                    @endif
                                </div>

                                <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Usulan Perubahan Baru</p>
                                        @if ($detail['ada_bukti_baru'])
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">+ Bukti Baru</span>
                                        @endif
                                    </div>
                                    @if (! empty($detail['sesudah_rows']))
                                        <dl class="mt-2 space-y-1.5 text-xs">
                                            @foreach ($detail['sesudah_rows'] as $row)
                                                <div>
                                                    <dt class="font-semibold text-emerald-700">{{ $row['label'] }}</dt>
                                                    <dd class="mt-0.5 whitespace-pre-line font-medium text-slate-900">{{ $row['value'] }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @else
                                        <p class="mt-1.5 text-xs text-emerald-800">Pembaruan lampiran bukti pendukung.</p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- Tombol Aksi --}}
                        @if ($bolehTinjau)
                            <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                                @if (! empty($item->payload['bukti_path']))
                                    <a class="{{ $btnBuktiClass }}" href="{{ route('persetujuan.evidence', $item) }}">Lihat Bukti Usulan</a>
                                @endif
                                <form method="POST" action="{{ route('persetujuan.approve', $item) }}">
                                    @csrf
                                    <button type="submit" class="{{ $btnSetujuClass }}">{{ $btnLabelSetuju }}</button>
                                </form>
                                <button type="button" data-reject-trigger
                                    data-reject-action="{{ route('persetujuan.reject', $item) }}"
                                    data-reject-field="review_note"
                                    data-reject-title="Tolak Permintaan Perubahan"
                                    class="{{ $btnTolakClass }}">
                                    Tolak
                                </button>
                            </div>
                        @elseif ($item->review_note)
                            <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800">
                                <strong>Catatan Penolakan:</strong> {{ $item->review_note }}
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-5 text-center text-sm text-slate-500">Belum ada permintaan perubahan atau penghapusan.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $permintaan->links() }}</div>
        </section>

        {{-- 5. Log Riwayat Perubahan & Penghapusan (Mempertahankan Bagian Diubah & Data Dihapus) --}}
        <section id="riwayat-log" data-filter-section="riwayat-log" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">Log Riwayat Perubahan & Penghapusan</h2>
                    <p class="text-xs text-slate-500">Catatan permanen atas bagian yang diperbarui dan data yang dihapus sebagai jejak audit manajemen risiko.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $riwayatTerbaru->count() }} catatan terbaru</span>
            </div>

            <div class="mt-4 space-y-3">
                @forelse ($riwayatTerbaru as $rw)
                    @php
                        $rwDetail = $riwayatDetails[$rw->id] ?? ['sebelum_rows' => [], 'sesudah_rows' => []];
                        $aksiClass = match ($rw->aksi) {
                            'deleted' => 'bg-rose-100 text-rose-800',
                            'edited' => 'bg-amber-100 text-amber-800',
                            'kabid_approved' => 'bg-sky-100 text-sky-800',
                            'rejected', 'kabid_rejected' => 'bg-red-100 text-red-800',
                            'resubmitted' => 'bg-indigo-100 text-indigo-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $aksiClass }}">{{ $rw->label_aksi }}</span>
                                <strong class="text-sm text-slate-900">{{ $rw->ringkasan }}</strong>
                            </div>
                            <span class="text-[11px] text-slate-500">{{ $rw->terjadi_pada?->format('d/m/Y H:i') }}</span>
                        </div>

                        <p class="mt-1 text-slate-500">
                            {{ $rw->risiko?->bidang?->nama ?? 'Umum' }}
                            @if ($rw->risiko)
                                · {{ \Illuminate\Support\Str::limit($rw->risiko->kejadian_risiko, 90) }}
                            @endif
                            · Oleh <strong class="text-slate-700">{{ $rw->pelaku?->name ?? 'Sistem' }}</strong>
                        </p>

                        @if ($rw->alasan)
                            <p class="mt-2 rounded-lg bg-rose-50 px-3 py-1.5 text-rose-800">
                                <strong>Alasan:</strong> {{ $rw->alasan }}
                            </p>
                        @endif

                        @if ($rw->aksi === 'deleted' && ! empty($rwDetail['sebelum_rows']))
                            <div class="mt-2.5 rounded-lg border border-rose-200 bg-white p-3">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Data yang Dihapus (Tersimpan di Log)</p>
                                <dl class="mt-1.5 space-y-1">
                                    @foreach ($rwDetail['sebelum_rows'] as $row)
                                        <div class="grid grid-cols-1 gap-0.5 sm:grid-cols-4">
                                            <dt class="font-semibold text-slate-500">{{ $row['label'] }}</dt>
                                            <dd class="text-slate-800 sm:col-span-3">{{ $row['value'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        @elseif (! empty($rwDetail['sebelum_rows']) || ! empty($rwDetail['sesudah_rows']))
                            <div class="mt-2.5 grid grid-cols-1 gap-2.5 md:grid-cols-2">
                                @if (! empty($rwDetail['sebelum_rows']))
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Sebelum</p>
                                        <dl class="mt-1 space-y-1">
                                            @foreach ($rwDetail['sebelum_rows'] as $row)
                                                <div>
                                                    <dt class="font-semibold text-slate-500">{{ $row['label'] }}</dt>
                                                    <dd class="text-slate-700">{{ $row['value'] }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </div>
                                @endif
                                @if (! empty($rwDetail['sesudah_rows']))
                                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-800">Sesudah Diperbarui</p>
                                        <dl class="mt-1 space-y-1">
                                            @foreach ($rwDetail['sesudah_rows'] as $row)
                                                <div>
                                                    <dt class="font-semibold text-emerald-700">{{ $row['label'] }}</dt>
                                                    <dd class="font-medium text-slate-900">{{ $row['value'] }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-5 text-center text-sm text-slate-500">Belum ada riwayat perubahan atau penghapusan yang tercatat.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Modal Penolakan --}}
    <div id="reject-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
            <h3 id="reject-modal-title" class="text-base font-bold text-slate-900">Tolak Pengajuan</h3>
            <form id="reject-modal-form" method="POST" action="" class="mt-3 space-y-3">
                @csrf
                <input type="hidden" name="status_verifikasi" value="rejected">
                <div>
                    <label for="reject-note" class="mb-1 block text-xs font-medium text-slate-600">Alasan penolakan (wajib)</label>
                    <textarea id="reject-note" name="catatan_verifikasi" rows="3" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005FAC] focus:outline-none"
                        placeholder="Jelaskan bagian yang perlu diperbaiki agar mudah dipahami PIC bidang..."></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" id="reject-modal-cancel"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit"
                        class="h-9 rounded-lg bg-red-600 px-4 text-xs font-semibold text-white hover:bg-red-700">
                        Kirim Penolakan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            // 1. Tab filter cepat antar kategori antrean & log riwayat
            const tabs = document.querySelectorAll('[data-filter-tab]');
            const sections = document.querySelectorAll('[data-filter-section]');

            function activateTab(target) {
                tabs.forEach((btn) => {
                    const active = btn.dataset.filterTab === target;
                    btn.classList.toggle('bg-[#005FAC]', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('text-slate-700', !active);
                    btn.classList.toggle('hover:bg-slate-100', !active);
                });
                sections.forEach((sec) => {
                    if (target === 'all') {
                        sec.classList.remove('hidden');
                    } else {
                        sec.classList.toggle('hidden', sec.dataset.filterSection !== target);
                    }
                });
            }

            tabs.forEach((btn) => {
                btn.addEventListener('click', () => activateTab(btn.dataset.filterTab || 'all'));
            });

            // 2. Modal Penolakan
            const modal = document.getElementById('reject-modal');
            const form = document.getElementById('reject-modal-form');
            const title = document.getElementById('reject-modal-title');
            const textarea = document.getElementById('reject-note');
            const cancelBtn = document.getElementById('reject-modal-cancel');
            if (!modal || !form) return;

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            document.querySelectorAll('[data-reject-trigger]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    form.action = btn.dataset.rejectAction || '';
                    textarea.name = btn.dataset.rejectField || 'catatan_verifikasi';
                    textarea.value = '';
                    title.textContent = btn.dataset.rejectTitle || 'Tolak Pengajuan';
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    textarea.focus();
                });
            });

            cancelBtn?.addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });
        })();
    </script>
@endsection
