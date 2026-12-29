@extends('layouts.app')
@section('title', (auth()->user()->isValidatorForAnyBidang() && ! auth()->user()->canApproveRiskSubstantive()) ? 'Validasi Kepala Bidang' : 'Persetujuan & Final Approval')
@section('content')
    @php
        $isKabid = auth()->user()->isValidatorForAnyBidang() && ! auth()->user()->canApproveRiskSubstantive();
        $btnLabelSetuju = $isKabid ? 'Validasi & Teruskan ke Admin' : 'Setuju (Final)';
        $richTextClass = 'rich-text-content break-words text-sm leading-relaxed text-slate-800 [&_p]:mb-1 [&_ol]:my-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:my-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_li]:pl-1 [&_a]:break-all [&_a]:text-[#005FAC] [&_a]:underline [&_strong]:font-semibold [&_b]:font-semibold [&_em]:italic [&_i]:italic';
        $btnBuktiClass = 'inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50';
        $btnSetujuClass = 'inline-flex h-8 items-center rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800';
        $btnTolakClass = 'inline-flex h-8 items-center rounded-lg border border-red-300 bg-white px-3 text-xs font-semibold text-red-700 transition hover:bg-red-50';

        $pendingPermintaanCount = $permintaan->getCollection()->filter(
            fn ($item) => $isKabid ? $item->status === 'pending_kabid' : $item->status === 'pending'
        )->count();

        $totalAntreanAktif = $pendingFormulir->total()
            + $pendingPlans->total()
            + $pendingProgress->total()
            + $pendingIru->total()
            + $pendingEvidence->total()
            + $pendingPermintaanCount;
    @endphp

    <div class="space-y-4">
        {{-- Header Ringkas --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">
                    {{ $isKabid ? 'Validasi Kepala Bidang' : 'Persetujuan & Final Approval Admin' }}
                </h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    @if ($isKabid)
                        Tinjau pengajuan dari PIC bidang Anda sebelum diteruskan ke Admin ({{ $totalAntreanAktif }} menunggu).
                    @else
                        Satu pusat persetujuan untuk semua pengajuan yang lolos validasi Kepala Bidang ({{ $totalAntreanAktif }} menunggu).
                    @endif
                </p>
            </div>
        </div>

        {{-- Tab Filter Ringkas (Tanpa Badge Berlebihan) --}}
        <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 pb-2.5" role="tablist" aria-label="Filter kategori persetujuan">
            <button type="button" data-filter-tab="all"
                class="filter-tab rounded-lg bg-[#005FAC] px-3 py-1.5 text-xs font-semibold text-white transition">
                Semua ({{ $totalAntreanAktif }})
            </button>
            <button type="button" data-filter-tab="antrean-formulir"
                class="filter-tab rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                Formulir ({{ $pendingFormulir->total() }})
            </button>
            <button type="button" data-filter-tab="antrean-rencana"
                class="filter-tab rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                Rencana ({{ $pendingPlans->total() }})
            </button>
            <button type="button" data-filter-tab="antrean-progres"
                class="filter-tab rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                Progres ({{ $pendingProgress->total() }})
            </button>
            <button type="button" data-filter-tab="antrean-iru"
                class="filter-tab rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                IRU ({{ $pendingIru->total() }})
            </button>
            <button type="button" data-filter-tab="antrean-led"
                class="filter-tab rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                LED ({{ $pendingEvidence->total() }})
            </button>
            <button type="button" data-filter-tab="antrean-permintaan"
                class="filter-tab rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                Ubah &amp; Hapus ({{ $pendingPermintaanCount }})
            </button>
            <button type="button" data-filter-tab="riwayat-log"
                class="filter-tab rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                Log Riwayat ({{ $riwayatTerbaru->count() }})
            </button>
        </div>

        @if ($totalAntreanAktif === 0)
            <div data-empty-all class="rounded-xl border border-emerald-200 bg-emerald-50/50 px-5 py-4 text-sm text-emerald-900">
                Tidak ada pengajuan yang menunggu tindakan saat ini. Anda tetap dapat meninjau <strong>Log Riwayat</strong> di bawah.
            </div>
        @endif

        {{-- 1. Antrean Formulir Mitigasi (Tampil untuk Kepala Bidang maupun Admin) --}}
        <section id="antrean-formulir" data-filter-section="antrean-formulir"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs {{ $pendingFormulir->isEmpty() ? 'hidden-when-all hidden' : '' }}">
            <h2 class="border-b border-slate-100 pb-2.5 text-base font-bold text-[#005FAC]">Formulir Mitigasi</h2>
            <div class="mt-3.5 space-y-3">
                @forelse ($pendingFormulir as $fm)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $fm->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ \Illuminate\Support\Str::limit($fm->risiko->kejadian_risiko, 90) }}</strong>
                            <span class="text-xs text-slate-500">{{ $fm->pengisi?->name ?? 'PIC Bidang' }}</span>
                        </div>
                        @if (! $isKabid && $fm->disetujuiKabidOleh)
                            <p class="mt-1 text-xs text-emerald-700">
                                Divalidasi Kepala Bidang: {{ $fm->disetujuiKabidOleh->name }} ({{ $fm->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                            </p>
                        @endif
                        <div class="mt-2 whitespace-pre-line text-xs text-slate-800">{{ $fm->rencana_aksi }}</div>
                        <p class="mt-1.5 text-xs text-slate-500">
                            Opsi: <strong class="text-slate-700">{{ $fm->opsi_mitigasi }}</strong> · Output: {{ $fm->output }} · Target: {{ $fm->target }}
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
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
                    <p class="text-sm text-slate-500">Tidak ada formulir mitigasi yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $pendingFormulir->links() }}</div>
        </section>

        {{-- 2. Antrean Rencana Mitigasi --}}
        <section id="antrean-rencana" data-filter-section="antrean-rencana"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs {{ $pendingPlans->isEmpty() ? 'hidden-when-all hidden' : '' }}">
            <h2 class="border-b border-slate-100 pb-2.5 text-base font-bold text-[#005FAC]">Rencana Mitigasi</h2>
            <div class="mt-3.5 space-y-3">
                @forelse ($pendingPlans as $rencana)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $rencana->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ \Illuminate\Support\Str::limit($rencana->risiko->kejadian_risiko, 85) }}</strong>
                            <span class="text-xs text-slate-500">Rencana #{{ $rencana->nomor_rencana ?? $rencana->id }} · {{ $rencana->user?->name ?? 'PIC Bidang' }}</span>
                        </div>
                        @if (! $isKabid && $rencana->disetujuiKabidOleh)
                            <p class="mt-1 text-xs text-emerald-700">
                                Divalidasi Kepala Bidang: {{ $rencana->disetujuiKabidOleh->name }} ({{ $rencana->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                            </p>
                        @endif
                        <div class="mt-2 rounded-lg border border-slate-200/80 bg-white p-3">
                            <div class="{{ $richTextClass }}">{!! $rencana->deskripsi_rencana !!}</div>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
                            @if ($rencana->bukti_path)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('rencana.evidence', $rencana) }}">Lihat Bukti</a>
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
                    <p class="text-sm text-slate-500">Tidak ada rencana mitigasi yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $pendingPlans->links() }}</div>
        </section>

        {{-- 3. Antrean Progres Mitigasi Bulanan --}}
        <section id="antrean-progres" data-filter-section="antrean-progres"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs {{ $pendingProgress->isEmpty() ? 'hidden-when-all hidden' : '' }}">
            <h2 class="border-b border-slate-100 pb-2.5 text-base font-bold text-[#005FAC]">Progres Mitigasi Bulanan</h2>
            <div class="mt-3.5 space-y-3">
                @forelse ($pendingProgress as $progres)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $progres->rencana->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ \Illuminate\Support\Str::limit($progres->rencana->risiko->kejadian_risiko, 85) }}</strong>
                            <span class="text-xs text-slate-500">Bulan {{ $progres->bulan }}/{{ $progres->tahun }} · {{ $progres->user?->name ?? 'PIC Bidang' }}</span>
                        </div>
                        @if (! $isKabid && $progres->disetujuiKabidOleh)
                            <p class="mt-1 text-xs text-emerald-700">
                                Divalidasi Kepala Bidang: {{ $progres->disetujuiKabidOleh->name }} ({{ $progres->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                            </p>
                        @endif
                        <div class="mt-2 rounded-lg border border-slate-200/80 bg-white p-3">
                            <div class="{{ $richTextClass }}">{!! $progres->deskripsi_progres !!}</div>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
                            @if ($progres->bukti_path || $progres->file_bukti)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('progres.evidence', $progres) }}">Lihat Bukti</a>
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
                    <p class="text-sm text-slate-500">Tidak ada progres mitigasi yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $pendingProgress->links() }}</div>
        </section>

        {{-- 4. Antrean Laporan Aktual IRU (Kepala Bidang / Plt & Admin / SKKI) --}}
        <section id="antrean-iru" data-filter-section="antrean-iru"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs {{ $pendingIru->isEmpty() ? 'hidden-when-all hidden' : '' }}">
            <h2 class="border-b border-slate-100 pb-2.5 text-base font-bold text-[#005FAC]">Laporan Aktual IRU</h2>
            <div class="mt-3.5 space-y-3">
                @forelse ($pendingIru as $pengukuran)
                    @php
                        $statusIru = $pengukuran->indikatorRisiko->statusUntuk((float) $pengukuran->nilai_aktual);
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $pengukuran->indikatorRisiko->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ $pengukuran->indikatorRisiko->nama_indikator }}</strong>
                            <span class="text-xs text-slate-500">{{ $pengukuran->tanggal_pengukuran->format('d/m/Y') }} · {{ $pengukuran->user?->name ?? 'PIC Bidang' }}</span>
                        </div>
                        @if (! $isKabid && $pengukuran->disetujuiKabidOleh)
                            <p class="mt-1 text-xs text-emerald-700">
                                Divalidasi Kepala Bidang: {{ $pengukuran->disetujuiKabidOleh->name }} ({{ $pengukuran->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                            </p>
                        @endif
                        <p class="mt-2 text-slate-800">
                            Nilai Aktual: <strong>{{ $pengukuran->nilai_aktual }} {{ $pengukuran->indikatorRisiko->satuan }}</strong> ({{ $statusIru }})
                        </p>
                        @if ($pengukuran->catatan)
                            <p class="mt-1 text-xs text-slate-600">Catatan: {{ $pengukuran->catatan }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
                            @if ($pengukuran->bukti_path)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('pemantauan-iru.evidence', $pengukuran) }}">Lihat Bukti</a>
                            @endif
                            <form method="POST" action="{{ route('pemantauan-iru.verify', $pengukuran) }}">
                                @csrf
                                <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">{{ $btnLabelSetuju }}</button>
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
                    <p class="text-sm text-slate-500">Tidak ada laporan aktual IRU yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $pendingIru->links() }}</div>
        </section>

        {{-- 4b. Antrean Kejadian LED (Kepala Bidang / Plt & Admin / SKKI) --}}
        <section id="antrean-led" data-filter-section="antrean-led"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs {{ $pendingEvidence->isEmpty() ? 'hidden-when-all hidden' : '' }}">
            <h2 class="border-b border-slate-100 pb-2.5 text-base font-bold text-[#005FAC]">Kejadian LED (Loss Event Database)</h2>
            <div class="mt-3.5 space-y-3">
                @forelse ($pendingEvidence as $led)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $led->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ \Illuminate\Support\Str::limit($led->risiko->kejadian_risiko, 85) }}</strong>
                            <span class="text-xs text-slate-500">{{ $led->terjadi_pada?->format('d/m/Y') }} · {{ $led->user?->name ?? 'PIC Bidang' }}</span>
                        </div>
                        @if (! $isKabid && $led->disetujuiKabidOleh)
                            <p class="mt-1 text-xs text-emerald-700">
                                Divalidasi Kepala Bidang: {{ $led->disetujuiKabidOleh->name }} ({{ $led->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                            </p>
                        @endif
                        <p class="mt-2 text-slate-800">{{ $led->uraian_kejadian }}</p>
                        @if ($led->dampak)
                            <p class="mt-1 text-xs text-slate-600">Dampak: {{ $led->dampak }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
                            @if ($led->bukti_path)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('kejadian-led.evidence', $led) }}">Lihat Bukti</a>
                            @endif
                            <form method="POST" action="{{ route('kejadian-led.verify', $led) }}">
                                @csrf
                                <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">{{ $btnLabelSetuju }}</button>
                            </form>
                            <button type="button" data-reject-trigger
                                data-reject-action="{{ route('kejadian-led.verify', $led) }}"
                                data-reject-field="catatan_verifikasi"
                                data-reject-title="Tolak Kejadian LED"
                                class="{{ $btnTolakClass }}">
                                Tolak
                            </button>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada kejadian LED yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $pendingEvidence->links() }}</div>
        </section>

        {{-- 5. Permintaan Ubah / Hapus dengan Detail Perbandingan --}}
        <section id="antrean-permintaan" data-filter-section="antrean-permintaan"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs {{ $permintaan->isEmpty() ? 'hidden-when-all hidden' : '' }}">
            <h2 class="border-b border-slate-100 pb-2.5 text-base font-bold text-[#005FAC]">Permintaan Perubahan &amp; Penghapusan</h2>
            <div class="mt-3.5 space-y-3.5">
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
                        $statusText = match ($item->status) {
                            'pending_kabid' => 'Menunggu Kepala Bidang',
                            'pending' => 'Menunggu Admin',
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => strtoupper((string) $item->status),
                        };
                        $statusTextClass = match ($item->status) {
                            'pending_kabid', 'pending' => 'text-amber-700',
                            'approved' => 'text-emerald-700',
                            'rejected' => 'text-red-700',
                            default => 'text-slate-600',
                        };
                    @endphp
                    <article class="rounded-xl border border-slate-200 border-l-4 {{ $detail['is_delete'] ? 'border-l-red-500' : 'border-l-amber-500' }} bg-slate-50/40 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $detail['judul'] }}</strong>
                            <span class="text-xs font-semibold {{ $statusTextClass }}">{{ $statusText }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">
                            <strong class="text-slate-800">{{ $detail['bidang'] }}</strong> · {{ \Illuminate\Support\Str::limit($detail['kejadian_risiko'], 110) }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Oleh {{ $item->requester?->name ?? 'PIC Bidang' }} · {{ $item->created_at?->format('d/m/Y H:i') }}
                            @if (! $isKabid && $item->disetujuiKabidOleh)
                                · <span class="text-emerald-700">Validasi Kabid: {{ $item->disetujuiKabidOleh->name }}</span>
                            @endif
                        </p>

                        @if ($detail['is_delete'])
                            <div class="mt-3 rounded-lg border border-red-200 bg-white p-3">
                                <p class="text-xs font-bold text-red-700">Data yang Akan Dihapus</p>
                                @if (! empty($detail['sebelum_rows']))
                                    <dl class="mt-1.5 space-y-1 text-xs">
                                        @foreach ($detail['sebelum_rows'] as $row)
                                            <div class="grid grid-cols-1 gap-0.5 sm:grid-cols-4">
                                                <dt class="font-semibold text-slate-500">{{ $row['label'] }}</dt>
                                                <dd class="text-slate-800 sm:col-span-3">{{ $row['value'] }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif
                            </div>
                        @else
                            <div class="mt-3 grid grid-cols-1 gap-2.5 md:grid-cols-2">
                                <div class="rounded-lg border border-slate-200 bg-white p-3">
                                    <p class="text-xs font-bold text-slate-500">Sebelum</p>
                                    @if (! empty($detail['sebelum_rows']))
                                        <dl class="mt-1.5 space-y-1 text-xs">
                                            @foreach ($detail['sebelum_rows'] as $row)
                                                <div>
                                                    <dt class="font-semibold text-slate-500">{{ $row['label'] }}</dt>
                                                    <dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $row['value'] }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @else
                                        <p class="mt-1 text-xs italic text-slate-400">Tidak ada teks sebelumnya.</p>
                                    @endif
                                </div>
                                <div class="rounded-lg border border-emerald-200 bg-emerald-50/30 p-3">
                                    <p class="text-xs font-bold text-emerald-800">
                                        Usulan Perubahan{{ $detail['ada_bukti_baru'] ? ' (+ Bukti Baru)' : '' }}
                                    </p>
                                    @if (! empty($detail['sesudah_rows']))
                                        <dl class="mt-1.5 space-y-1 text-xs">
                                            @foreach ($detail['sesudah_rows'] as $row)
                                                <div>
                                                    <dt class="font-semibold text-emerald-700">{{ $row['label'] }}</dt>
                                                    <dd class="mt-0.5 whitespace-pre-line font-medium text-slate-900">{{ $row['value'] }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @else
                                        <p class="mt-1 text-xs text-emerald-800">Pembaruan lampiran bukti pendukung.</p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if ($bolehTinjau)
                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
                                @if (! empty($item->payload['bukti_path']))
                                    <a class="{{ $btnBuktiClass }}" href="{{ route('persetujuan.evidence', $item) }}">Lihat Bukti</a>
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
                            <p class="mt-2.5 text-xs text-red-700"><strong>Catatan Penolakan:</strong> {{ $item->review_note }}</p>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada permintaan perubahan atau penghapusan.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $permintaan->links() }}</div>
        </section>

        {{-- 6. Log Riwayat Perubahan & Penghapusan --}}
        <section id="riwayat-log" data-filter-section="riwayat-log" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="border-b border-slate-100 pb-2.5 text-base font-bold text-[#005FAC]">Log Riwayat Perubahan & Penghapusan</h2>
            <div class="mt-3.5 space-y-3">
                @forelse ($riwayatTerbaru as $rw)
                    @php
                        $rwDetail = $riwayatDetails[$rw->id] ?? ['sebelum_rows' => [], 'sesudah_rows' => []];
                        $aksiColor = match ($rw->aksi) {
                            'deleted', 'rejected', 'kabid_rejected' => 'text-red-700',
                            'edited' => 'text-amber-700',
                            'kabid_approved' => 'text-[#005FAC]',
                            default => 'text-slate-600',
                        };
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-slate-50/40 p-3.5 text-xs">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <div>
                                <span class="font-bold {{ $aksiColor }}">{{ $rw->label_aksi }}</span>
                                <span class="mx-1 text-slate-300">·</span>
                                <strong class="text-sm text-slate-900">{{ $rw->ringkasan }}</strong>
                            </div>
                            <span class="text-[11px] text-slate-500">{{ $rw->terjadi_pada?->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="mt-0.5 text-slate-500">
                            {{ $rw->risiko?->bidang?->nama ?? 'Umum' }}
                            @if ($rw->risiko)
                                · {{ \Illuminate\Support\Str::limit($rw->risiko->kejadian_risiko, 90) }}
                            @endif
                            · Oleh {{ $rw->pelaku?->name ?? 'Sistem' }}
                        </p>

                        @if ($rw->alasan)
                            <p class="mt-1.5 text-red-700"><strong>Alasan:</strong> {{ $rw->alasan }}</p>
                        @endif

                        @if ($rw->aksi === 'deleted' && ! empty($rwDetail['sebelum_rows']))
                            <div class="mt-2 rounded-lg border border-red-200 bg-white p-2.5">
                                <p class="text-[11px] font-bold text-red-700">Data yang Dihapus</p>
                                <dl class="mt-1 space-y-1">
                                    @foreach ($rwDetail['sebelum_rows'] as $row)
                                        <div class="grid grid-cols-1 gap-0.5 sm:grid-cols-4">
                                            <dt class="font-semibold text-slate-500">{{ $row['label'] }}</dt>
                                            <dd class="text-slate-800 sm:col-span-3">{{ $row['value'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        @elseif (! empty($rwDetail['sebelum_rows']) || ! empty($rwDetail['sesudah_rows']))
                            <div class="mt-2 grid grid-cols-1 gap-2 md:grid-cols-2">
                                @if (! empty($rwDetail['sebelum_rows']))
                                    <div class="rounded-lg border border-slate-200 bg-white p-2.5">
                                        <p class="text-[11px] font-bold text-slate-500">Sebelum</p>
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
                                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/30 p-2.5">
                                        <p class="text-[11px] font-bold text-emerald-800">Sesudah Diperbarui</p>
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
                    <p class="text-sm text-slate-500">Belum ada riwayat perubahan atau penghapusan yang tercatat.</p>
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
                        placeholder="Jelaskan bagian yang perlu diperbaiki..."></textarea>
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
            const tabs = document.querySelectorAll('[data-filter-tab]');
            const sections = document.querySelectorAll('[data-filter-section]');
            const emptyAllBanner = document.querySelector('[data-empty-all]');

            function activateTab(target) {
                tabs.forEach((btn) => {
                    const active = btn.dataset.filterTab === target;
                    btn.classList.toggle('bg-[#005FAC]', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('text-slate-600', !active);
                    btn.classList.toggle('hover:bg-slate-100', !active);
                });
                if (emptyAllBanner) {
                    emptyAllBanner.classList.toggle('hidden', target !== 'all');
                }
                sections.forEach((sec) => {
                    if (target === 'all') {
                        sec.classList.toggle('hidden', sec.classList.contains('hidden-when-all'));
                    } else {
                        sec.classList.toggle('hidden', sec.dataset.filterSection !== target);
                    }
                });
            }

            tabs.forEach((btn) => {
                btn.addEventListener('click', () => activateTab(btn.dataset.filterTab || 'all'));
            });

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
