@extends('layouts.app')
@section('title', 'Formulir Mitigasi Risiko')
@section('content')
    @php
        $isPrivileged = auth()->user()->canApproveRiskSubstantive();
        $isAnyValidator = auth()->user()->isValidatorForAnyBidang();
        $statusBadge = [
            'approved' => ['label' => 'Disetujui (Final)', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-800'],
            'pending_kabid' => ['label' => 'Menunggu Validasi Kepala Bidang', 'class' => 'border-sky-200 bg-sky-50 text-sky-800'],
            'pending' => ['label' => 'Menunggu Final Approval Admin', 'class' => 'border-amber-200 bg-amber-50 text-amber-800'],
            'rejected' => ['label' => 'Perlu Perbaikan (Ditolak)', 'class' => 'border-red-200 bg-red-50 text-red-800'],
            'belum' => ['label' => 'Belum Diisi', 'class' => 'border-slate-200 bg-slate-100 text-slate-600'],
        ];
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Formulir Mitigasi Risiko | {{ $tahun }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    @if ($isPrivileged)
                        Kelola, isi, dan lakukan cross-check formulir mitigasi dari seluruh bidang, lalu ekspor ke PDF resmi.
                    @else
                        Lengkapi rencana mitigasi untuk setiap kejadian risiko yang ditugaskan ke bidang Anda.
                    @endif
                </p>
            </div>
            @if ($isPrivileged)
                <a href="{{ route('formulir-mitigasi.export-pdf', array_filter(['tahun' => $tahun, 'bidang_id' => $bidangId])) }}"
                    class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#005FAC] px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-[#004b8a]">
                    Export PDF Formulir Mitigasi
                </a>
            @endif
        </div>

        {{-- Filter Sederhana --}}
        <form method="GET" action="{{ route('formulir-mitigasi.index') }}"
            class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/90 bg-white px-4 py-3 shadow-xs">
            <label class="text-xs font-medium text-slate-600">
                <span class="mb-1 block">Tahun</span>
                <input type="number" name="tahun" min="2020" max="2100" value="{{ $tahun }}"
                    onchange="this.form.submit()"
                    class="h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
            </label>
            @if ($isPrivileged)
                <label class="text-xs font-medium text-slate-600">
                    <span class="mb-1 block">Bidang</span>
                    <select name="bidang_id" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                        <option value="">Semua Bidang</option>
                        @foreach ($bidangList as $b)
                            <option value="{{ $b->id }}" @selected($bidangId === $b->id)>{{ $b->nama }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="text-xs font-medium text-slate-600">
                <span class="mb-1 block">Status Pengisian</span>
                <select name="status" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="belum" @selected($statusFilter === 'belum')>Belum Diisi ({{ $ringkasan['belum'] }})</option>
                    <option value="pending_kabid" @selected($statusFilter === 'pending_kabid')>Menunggu Validasi Kabid ({{ $ringkasan['pending_kabid'] }})</option>
                    <option value="pending" @selected($statusFilter === 'pending')>Menunggu Final Admin ({{ $ringkasan['pending'] }})</option>
                    <option value="rejected" @selected($statusFilter === 'rejected')>Perlu Perbaikan ({{ $ringkasan['rejected'] }})</option>
                    <option value="approved" @selected($statusFilter === 'approved')>Disetujui ({{ $ringkasan['approved'] }})</option>
                </select>
            </label>
            <noscript>
                <button type="submit" class="h-9 rounded-lg border border-slate-300 px-3 text-sm font-medium text-slate-700">Tampilkan</button>
            </noscript>
        </form>

        {{-- Ringkasan Status Persetujuan (Dipisah jelas antara Kabid & Admin) --}}
        <div class="grid grid-cols-2 divide-x divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs sm:grid-cols-5 sm:divide-y-0">
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-slate-500">Total Risiko</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $ringkasan['total'] }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-sky-700">Menunggu Kabid</p>
                <p class="mt-0.5 text-xl font-bold text-sky-800">{{ $ringkasan['pending_kabid'] }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-amber-700">Menunggu Admin</p>
                <p class="mt-0.5 text-xl font-bold text-amber-700">{{ $ringkasan['pending'] }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-emerald-700">Disetujui Final</p>
                <p class="mt-0.5 text-xl font-bold text-emerald-700">{{ $ringkasan['approved'] }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-slate-500">Belum Diisi / Ditolak</p>
                <p class="mt-0.5 text-xl font-bold {{ ($ringkasan['belum'] + $ringkasan['rejected']) > 0 ? 'text-red-600' : 'text-slate-900' }}">
                    {{ $ringkasan['belum'] + $ringkasan['rejected'] }}
                </p>
            </div>
        </div>

        {{-- Daftar Kartu Formulir Mitigasi per Kejadian Risiko --}}
        <div class="space-y-4">
            @forelse ($daftarRisiko as $r)
                @php
                    $fm = $r->formulirMitigasi;
                    $statusKey = $fm ? $fm->status_verifikasi : 'belum';
                    $badge = $statusBadge[$statusKey] ?? $statusBadge['belum'];
                    $defaultOpsi = $r->jenis_risiko === 'upside'
                        ? 'Eksploitasi Risiko'
                        : 'Mengurangi KEMUNGKINAN Terjadinya Risiko';
                    $nilaiOpsi = $fm?->opsi_mitigasi ?? $defaultOpsi;
                    $nilaiPj = $fm?->penanggung_jawab ?: ($r->bidang?->nama ?? '');
                    $formPanelId = 'form-mitigasi-' . $r->id;
                    $bukaOtomatis = $fm === null && ! $isPrivileged;
                    $canValidateThisBidang = auth()->user()->canValidateBidang($r->bidang_id) && ! $isPrivileged;
                    $permintaanFm = $fm ? ($permintaanFormulirMap[$fm->id] ?? null) : null;
                    $submitLabel = match (true) {
                        $isPrivileged => 'Simpan & Setujui',
                        $canValidateThisBidang => 'Kirim ke Admin',
                        default => 'Kirim ke Kabid',
                    };
                @endphp

                <article class="overflow-hidden rounded-2xl border {{ $statusKey === 'rejected' ? 'border-red-300' : 'border-slate-200/90' }} bg-white shadow-xs">
                    {{-- Header Kartu Risiko --}}
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-md bg-[#005FAC] px-2 py-0.5 text-xs font-bold text-white">
                                    {{ $r->kode_risiko ?: ('#' . $loop->iteration) }}
                                </span>
                                <span class="text-xs font-semibold text-slate-600">{{ $r->bidang?->nama ?? 'Belum di-assign' }}</span>
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </div>
                            <h2 class="mt-1.5 text-base font-bold text-slate-900">{{ $r->kejadian_risiko }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Sasaran: {{ $r->sasaran }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" data-toggle-target="{{ $formPanelId }}"
                                class="inline-flex h-9 items-center rounded-lg border border-[#005FAC]/30 bg-white px-3.5 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5">
                                {{ $fm ? ($statusKey === 'rejected' ? 'Perbaiki Formulir' : 'Ubah Formulir') : 'Isi Formulir' }}
                            </button>

                            @if ($canValidateThisBidang && $fm && $fm->status_verifikasi === 'pending_kabid' && (int) $fm->diisi_oleh !== (int) auth()->id())
                                <form method="POST" action="{{ route('formulir-mitigasi.verify', $fm) }}" class="inline">
                                    @csrf
                                    <button type="submit" name="status_verifikasi" value="approved"
                                        class="inline-flex h-9 items-center rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                        Validasi &amp; Teruskan ke Admin
                                    </button>
                                </form>
                                <button type="button" data-fm-reject-trigger
                                    data-reject-action="{{ route('formulir-mitigasi.verify', $fm) }}"
                                    data-reject-title="Tolak Formulir Mitigasi ({{ $r->kode_risiko ?: ('#' . $loop->iteration) }})"
                                    class="inline-flex h-9 items-center rounded-lg border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                    Tolak
                                </button>
                            @endif

                            @if ($isPrivileged && $fm && $fm->status_verifikasi !== 'approved' && (int) $fm->diisi_oleh !== (int) auth()->id())
                                @if ($fm->status_verifikasi === 'pending_kabid')
                                    <button type="button" data-fm-superaccess-trigger
                                        data-superaccess-action="{{ route('formulir-mitigasi.verify', $fm) }}"
                                        data-superaccess-title="Setujui Langsung / Superaccess ({{ $r->kode_risiko ?: ('#' . $loop->iteration) }})"
                                        class="inline-flex h-9 items-center rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                        Setujui (Superaccess)
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('formulir-mitigasi.verify', $fm) }}" class="inline">
                                        @csrf
                                        <button type="submit" name="status_verifikasi" value="approved"
                                            class="inline-flex h-9 items-center rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                            Setujui (Final)
                                        </button>
                                    </form>
                                @endif
                            @endif

                            @if ($isPrivileged && $fm && $fm->status_verifikasi !== 'rejected')
                                <button type="button" data-fm-reject-trigger
                                    data-reject-action="{{ route('formulir-mitigasi.verify', $fm) }}"
                                    data-reject-title="Tolak Formulir Mitigasi ({{ $r->kode_risiko ?: ('#' . $loop->iteration) }})"
                                    class="inline-flex h-9 items-center rounded-lg border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                    Tolak
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Indikator 3 Tahap Persetujuan (Sederhana & Mudah Dibaca Orang Awam) --}}
                    @if ($fm)
                        @php
                            $stepKabidSelesai = in_array($fm->status_verifikasi, ['pending', 'approved'], true);
                            $stepAdminSelesai = $fm->status_verifikasi === 'approved';
                            $stepDitolak = $fm->status_verifikasi === 'rejected';
                        @endphp
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 border-b border-slate-100 bg-white px-5 py-2.5 text-xs">
                            <span class="inline-flex items-center gap-1.5 font-medium text-emerald-700">
                                <span class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-bold">1</span>
                                Diisi {{ $fm->pengisi?->name ?? 'PIC' }}
                            </span>
                            <span class="text-slate-300">→</span>
                            <span class="inline-flex items-center gap-1.5 font-medium {{ $stepKabidSelesai ? 'text-emerald-700' : ($stepDitolak && ! $fm->disetujui_kabid_oleh ? 'text-red-700' : 'text-sky-700') }}">
                                <span class="inline-flex h-4 w-4 items-center justify-center rounded-full text-[10px] font-bold {{ $stepKabidSelesai ? 'bg-emerald-100' : ($stepDitolak && ! $fm->disetujui_kabid_oleh ? 'bg-red-100' : 'bg-sky-100') }}">2</span>
                                @if ($stepKabidSelesai)
                                    Kabid: Disetujui{{ $fm->disetujuiKabidOleh ? ' (' . $fm->disetujuiKabidOleh->name . ')' : '' }}
                                @elseif ($stepDitolak && ! $fm->disetujui_kabid_oleh)
                                    Kabid: Ditolak
                                @else
                                    Kabid: Menunggu Validasi
                                @endif
                            </span>
                            <span class="text-slate-300">→</span>
                            <span class="inline-flex items-center gap-1.5 font-medium {{ $stepAdminSelesai ? 'text-emerald-700' : ($stepDitolak && $fm->disetujui_kabid_oleh ? 'text-red-700' : ($fm->status_verifikasi === 'pending' ? 'text-amber-700' : 'text-slate-400')) }}">
                                <span class="inline-flex h-4 w-4 items-center justify-center rounded-full text-[10px] font-bold {{ $stepAdminSelesai ? 'bg-emerald-100' : ($stepDitolak && $fm->disetujui_kabid_oleh ? 'bg-red-100' : ($fm->status_verifikasi === 'pending' ? 'bg-amber-100' : 'bg-slate-100')) }}">3</span>
                                @if ($stepAdminSelesai)
                                    Admin: Disetujui Final{{ $fm->verifikator ? ' (' . $fm->verifikator->name . ')' : '' }}
                                @elseif ($stepDitolak && $fm->disetujui_kabid_oleh)
                                    Admin: Ditolak
                                @elseif ($fm->status_verifikasi === 'pending')
                                    Admin: Menunggu Final Approval
                                @else
                                    Admin: Belum Tahapnya
                                @endif
                            </span>
                        </div>
                    @endif

                    {{-- Peringatan Penolakan Formulir Utama --}}
                    @if ($fm && $fm->status_verifikasi === 'rejected' && $fm->catatan_verifikasi)
                        <div class="border-b border-red-200 bg-red-50/70 px-5 py-3 text-sm text-red-900">
                            <span class="font-bold">Alasan Penolakan:</span> {{ $fm->catatan_verifikasi }}
                        </div>
                    @endif

                    {{-- Progres Usulan Perubahan Formulir Mitigasi (Terlihat oleh PIC, Kabid, dan Admin) --}}
                    @if ($permintaanFm)
                        @php
                            $pfmClass = match ($permintaanFm->status) {
                                'pending_kabid' => 'border-sky-200 bg-sky-50/70 text-sky-900',
                                'pending' => 'border-amber-200 bg-amber-50/70 text-amber-900',
                                'approved' => 'border-emerald-200 bg-emerald-50/60 text-emerald-900',
                                'rejected' => 'border-red-200 bg-red-50/70 text-red-900',
                                default => 'border-slate-200 bg-slate-50 text-slate-700',
                            };
                            $pfmLabel = match ($permintaanFm->status) {
                                'pending_kabid' => 'Menunggu Validasi Kepala Bidang',
                                'pending' => 'Disetujui Kepala Bidang — Menunggu Final Approval Admin/SKKI',
                                'approved' => 'Usulan Perubahan Disetujui (Final)',
                                'rejected' => 'Usulan Perubahan Ditolak',
                                default => strtoupper((string) $permintaanFm->status),
                            };
                            $pfmNote = $permintaanFm->review_note ?: $permintaanFm->catatan_kabid;
                        @endphp
                        <div class="border-b px-5 py-2.5 text-xs {{ $pfmClass }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span>
                                    <strong class="font-semibold">Status Edit Terakhir:</strong> {{ $pfmLabel }}
                                    @if ($permintaanFm->disetujuiKabidOleh && in_array($permintaanFm->status, ['pending', 'approved'], true))
                                        · Validasi Kabid: {{ $permintaanFm->disetujuiKabidOleh->name }} ({{ $permintaanFm->disetujui_kabid_pada?->format('d/m/Y H:i') }})
                                    @endif
                                    @if ($permintaanFm->reviewer && in_array($permintaanFm->status, ['approved', 'rejected'], true))
                                        · Ditinjau: {{ $permintaanFm->reviewer->name }} ({{ $permintaanFm->reviewed_at?->format('d/m/Y H:i') }})
                                    @endif
                                </span>
                                <span class="text-[11px] opacity-80">Diajukan {{ $permintaanFm->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            @if ($permintaanFm->status === 'rejected' && $pfmNote)
                                <p class="mt-1 font-medium">Alasan Penolakan: {{ $pfmNote }}</p>
                            @endif
                        </div>
                    @endif

                    {{-- Ringkasan Isi Formulir (Tampil langsung bila sudah diisi agar mudah dibaca & di-cross-check) --}}
                    @if ($fm)
                        <div class="grid gap-3 px-5 py-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Opsi Mitigasi Risiko</div>
                                <div class="mt-1 font-semibold text-slate-900">{{ $fm->opsi_mitigasi }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3 sm:col-span-2">
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Rencana Aksi Mitigasi Risiko</div>
                                <div class="mt-1 whitespace-pre-line text-slate-800">{{ $fm->rencana_aksi }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Output &amp; Target</div>
                                <div class="mt-1 font-medium text-slate-900">{{ $fm->output }}</div>
                                <div class="mt-0.5 text-xs text-slate-600">Target: <strong>{{ $fm->target }}</strong></div>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Kendala</div>
                                <div class="mt-1 text-slate-800">{{ $fm->kendala ?: 'tidak ada' }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Sumber Daya Dibutuhkan</div>
                                <div class="mt-1 text-slate-800">{{ $fm->sumber_daya ?: '-' }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Jadwal Implementasi</div>
                                <div class="mt-1 text-slate-800">{{ $fm->jadwal_implementasi ?: '-' }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Penanggung Jawab</div>
                                <div class="mt-1 font-semibold text-[#005FAC]">{{ $fm->penanggung_jawab ?: ($r->bidang?->nama ?? '-') }}</div>
                            </div>
                        </div>
                    @endif

                    {{-- Form Pengisian / Perbaikan (Ramah Orang Awam) --}}
                    <div id="{{ $formPanelId }}" class="{{ $bukaOtomatis ? '' : 'hidden' }} border-t border-slate-200 bg-[#F8FAFC] px-5 py-4">
                        @if ($fm && $fm->status_verifikasi === 'approved' && ! $isPrivileged)
                            <div class="mb-3 rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs text-sky-900">
                                Formulir ini sudah <strong>Disetujui Final</strong>. Perubahan yang Anda kirim akan diteruskan sebagai <strong>usulan edit ke {{ $canValidateThisBidang ? 'Admin/SKKI' : 'Kepala Bidang' }}</strong> tanpa mengunci pelaporan progres bulanan yang sedang berjalan.
                            </div>
                        @endif
                        <form method="POST" action="{{ route('formulir-mitigasi.upsert', $r) }}" class="space-y-4">
                            @csrf
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-700">1. Opsi Mitigasi Risiko <span class="text-red-600">*</span></label>
                                    <select name="opsi_mitigasi" required
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none">
                                        @foreach ($opsiMitigasiList as $opsi)
                                            <option value="{{ $opsi }}" @selected($nilaiOpsi === $opsi)>{{ $opsi }}</option>
                                        @endforeach
                                        @if (! in_array($nilaiOpsi, $opsiMitigasiList, true))
                                            <option value="{{ $nilaiOpsi }}" selected>{{ $nilaiOpsi }}</option>
                                        @endif
                                    </select>
                                    <p class="mt-1 text-[11px] text-slate-500">Pilih strategi penanganan yang sesuai dengan jenis risikonya.</p>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-700">2. Penanggung Jawab</label>
                                    <input type="text" name="penanggung_jawab" value="{{ $nilaiPj }}"
                                        placeholder="Contoh: Bidang PPA I"
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none">
                                    <p class="mt-1 text-[11px] text-slate-500">Terisi otomatis dari bidang yang di-assign (dapat ditambah jika lintas bidang).</p>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">3. Rencana Aksi Mitigasi Risiko <span class="text-red-600">*</span></label>
                                <textarea name="rencana_aksi" rows="3" required
                                    placeholder="Tuliskan langkah konkret yang akan dilakukan. Pisahkan dengan baris baru jika lebih dari satu poin."
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none">{{ $fm?->rencana_aksi }}</textarea>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-700">4. Output <span class="text-red-600">*</span></label>
                                    <input type="text" name="output" value="{{ $fm?->output }}" required
                                        placeholder="Contoh: Laporan kegiatan"
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-700">5. Target <span class="text-red-600">*</span></label>
                                    <input type="text" name="target" value="{{ $fm?->target }}" required
                                        placeholder="Contoh: 2 atau 4"
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-700">6. Sumber Daya Dibutuhkan</label>
                                    <input type="text" name="sumber_daya" value="{{ $fm?->sumber_daya ?? 'SDM dan regulasi' }}"
                                        placeholder="Contoh: SDM dan regulasi"
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-700">7. Jadwal Implementasi</label>
                                    <input type="text" name="jadwal_implementasi" value="{{ $fm?->jadwal_implementasi ?? 'Triwulanan' }}"
                                        placeholder="Contoh: Triwulanan"
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none">
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">8. Kendala</label>
                                <input type="text" name="kendala" value="{{ $fm?->kendala }}"
                                    placeholder="Contoh: jadwal padat sehingga harus menyusun rencana kegiatan yang tepat (atau tulis: tidak ada)"
                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none">
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                                <button type="button" data-toggle-target="{{ $formPanelId }}"
                                    class="h-9 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Tutup
                                </button>
                                <button type="submit"
                                    class="h-9 rounded-lg bg-[#005FAC] px-5 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                                    {{ $submitLabel }}
                                </button>
                            </div>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200/90 bg-white p-8 text-center text-sm text-slate-500 shadow-xs">
                    Belum ada kejadian risiko aktif yang di-assign untuk tahun {{ $tahun }}.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Modal Penolakan (Kabid / Plt / Admin — Wajib Alasan) --}}
    @if ($isPrivileged || $isAnyValidator)
        <div id="fm-reject-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
                <h3 id="fm-reject-title" class="text-base font-bold text-slate-900">Tolak Formulir Mitigasi</h3>
                <form id="fm-reject-form" method="POST" action="" class="mt-3 space-y-3">
                    @csrf
                    <input type="hidden" name="status_verifikasi" value="rejected">
                    <div>
                        <label for="fm-reject-note" class="mb-1 block text-xs font-semibold text-slate-700">Alasan Penolakan (wajib diisi)</label>
                        <textarea id="fm-reject-note" name="catatan_verifikasi" rows="3" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005FAC] focus:outline-none"
                            placeholder="Tuliskan bagian yang perlu dilengkapi atau diperbaiki oleh bidang..."></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" id="fm-reject-cancel"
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
    @endif

    {{-- Modal Superaccess Approval Admin (Wajib Alasan Tertulis) --}}
    @if ($isPrivileged)
        <div id="fm-superaccess-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
                <h3 id="fm-superaccess-title" class="text-base font-bold text-slate-900">Setujui Langsung (Superaccess)</h3>
                <p class="mt-1 text-xs text-slate-500">Karena melompati tahap validasi Kepala Bidang, alasan tertulis wajib dicatat pada jejak audit.</p>
                <form id="fm-superaccess-form" method="POST" action="" class="mt-3 space-y-3">
                    @csrf
                    <input type="hidden" name="status_verifikasi" value="approved">
                    <div>
                        <label for="fm-superaccess-note" class="mb-1 block text-xs font-semibold text-slate-700">Alasan Superaccess (wajib diisi)</label>
                        <textarea id="fm-superaccess-note" name="catatan_verifikasi" rows="3" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005FAC] focus:outline-none"
                            placeholder="Contoh: Kepala Bidang sedang dinas luar / cuti mendesak..."></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" id="fm-superaccess-cancel"
                            class="h-9 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit"
                            class="h-9 rounded-lg bg-emerald-700 px-4 text-xs font-semibold text-white hover:bg-emerald-800">
                            Setujui &amp; Catat Alasan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        (function () {
            document.querySelectorAll('[data-toggle-target]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = document.getElementById(btn.dataset.toggleTarget);
                    if (target) {
                        target.classList.toggle('hidden');
                    }
                });
            });

            const rejectModal = document.getElementById('fm-reject-modal');
            const rejectForm = document.getElementById('fm-reject-form');
            const rejectTitle = document.getElementById('fm-reject-title');
            const rejectTextarea = document.getElementById('fm-reject-note');
            const rejectCancel = document.getElementById('fm-reject-cancel');
            if (rejectModal && rejectForm) {
                document.querySelectorAll('[data-fm-reject-trigger]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        rejectForm.action = btn.dataset.rejectAction || '';
                        rejectTitle.textContent = btn.dataset.rejectTitle || 'Tolak Formulir Mitigasi';
                        rejectTextarea.value = '';
                        rejectModal.classList.remove('hidden');
                        rejectModal.classList.add('flex');
                        rejectTextarea.focus();
                    });
                });
                rejectCancel?.addEventListener('click', () => {
                    rejectModal.classList.add('hidden');
                    rejectModal.classList.remove('flex');
                });
            }

            const saModal = document.getElementById('fm-superaccess-modal');
            const saForm = document.getElementById('fm-superaccess-form');
            const saTitle = document.getElementById('fm-superaccess-title');
            const saTextarea = document.getElementById('fm-superaccess-note');
            const saCancel = document.getElementById('fm-superaccess-cancel');
            if (saModal && saForm) {
                document.querySelectorAll('[data-fm-superaccess-trigger]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        saForm.action = btn.dataset.superaccessAction || '';
                        saTitle.textContent = btn.dataset.superaccessTitle || 'Setujui Langsung (Superaccess)';
                        saTextarea.value = '';
                        saModal.classList.remove('hidden');
                        saModal.classList.add('flex');
                        saTextarea.focus();
                    });
                });
                saCancel?.addEventListener('click', () => {
                    saModal.classList.add('hidden');
                    saModal.classList.remove('flex');
                });
            }
        })();
    </script>
@endsection
