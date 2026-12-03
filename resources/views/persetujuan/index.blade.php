@extends('layouts.app')
@section('title', 'Persetujuan Perubahan')
@section('content')
    @php
        $richTextClass = 'rich-text-content mt-2 break-words text-sm text-slate-800 [&_p]:mb-1 [&_ol]:my-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:my-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_li]:pl-1 [&_a]:break-all [&_a]:text-[#005FAC] [&_a]:underline [&_strong]:font-semibold [&_b]:font-semibold [&_em]:italic [&_i]:italic';
        $jumlahPendingPermintaan = $permintaan->where('status', 'pending')->count();
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Persetujuan &amp; Validasi</h1>
            <p class="mt-0.5 text-sm text-slate-500">Periksa bukti pendukung dan sahkan atau tolak pengajuan dari bidang.</p>
        </div>

        {{-- Ringkasan Antrean (klik untuk langsung menuju bagian terkait) --}}
        <div class="grid grid-cols-2 divide-x divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white sm:grid-cols-4 sm:divide-y-0">
            <a href="#antrean-led" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Bukti Kejadian LED</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $pendingEvidence->total() }}</p>
            </a>
            <a href="#antrean-rencana" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Rencana Mitigasi</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $pendingPlans->total() }}</p>
            </a>
            <a href="#antrean-progres" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Progres Mitigasi</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $pendingProgress->total() }}</p>
            </a>
            <a href="#antrean-permintaan" class="block px-4 py-3 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Permintaan Edit / Hapus</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $permintaan->total() }}</p>
            </a>
        </div>

        {{-- 1. Validasi Bukti Kejadian LED --}}
        <section id="antrean-led" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Validasi bukti kejadian LED</h2>
                <p class="mt-0.5 text-xs text-slate-500">Kejadian dari bidang lain belum dihitung sebagai kejadian terverifikasi sampai bukti dinyatakan sah.</p>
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
                        <a class="mt-2 inline-block text-xs font-semibold text-[#005FAC] hover:underline" href="{{ route('kejadian-led.evidence', $kejadian) }}">Lihat bukti kejadian</a>
                        <form method="POST" action="{{ route('kejadian-led.verify', $kejadian) }}" class="mt-3 flex flex-wrap items-end gap-2 border-t border-slate-200/80 pt-3">
                            @csrf
                            <label class="min-w-60 flex-1 text-xs font-medium text-slate-600">
                                Catatan validasi
                                <input name="catatan_verifikasi" maxlength="2000" placeholder="Opsional"
                                    class="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                            </label>
                            <button name="status_verifikasi" value="approved"
                                class="h-9 rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                Bukti sah
                            </button>
                            <button name="status_verifikasi" value="rejected"
                                class="h-9 rounded-lg border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                Tolak bukti
                            </button>
                        </form>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada bukti kejadian yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pendingEvidence->links() }}</div>
        </section>

        {{-- 2. Validasi Rencana Mitigasi --}}
        <section id="antrean-rencana" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Validasi rencana mitigasi</h2>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingPlans as $rencana)
                    <article class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $rencana->risiko->bidang->nama }} · Risiko #{{ $rencana->risiko_id }}</strong>
                            <span class="text-xs text-slate-500">Diajukan oleh {{ $rencana->user?->name ?? 'Pengguna tidak diketahui' }}</span>
                        </div>
                        <div class="{{ $richTextClass }}">{!! $rencana->deskripsi_rencana !!}</div>
                        <a class="mt-2 inline-block text-xs font-semibold text-[#005FAC] hover:underline" href="{{ route('rencana.evidence', $rencana) }}">Lihat bukti rencana</a>
                        <form method="POST" action="{{ route('rencana.verify', $rencana) }}" class="mt-3 flex flex-wrap items-end gap-2 border-t border-slate-200/80 pt-3">
                            @csrf
                            <label class="min-w-60 flex-1 text-xs font-medium text-slate-600">
                                Catatan validasi
                                <input name="catatan_verifikasi" maxlength="2000" placeholder="Opsional"
                                    class="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                            </label>
                            <button name="status_verifikasi" value="approved"
                                class="h-9 rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                Sahkan rencana
                            </button>
                            <button name="status_verifikasi" value="rejected"
                                class="h-9 rounded-lg border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                Tolak rencana
                            </button>
                        </form>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada rencana mitigasi yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pendingPlans->links() }}</div>
        </section>

        {{-- 3. Validasi Progres Mitigasi --}}
        <section id="antrean-progres" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Validasi progres mitigasi</h2>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingProgress as $progres)
                    <article class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $progres->rencana->risiko->bidang->nama }} · Risiko #{{ $progres->rencana->risiko_id }}</strong>
                            <span class="text-xs text-slate-500">{{ $progres->bulan }}/{{ $progres->tahun }} · Diajukan oleh {{ $progres->user?->name ?? 'Pengguna tidak diketahui' }}</span>
                        </div>
                        <div class="{{ $richTextClass }}">{!! $progres->deskripsi_progres !!}</div>
                        <a class="mt-2 inline-block text-xs font-semibold text-[#005FAC] hover:underline" href="{{ route('progres.evidence', $progres) }}">Lihat bukti progres</a>
                        <form method="POST" action="{{ route('progres.verify', $progres) }}" class="mt-3 flex flex-wrap items-end gap-2 border-t border-slate-200/80 pt-3">
                            @csrf
                            <label class="min-w-60 flex-1 text-xs font-medium text-slate-600">
                                Catatan validasi
                                <input name="catatan_verifikasi" maxlength="2000" placeholder="Opsional"
                                    class="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                            </label>
                            <button name="status_verifikasi" value="approved"
                                class="h-9 rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                Sahkan progres
                            </button>
                            <button name="status_verifikasi" value="rejected"
                                class="h-9 rounded-lg border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                Tolak progres
                            </button>
                        </form>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada progres mitigasi yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pendingProgress->links() }}</div>
        </section>

        {{-- 4. Permintaan Edit & Hapus --}}
        <section id="antrean-permintaan" class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Permintaan edit dan hapus</h2>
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
                            @if (isset($item->payload['bukti_path']))
                                <a class="mt-2 inline-block text-xs font-semibold text-[#005FAC] hover:underline" href="{{ route('persetujuan.evidence', $item) }}">Lihat bukti perubahan</a>
                            @endif
                        @endif
                        @if ($item->review_note)
                            <p class="mt-2 text-xs text-slate-600">Catatan reviewer: {{ $item->review_note }}</p>
                        @endif
                        @if ($item->status === 'pending' && (int) $item->requested_by !== (int) auth()->id())
                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                                @if ($item->subject())
                                    <form method="POST" action="{{ route('persetujuan.approve', $item) }}">
                                        @csrf
                                        <button class="h-9 rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800">Setujui</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('persetujuan.reject', $item) }}" class="flex flex-1 flex-wrap items-center gap-2">
                                    @csrf
                                    <input name="review_note" maxlength="2000" placeholder="Alasan penolakan (opsional)"
                                        class="h-9 min-w-52 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                    <button class="h-9 rounded-lg border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">Tolak</button>
                                </form>
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada permintaan edit atau hapus.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $permintaan->links() }}</div>
        </section>
    </div>
@endsection
