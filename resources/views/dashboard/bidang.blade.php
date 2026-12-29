@extends('layouts.app')
@section('title', 'Dashboard ' . $bidang->nama)
@section('content')
    @php
        $labelPeriode =
            ($bulan ?? null) && isset($daftarBulan[$bulan])
                ? $daftarBulan[$bulan] . ' ' . $tahun
                : ($triwulan ? 'Triwulan ' . $triwulan . ' ' . $tahun : 'Tahun ' . $tahun);
        $jumlahTinggi = $risiko->filter(fn($r) => (int) $r->besaran_risiko >= 16)->count();
        $jumlahSedang = $risiko->filter(fn($r) => (int) $r->besaran_risiko >= 12 && (int) $r->besaran_risiko <= 15)->count();
        $jumlahRendah = $risiko->filter(fn($r) => (int) $r->besaran_risiko <= 11)->count();
        $bulanSingkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $namaBulanKewajiban = $daftarBulan[$bulanKewajiban ?? now()->month] ?? '';
        $kewajibanData = $kewajiban ?? ['total' => 0, 'sudah_progres' => 0, 'sudah_iru' => 0];
        $semuaDitolak = $daftarDitolak ?? collect();
        $approvalRingkas = $ringkasanApproval ?? ['pending_kabid' => 0, 'pending' => 0, 'rejected' => 0, 'approved' => 0];
        $statusApprovalList = $daftarStatusApproval ?? collect();
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Dashboard Bidang {{ $bidang->nama }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Periode {{ $labelPeriode }} · {{ $risiko->count() }} risiko aktif</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('risiko.export-profil-pdf', array_filter(['tahun' => $tahun, 'bulan' => $bulan])) }}"
                    class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Export PDF Profil
                </a>
                @if (auth()->user()->isPrivileged())
                    <a href="{{ route('risiko.create') }}"
                        class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                        + Tambah Risiko
                    </a>
                @endif
            </div>
        </div>

        @php
            $formRingkas = $formulirRingkasan ?? ['total' => $risiko->count(), 'disetujui' => 0, 'menunggu' => 0, 'ditolak' => 0, 'belum_isi' => 0];
            $formulirBelumSelesai = ($formRingkas['belum_isi'] ?? 0) + ($formRingkas['ditolak'] ?? 0);
        @endphp
        {{-- Filter Periode --}}
        <div class="rounded-2xl border border-slate-200/90 bg-white px-4 py-3 shadow-xs">
            @include('partials.filter')
        </div>

        {{-- Checklist Kewajiban Bulan Ini (Ringkas & Fokus) --}}
        <section id="kewajiban-bulan-ini" class="rounded-2xl border border-[#005FAC]/20 bg-white p-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#005FAC]">Kewajiban Bulan {{ $namaBulanKewajiban }} {{ $tahun }}</h2>
                    <p class="text-xs text-slate-500">Pastikan Formulir Mitigasi disetujui, lalu lengkapi laporan progres bulanan dan nilai aktual IRU.</p>
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                    <a href="{{ route('formulir-mitigasi.index', ['tahun' => $tahun]) }}" class="font-medium text-[#005FAC] hover:underline">
                        Formulir: <strong>{{ $formRingkas['disetujui'] }}/{{ $formRingkas['total'] }}</strong>
                    </a>
                    <span>Progres: <strong class="text-slate-900">{{ $kewajibanData['sudah_progres'] }}/{{ $kewajibanData['total'] }}</strong></span>
                    <span>IRU: <strong class="text-slate-900">{{ $kewajibanData['sudah_iru'] }}/{{ $kewajibanData['total'] }}</strong></span>
                    @if (!empty($periodeTerkunci))
                        <span class="font-semibold text-amber-700">· Periode Dikunci</span>
                    @endif
                </div>
            </div>

            @if ($semuaDitolak->isNotEmpty())
                <div class="mt-3 space-y-1.5 rounded-xl border border-red-200 bg-red-50/50 p-3">
                    <div class="text-xs font-bold text-red-800">Perlu Perbaikan ({{ $semuaDitolak->count() }} Pengajuan Ditolak)</div>
                    @foreach ($semuaDitolak as $itemTolak)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-red-100 bg-white px-3 py-2 text-xs">
                            <div class="min-w-0">
                                <span class="font-semibold text-slate-900">{{ $itemTolak['jenis'] }}</span>
                                <span class="text-slate-500">· {{ \Illuminate\Support\Str::limit($itemTolak['kejadian'], 65) }}</span>
                                @if (!empty($itemTolak['alasan']))
                                    <div class="mt-0.5 text-red-700">Catatan: {{ $itemTolak['alasan'] }}</div>
                                @endif
                            </div>
                            <a href="{{ $itemTolak['url'] ?? route('risiko.show', ['risiko' => $itemTolak['risiko_id'], 'tahun' => $tahun, 'bulan' => $bulanKewajiban ?? now()->month]) }}"
                               class="inline-flex h-7 shrink-0 items-center rounded-lg bg-[#005FAC] px-3 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                                Perbaiki Sekarang
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif

            @if (($daftarBelumLengkap ?? collect())->isNotEmpty() && empty($periodeTerkunci))
                <div class="mt-3 space-y-1.5">
                    @foreach ($daftarBelumLengkap->take(4) as $blm)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs">
                            <div class="min-w-0">
                                <span class="font-medium text-slate-800">{{ \Illuminate\Support\Str::limit($blm['risiko']->kejadian_risiko, 75) }}</span>
                                <span class="ml-1 text-amber-700">
                                    ({{ collect([$blm['butuh_progres'] ? 'Progres belum diisi' : null, $blm['butuh_iru'] ? 'IRU belum diisi' : null])->filter()->join(' · ') }})
                                </span>
                            </div>
                            <a href="{{ route('risiko.show', ['risiko' => $blm['risiko'], 'tahun' => $tahun, 'bulan' => $bulanKewajiban ?? now()->month]) }}"
                               class="inline-flex h-7 shrink-0 items-center rounded-lg border border-[#005FAC]/30 bg-white px-2.5 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5">
                                Isi Sekarang
                            </a>
                        </div>
                    @endforeach
                </div>
            @elseif (($kewajibanData['total'] ?? 0) > 0 && $semuaDitolak->isEmpty() && ($daftarBelumLengkap ?? collect())->isEmpty())
                <p class="mt-2.5 text-xs font-medium text-emerald-700">Seluruh kewajiban progres mitigasi dan IRU bulan {{ $namaBulanKewajiban }} sudah lengkap.</p>
            @endif
        </section>

        {{-- Pantauan Status Persetujuan Bidang (Ringkas & Ramah Pengguna Awam) --}}
        <section id="status-persetujuan-bidang" class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#005FAC]">Pantauan Status Persetujuan (Kabid &amp; Admin)</h2>
                    <p class="text-xs text-slate-500">Alur persetujuan: <strong class="text-slate-700">1. Kirim PIC</strong> → <strong class="text-sky-700">2. Validasi Kabid</strong> → <strong class="text-amber-700">3. Final Admin</strong> → <strong class="text-emerald-700">4. Disetujui</strong>.</p>
                </div>
                <a href="{{ route('formulir-mitigasi.index', ['tahun' => $tahun]) }}"
                    class="inline-flex h-8 items-center rounded-lg border border-[#005FAC]/30 bg-white px-3 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5">
                    Buka Formulir Mitigasi
                </a>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                <div class="rounded-xl border border-sky-200/80 bg-sky-50/50 px-3.5 py-2.5">
                    <p class="text-[11px] font-medium text-sky-800">Menunggu Kabid</p>
                    <p class="mt-0.5 text-xl font-bold text-sky-900">{{ $approvalRingkas['pending_kabid'] }}</p>
                </div>
                <div class="rounded-xl border border-amber-200/80 bg-amber-50/50 px-3.5 py-2.5">
                    <p class="text-[11px] font-medium text-amber-800">Menunggu Admin</p>
                    <p class="mt-0.5 text-xl font-bold text-amber-900">{{ $approvalRingkas['pending'] }}</p>
                </div>
                <div class="rounded-xl border border-red-200/80 bg-red-50/50 px-3.5 py-2.5">
                    <p class="text-[11px] font-medium text-red-800">Perlu Perbaikan</p>
                    <p class="mt-0.5 text-xl font-bold text-red-700">{{ $approvalRingkas['rejected'] }}</p>
                </div>
                <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/50 px-3.5 py-2.5">
                    <p class="text-[11px] font-medium text-emerald-800">Disetujui Final</p>
                    <p class="mt-0.5 text-xl font-bold text-emerald-700">{{ $approvalRingkas['approved'] }}</p>
                </div>
            </div>

            @if ($statusApprovalList->isNotEmpty())
                <div class="mt-3 space-y-1.5">
                    @foreach ($statusApprovalList->take(6) as $st)
                        @php
                            $stBadge = match ($st['status']) {
                                'pending_kabid' => ['label' => 'Menunggu Kabid', 'class' => 'bg-sky-100 text-sky-800'],
                                'pending' => ['label' => 'Lolos Kabid · Menunggu Admin', 'class' => 'bg-amber-100 text-amber-800'],
                                'rejected' => ['label' => 'Ditolak · Perlu Perbaikan', 'class' => 'bg-red-100 text-red-800'],
                                default => ['label' => 'Diproses', 'class' => 'bg-slate-100 text-slate-700'],
                            };
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/60 px-3 py-2 text-xs">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $stBadge['class'] }}">{{ $stBadge['label'] }}</span>
                                    <span class="font-semibold text-slate-900">{{ $st['jenis'] }}</span>
                                    <span class="text-slate-500">· {{ \Illuminate\Support\Str::limit($st['kejadian'], 65) }}</span>
                                </div>
                                @if ($st['status'] === 'rejected' && ! empty($st['alasan']))
                                    <p class="mt-1 text-red-700">Alasan: {{ $st['alasan'] }}</p>
                                @endif
                            </div>
                            <a href="{{ $st['url'] }}"
                                class="inline-flex h-7 shrink-0 items-center rounded-lg border border-[#005FAC]/30 bg-white px-2.5 text-xs font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5">
                                {{ $st['status'] === 'rejected' ? 'Perbaiki' : 'Lihat' }}
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-2.5 text-xs text-slate-500">Tidak ada pengajuan atau usulan perubahan yang sedang menunggu persetujuan.</p>
            @endif
        </section>

        {{-- Matriks Risiko Bidang (1 Matriks Bersih + Ringkasan & Legenda di samping) --}}
        <div id="ringkasan-bidang" class="grid items-start gap-5 lg:grid-cols-12">
            <div class="min-w-0 lg:col-span-7">
                @include('partials.matriks', [
                    'matriks' => $matriksSaatIni,
                    'judul' => 'Matriks Risiko Bidang | ' . $labelPeriode,
                ])
            </div>
            <div class="space-y-3 lg:col-span-5">
                <div class="grid grid-cols-3 divide-x divide-slate-200 overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
                    <div class="px-3.5 py-3">
                        <p class="text-[11px] font-medium text-slate-500">Tinggi / S. Tinggi</p>
                        <p class="mt-0.5 text-xl font-bold text-red-600">{{ $jumlahTinggi }}</p>
                    </div>
                    <div class="px-3.5 py-3">
                        <p class="text-[11px] font-medium text-slate-500">Sedang</p>
                        <p class="mt-0.5 text-xl font-bold text-amber-600">{{ $jumlahSedang }}</p>
                    </div>
                    <div class="px-3.5 py-3">
                        <p class="text-[11px] font-medium text-slate-500">Rendah</p>
                        <p class="mt-0.5 text-xl font-bold text-emerald-600">{{ $jumlahRendah }}</p>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs">
                    <p class="mb-2 text-xs font-semibold text-slate-600">Keterangan Level Risiko</p>
                    @include('partials.legenda')
                    <p class="mt-3 text-[11px] text-slate-500">
                        Posisi risiko pada matriks mengikuti penilaian bulanan terbaru dari Admin untuk periode <strong>{{ $labelPeriode }}</strong>.
                    </p>
                </div>
            </div>
        </div>

        {{-- Daftar Risiko Bidang per Tahun + Progres & Besaran Bulanan (Jan-Des) --}}
        @forelse ($risikoPerTahun as $tahunTabel => $daftarRisikoTahun)
            <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                    <div>
                        <h2 class="text-base font-bold text-[#005FAC]">Kejadian Risiko Bidang {{ $bidang->nama }} | Tahun {{ $tahunTabel }}</h2>
                        <p class="text-xs text-slate-500">Titik = status progres mitigasi (hijau disetujui · kuning menunggu · merah ditolak) · Angka = besaran risiko bulanan dari Admin.</p>
                    </div>
                    <span class="text-xs text-slate-500">{{ $daftarRisikoTahun->count() }} risiko aktif</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="w-12 px-3 py-2.5 text-center">#</th>
                                <th class="min-w-[220px] px-3 py-2.5">Kejadian Risiko</th>
                                <th class="whitespace-nowrap px-3 py-2.5">Besaran</th>
                                @foreach ($bulanSingkat as $noBulan => $namaSingkat)
                                    <th class="w-9 px-1 py-2.5 text-center text-[11px]">{{ $namaSingkat }}</th>
                                @endforeach
                                <th class="w-16 px-3 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($daftarRisikoTahun as $r)
                                @php
                                    $evalTahunTabel = $r->evaluasiBulanan->where('tahun', (int) $tahunTabel);
                                    $evalTampil = $r->evaluasiUntukPeriode(
                                        ($bulan ?? null) && (int) $tahunTabel === (int) $tahun ? $bulan : null,
                                        null,
                                        (int) $tahunTabel
                                    );
                                    $besaranTampil = $evalTampil ? (int) $evalTampil->besaran_risiko : (int) $r->besaran_risiko;
                                    $klasifikasiSaatIni = \App\Models\Risiko::klasifikasi($besaranTampil);
                                    $semuaProgres = $r->rencana->flatMap->progres->where('tahun', (int) $tahunTabel);
                                @endphp
                                <tr class="align-middle transition hover:bg-slate-50/80">
                                    <td class="px-3 py-3 text-center font-bold text-[#005FAC]">#{{ $loop->iteration }}</td>
                                    <td class="px-3 py-3">
                                        <a href="{{ route('risiko.show', array_filter(['risiko' => $r, 'tahun' => $tahunTabel, 'bulan' => $bulan])) }}"
                                           class="font-medium text-slate-900 hover:text-[#005FAC] hover:underline">
                                            {{ \Illuminate\Support\Str::limit($r->kejadian_risiko, 85) }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $r->rencana->count() }} rencana · {{ $r->indikatorIru->count() }} IRU</p>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <div class="inline-flex items-center gap-1.5 font-semibold text-slate-900">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full"
                                                style="background-color: {{ $klasifikasiSaatIni['hex'] }}"></span>
                                            <span>{{ $besaranTampil }}</span>
                                        </div>
                                        <div class="text-[10px] {{ $evalTampil ? 'font-medium text-[#005FAC]' : 'text-slate-400' }}">
                                            {{ $evalTampil ? ($bulanSingkat[$evalTampil->bulan] ?? '') : 'Awal' }}
                                        </div>
                                    </td>
                                    @for ($m = 1; $m <= 12; $m++)
                                        @php
                                            $progresBulan = $semuaProgres->where('bulan', $m);
                                            $adaApproved = $progresBulan->contains('status_verifikasi', 'approved');
                                            $adaPendingKabid = $progresBulan->contains('status_verifikasi', 'pending_kabid');
                                            $adaPendingAdmin = $progresBulan->contains('status_verifikasi', 'pending');
                                            $adaPending = $adaPendingKabid || $adaPendingAdmin;
                                            $adaRejected = $progresBulan->contains('status_verifikasi', 'rejected');
                                            $evalBulanM = $evalTahunTabel->firstWhere('bulan', $m);
                                            $klasM = $evalBulanM ? \App\Models\Risiko::klasifikasi((int) $evalBulanM->besaran_risiko) : null;
                                            $statusProgresTeks = $adaApproved
                                                ? 'Disetujui (Final)'
                                                : ($adaPendingAdmin ? 'Lolos Kabid · Menunggu Admin' : ($adaPendingKabid ? 'Menunggu Validasi Kabid' : ($adaRejected ? 'Ditolak' : 'Belum diisi')));
                                            $tooltipM = $bulanSingkat[$m] . ' ' . $tahunTabel . ' · Progres: ' . $statusProgresTeks . ($evalBulanM ? ' · Besaran: ' . $evalBulanM->besaran_risiko . ' (LK ' . $evalBulanM->level_kemungkinan . ' × LD ' . $evalBulanM->level_dampak . ')' : '');
                                        @endphp
                                        <td class="px-1 py-2.5 text-center" title="{{ $tooltipM }}">
                                            <div class="flex flex-col items-center justify-center gap-1">
                                                @if ($adaApproved)
                                                    <span class="inline-block h-2 w-2 rounded-full bg-emerald-600"></span>
                                                @elseif ($adaPending)
                                                    <span class="inline-block h-2 w-2 rounded-full bg-amber-400"></span>
                                                @elseif ($adaRejected)
                                                    <span class="inline-block h-2 w-2 rounded-full bg-red-600"></span>
                                                @elseif (! $evalBulanM)
                                                    <span class="text-xs text-slate-300">-</span>
                                                @endif
                                                @if ($evalBulanM && $klasM)
                                                    <span class="inline-flex min-w-[20px] items-center justify-center rounded px-1 py-0.5 text-[10px] font-bold leading-none {{ $klasM['teks'] }}"
                                                        style="background-color: {{ $klasM['hex'] }}">
                                                        {{ $evalBulanM->besaran_risiko }}
                                                    </span>
                                                @endif
                                            </div>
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
            <section class="rounded-2xl border border-slate-200/90 bg-white p-8 text-center text-sm text-slate-500 shadow-xs">
                Belum ada kejadian risiko aktif yang ditugaskan ke Bidang {{ $bidang->nama }}.
            </section>
        @endforelse
    </div>
@endsection
