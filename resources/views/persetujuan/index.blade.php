@extends('layouts.app')
@section('title', 'Persetujuan Perubahan')
@section('content')
    @php
        $richTextClass = 'rich-text-content mt-2 break-words text-sm text-slate-800 [&_p]:mb-1 [&_ol]:my-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:my-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_li]:pl-1 [&_a]:break-all [&_a]:text-[#005FAC] [&_a]:underline [&_strong]:font-semibold [&_b]:font-semibold [&_em]:italic [&_i]:italic';
        $btnBuktiClass = 'inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50';
        $btnSetujuClass = 'inline-flex h-8 items-center rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800';
        $btnTolakClass = 'inline-flex h-8 items-center rounded-lg border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition hover:bg-red-50';
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Persetujuan &amp; Validasi</h1>
            <p class="mt-0.5 text-sm text-slate-500">Periksa bukti pendukung, lalu klik Setuju atau Tolak (dengan alasan penolakan).</p>
        </div>

        {{-- Ringkasan Antrean --}}
        <div class="grid grid-cols-2 divide-x divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white sm:grid-cols-5 sm:divide-y-0">
            <a href="#antrean-iru" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Laporan Aktual IRU</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $pendingIru->total() }}</p>
            </a>
            <a href="#antrean-progres" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Progres Mitigasi</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $pendingProgress->total() }}</p>
            </a>
            <a href="#antrean-rencana" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Rencana Mitigasi</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $pendingPlans->total() }}</p>
            </a>
            <a href="#antrean-led" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Bukti Kejadian LED</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $pendingEvidence->total() }}</p>
            </a>
            <a href="#antrean-permintaan" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Edit / Hapus</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $permintaan->total() }}</p>
            </a>
        </div>

        {{-- 1. Validasi Laporan Aktual IRU Bidang --}}
        <section id="antrean-iru" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Validasi Laporan Aktual IRU</h2>
                <p class="mt-0.5 text-xs text-slate-500">Realisasi nilai aktual IRU yang diinput PIC bidang menunggu persetujuan Admin/SKKI.</p>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingIru as $pengukuran)
                    @php($statusIru = $pengukuran->indikatorRisiko->statusUntuk((float) $pengukuran->nilai_aktual))
                    <article class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $pengukuran->indikatorRisiko->risiko->bidang->nama }} · {{ $pengukuran->indikatorRisiko->nama_indikator }}</strong>
                            <span class="text-xs text-slate-500">{{ $pengukuran->tanggal_pengukuran->format('d/m/Y') }} · Diajukan oleh {{ $pengukuran->user?->name ?? 'Pengguna tidak diketahui' }}</span>
                        </div>
                        <p class="mt-2 text-slate-800">
                            Nilai Aktual: <strong>{{ $pengukuran->nilai_aktual }} {{ $pengukuran->indikatorRisiko->satuan }}</strong> ({{ $statusIru }})
                        </p>
                        @if ($pengukuran->catatan)
                            <p class="mt-1 text-slate-600">Catatan: {{ $pengukuran->catatan }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            @if ($pengukuran->bukti_path)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('pemantauan-iru.evidence', $pengukuran) }}">
                                    <svg class="h-3.5 w-3.5 text-[#005FAC]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    Lihat Bukti
                                </a>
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
                    <p class="text-sm text-slate-500">Tidak ada laporan aktual IRU yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pendingIru->links() }}</div>
        </section>

        {{-- 2. Validasi Progres Mitigasi --}}
        <section id="antrean-progres" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Validasi Progres Mitigasi</h2>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingProgress as $progres)
                    <article class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $progres->rencana->risiko->bidang->nama }} · Risiko #{{ $progres->rencana->risiko_id }}</strong>
                            <span class="text-xs text-slate-500">Bulan {{ $progres->bulan }}/{{ $progres->tahun }} · Diajukan oleh {{ $progres->user?->name ?? 'Pengguna tidak diketahui' }}</span>
                        </div>
                        <div class="{{ $richTextClass }}">{!! $progres->deskripsi_progres !!}</div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            <a class="{{ $btnBuktiClass }}" href="{{ route('progres.evidence', $progres) }}">
                                <svg class="h-3.5 w-3.5 text-[#005FAC]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                Lihat Bukti Progres
                            </a>
                            <form method="POST" action="{{ route('progres.verify', $progres) }}">
                                @csrf
                                <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">Setuju</button>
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
            <div class="mt-4">{{ $pendingProgress->links() }}</div>
        </section>

        {{-- 3. Validasi Rencana Mitigasi --}}
        <section id="antrean-rencana" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Validasi Rencana Mitigasi</h2>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingPlans as $rencana)
                    <article class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $rencana->risiko->bidang->nama }} · Risiko #{{ $rencana->risiko_id }}</strong>
                            <span class="text-xs text-slate-500">Diajukan oleh {{ $rencana->user?->name ?? 'Pengguna tidak diketahui' }}</span>
                        </div>
                        <div class="{{ $richTextClass }}">{!! $rencana->deskripsi_rencana !!}</div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            @if ($rencana->bukti_path)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('rencana.evidence', $rencana) }}">
                                    <svg class="h-3.5 w-3.5 text-[#005FAC]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    Lihat Bukti Rencana
                                </a>
                            @endif
                            <form method="POST" action="{{ route('rencana.verify', $rencana) }}">
                                @csrf
                                <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">Setuju</button>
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
            <div class="mt-4">{{ $pendingPlans->links() }}</div>
        </section>

        {{-- 4. Validasi Bukti Kejadian LED --}}
        <section id="antrean-led" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Validasi Bukti Kejadian LED</h2>
                <p class="mt-0.5 text-xs text-slate-500">Kejadian dari bidang lain belum dihitung sebagai kejadian terverifikasi sampai bukti disetujui.</p>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingEvidence as $kejadian)
                    <article class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $kejadian->risiko->bidang->nama }} · Risiko #{{ $kejadian->risiko_id }}</strong>
                            <span class="text-xs text-slate-500">{{ $kejadian->terjadi_pada->format('d/m/Y H:i') }} · Diajukan oleh {{ $kejadian->user?->name ?? 'Pengguna tidak diketahui' }}</span>
                        </div>
                        <p class="mt-2 text-slate-800">{{ $kejadian->uraian_kejadian }}</p>
                        <p class="mt-1 text-slate-600">Dampak: {{ $kejadian->dampak }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            <a class="{{ $btnBuktiClass }}" href="{{ route('kejadian-led.evidence', $kejadian) }}">
                                <svg class="h-3.5 w-3.5 text-[#005FAC]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                Lihat Bukti Kejadian
                            </a>
                            <form method="POST" action="{{ route('kejadian-led.verify', $kejadian) }}">
                                @csrf
                                <button name="status_verifikasi" value="approved" class="{{ $btnSetujuClass }}">Setuju</button>
                            </form>
                            <button type="button" data-reject-trigger
                                data-reject-action="{{ route('kejadian-led.verify', $kejadian) }}"
                                data-reject-field="catatan_verifikasi"
                                data-reject-title="Tolak Bukti Kejadian LED"
                                class="{{ $btnTolakClass }}">
                                Tolak
                            </button>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada bukti kejadian yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pendingEvidence->links() }}</div>
        </section>

        {{-- 5. Permintaan Edit & Hapus --}}
        <section id="antrean-permintaan" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Permintaan Edit dan Hapus</h2>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($permintaan as $item)
                    @php($requestRisk = $item->subjectRisk())
                    <article class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $item->subjectDescription() }}</strong>
                            <span @class([
                                'inline-flex items-center gap-1.5 text-xs font-semibold',
                                'text-amber-700' => $item->status === 'pending',
                                'text-emerald-700' => $item->status === 'approved',
                                'text-red-700' => $item->status !== 'pending' && $item->status !== 'approved',
                            ])>
                                <span @class([
                                    'h-2 w-2 rounded-full',
                                    'bg-amber-500' => $item->status === 'pending',
                                    'bg-emerald-600' => $item->status === 'approved',
                                    'bg-red-600' => $item->status !== 'pending' && $item->status !== 'approved',
                                ])></span>
                                {{ $item->status === 'pending' ? 'Menunggu' : ($item->status === 'approved' ? 'Disetujui' : 'Ditolak') }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $item->action === 'delete' ? 'Permintaan hapus' : 'Permintaan edit' }}
                            · {{ $item->requester?->name ?? 'Pengguna tidak diketahui' }}
                            · {{ $item->created_at->format('d/m/Y H:i') }}
                            @if ($requestRisk?->bidang)
                                · Bidang {{ $requestRisk->bidang->nama }}
                            @endif
                        </p>
                        @if ($item->action === 'update' && $item->payload)
                            <dl class="mt-2.5 grid gap-x-4 gap-y-1 rounded-md border border-slate-200/80 bg-white p-3 text-xs sm:grid-cols-2">
                                @foreach ($item->payload as $field => $value)
                                    @continue(in_array($field, ['bukti_path', 'file_bukti'], true))
                                    <div>
                                        <dt class="inline font-semibold text-slate-700">{{ str_replace('_', ' ', ucfirst($field)) }}:</dt>
                                        <dd class="inline text-slate-600">{{ $value === null ? '—' : (is_scalar($value) ? $value : json_encode($value)) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                        @if ($item->review_note)
                            <p class="mt-2 text-xs text-slate-600">Alasan / Catatan: {{ $item->review_note }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            @if ($item->action === 'update' && isset($item->payload['bukti_path']))
                                <a class="{{ $btnBuktiClass }}" href="{{ route('persetujuan.evidence', $item) }}">
                                    <svg class="h-3.5 w-3.5 text-[#005FAC]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    Lihat Bukti Perubahan
                                </a>
                            @endif
                            @if ($item->status === 'pending' && (int) $item->requested_by !== (int) auth()->id())
                                @if ($item->subject())
                                    <form method="POST" action="{{ route('persetujuan.approve', $item) }}">
                                        @csrf
                                        <button class="{{ $btnSetujuClass }}">Setuju</button>
                                    </form>
                                @endif
                                <button type="button" data-reject-trigger
                                    data-reject-action="{{ route('persetujuan.reject', $item) }}"
                                    data-reject-field="review_note"
                                    data-reject-include-status="false"
                                    data-reject-title="Tolak Permintaan Perubahan"
                                    class="{{ $btnTolakClass }}">
                                    Tolak
                                </button>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada permintaan edit atau hapus.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $permintaan->links() }}</div>
        </section>

        {{-- 6. Ringkasan Backup Historis Terbaru --}}
        @if ($riwayatTerbaru->isNotEmpty())
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-[#005FAC]">Riwayat Historis Terbaru (Ditolak / Edit / Hapus)</h2>
                </div>
                <div class="mt-3 divide-y divide-slate-100 text-xs">
                    @foreach ($riwayatTerbaru as $log)
                        <div class="py-2.5">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <span class="font-semibold text-slate-800">{{ $log->label_aksi }} · {{ $log->ringkasan }}</span>
                                <span class="text-slate-500">{{ $log->terjadi_pada?->format('d/m/Y H:i') }} · {{ $log->pelaku?->name ?? 'Sistem' }}</span>
                            </div>
                            @if ($log->alasan)
                                <p class="mt-0.5 text-slate-600">Alasan: {{ $log->alasan }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @include('partials.reject_modal')
@endsection
