@extends('layouts.app')
@section('title', 'Persetujuan & Validasi')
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
            <p class="mt-0.5 text-sm text-slate-500">Periksa laporan progres mitigasi, nilai aktual IRU, serta permintaan ubah/hapus dari bidang.</p>
        </div>

        {{-- Ringkasan 3 Antrean Utama --}}
        <div class="grid grid-cols-1 divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <a href="#antrean-progres" class="block px-5 py-3.5 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Progres Mitigasi Menunggu</p>
                <p class="mt-0.5 text-2xl font-bold text-[#005FAC]">{{ $pendingProgress->total() }}</p>
            </a>
            <a href="#antrean-iru" class="block px-5 py-3.5 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Laporan Aktual IRU Menunggu</p>
                <p class="mt-0.5 text-2xl font-bold text-[#005FAC]">{{ $pendingIru->total() }}</p>
            </a>
            <a href="#antrean-permintaan" class="block px-5 py-3.5 transition hover:bg-slate-50">
                <p class="text-xs font-medium text-slate-500">Permintaan Ubah / Hapus</p>
                <p class="mt-0.5 text-2xl font-bold text-slate-900">{{ $permintaan->total() }}</p>
            </a>
        </div>

        {{-- 1. Validasi Progres Mitigasi --}}
        <section id="antrean-progres" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Antrean Progres Mitigasi Bulanan</h2>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($pendingProgress as $progres)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ $progres->rencana->risiko->bidang?->nama ?? 'Tanpa Bidang' }} · {{ \Illuminate\Support\Str::limit($progres->rencana->risiko->kejadian_risiko, 70) }}</strong>
                            <span class="text-xs text-slate-500">Bulan {{ $progres->bulan }}/{{ $progres->tahun }} · {{ $progres->user?->name ?? 'PIC Bidang' }}</span>
                        </div>
                        <div class="{{ $richTextClass }}">{!! $progres->deskripsi_progres !!}</div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            @if ($progres->bukti_path || $progres->file_bukti)
                                <a class="{{ $btnBuktiClass }}" href="{{ route('progres.evidence', $progres) }}">Lihat Bukti Progres</a>
                            @endif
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

        {{-- 2. Validasi Laporan Aktual IRU --}}
        <section id="antrean-iru" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Antrean Laporan Aktual IRU</h2>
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
                    <p class="text-sm text-slate-500">Tidak ada laporan aktual IRU yang menunggu validasi.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $pendingIru->links() }}</div>
        </section>

        {{-- 3. Permintaan Edit / Hapus (Progres, IRU, dll.) --}}
        <section id="antrean-permintaan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-[#005FAC]">Permintaan Perubahan / Penghapusan</h2>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($permintaan as $item)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="text-slate-900">{{ strtoupper($item->action) }} · {{ str_replace('_', ' ', $item->subject_type) }} #{{ $item->subject_id }}</strong>
                            <span class="text-xs font-semibold {{ $item->status === 'pending' ? 'text-amber-700' : ($item->status === 'approved' ? 'text-emerald-700' : 'text-red-700') }}">
                                {{ strtoupper($item->status) }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Diajukan oleh {{ $item->requester?->name ?? 'Pengguna' }} · {{ $item->created_at?->format('d/m/Y H:i') }}
                        </p>
                        @if ($item->status === 'pending' && (int) $item->requested_by !== (int) auth()->id())
                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                                @if (!empty($item->payload['bukti_path']))
                                    <a class="{{ $btnBuktiClass }}" href="{{ route('persetujuan.evidence', $item) }}">Lihat Bukti</a>
                                @endif
                                <form method="POST" action="{{ route('persetujuan.approve', $item) }}">
                                    @csrf
                                    <button type="submit" class="{{ $btnSetujuClass }}">Setuju</button>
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
                            <p class="mt-2 text-xs text-slate-600">Catatan: {{ $item->review_note }}</p>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada permintaan perubahan atau penghapusan.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $permintaan->links() }}</div>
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
                        placeholder="Jelaskan apa yang perlu diperbaiki oleh PIC bidang..."></textarea>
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
            const modal = document.getElementById('reject-modal');
            const form = document.getElementById('reject-modal-form');
            const title = document.getElementById('reject-modal-title');
            const textarea = document.getElementById('reject-note');
            const cancelBtn = document.getElementById('reject-modal-cancel');
            if (!modal || !form) return;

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

            cancelBtn?.addEventListener('click', () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });
        })();
    </script>
@endsection
