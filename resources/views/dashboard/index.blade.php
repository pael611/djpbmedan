@extends('layouts.app')
@section('title', 'Dashboard Master')
@section('content')
    @php
        $labelPeriodeMatriks =
            $bulan && isset($daftarBulan[$bulan])
                ? $daftarBulan[$bulan] . ' ' . $tahun
                : ($triwulan
                    ? 'Triwulan ' . $triwulan . ' ' . $tahun
                    : 'Tahun ' . $tahun);

        $isAdmin = auth()->user()->isAdministrator();
        $sedangEditAwal = $isAdmin && ($errors->has('nilai_awal_batch') || $errors->has('nilai_awal_batch.*'));

        $jumlahTinggi = $risiko->filter(fn($r) => (int) $r->besaran_risiko >= 16)->count();
        $jumlahSedang = $risiko->filter(fn($r) => (int) $r->besaran_risiko >= 12 && (int) $r->besaran_risiko <= 15)->count();
        $jumlahRendah = $risiko->filter(fn($r) => (int) $r->besaran_risiko <= 11)->count();

        $warnaSel = [
            'merah' => 'background-color: #DC2626; color: #FFFFFF;',
            'oranye' => 'background-color: #F59E0B; color: #111827;',
            'kuning' => 'background-color: #FDE047; color: #111827;',
            'hijau' => 'background-color: #82C35A; color: #111827;',
            'biru' => 'background-color: #2563EB; color: #FFFFFF;',
        ];
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Peta Risiko Kanwil</h1>
                <p class="mt-0.5 text-sm text-slate-500">Periode {{ $labelPeriodeMatriks }} · {{ $risiko->count() }} risiko terpetakan</p>
            </div>
            @if ($isAdmin)
                @php
                    $namaBulanKunci = $daftarBulan[$bulanKepatuhan ?? ($bulan ?? now()->month)] ?? '';
                @endphp
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('risiko.evaluasi-bulanan', array_filter(['tahun' => $tahun, 'bulan' => $bulan ?? now()->month, 'bidang_id' => request('bidang_id')])) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[#005FAC]/30 bg-white px-3.5 text-sm font-semibold text-[#005FAC] shadow-xs transition hover:bg-[#005FAC]/5">
                        Penilaian Bulanan
                    </a>
                    <form method="POST" action="{{ route('periode.lock.toggle') }}" class="inline">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <input type="hidden" name="bulan" value="{{ $bulanKepatuhan ?? ($bulan ?? now()->month) }}">
                        <button type="submit"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3.5 text-sm font-semibold shadow-xs transition {{ !empty($periodeTerkunci) ? 'border-amber-400 bg-amber-50 text-amber-900 hover:bg-amber-100' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                            {{ !empty($periodeTerkunci) ? 'Buka Kunci ' . $namaBulanKunci : 'Kunci ' . $namaBulanKunci }}
                        </button>
                    </form>
                    <a href="{{ route('risiko.export-profil-pdf', array_filter(['tahun' => $tahun, 'bulan' => $bulan, 'bidang_id' => request('bidang_id')])) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                        Export PDF Profil
                    </a>
                    <a href="{{ route(
                        'dashboard.export-pptx',
                        array_filter([
                            'tahun' => $tahun,
                            'bulan' => $bulan,
                            'triwulan' => $triwulan,
                            'bidang_id' => request('bidang_id'),
                        ]),
                    ) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#005FAC] px-3.5 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                        Export Slide PPT
                    </a>
                </div>
            @endif
        </div>

        {{-- Panduan Cepat Admin (4 Langkah Utama) --}}
        @if ($isAdmin)
            @php
                $totalMenungguGov = ($kepatuhanPerBidang ?? collect())->sum('menunggu');
                $antreanFormulir = $jumlahAntreanFormulirMitigasi ?? 0;
            @endphp
            <section class="rounded-2xl border border-[#005FAC]/20 bg-white p-4 shadow-xs">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="h-4 w-1 rounded-full bg-[#FAB715]"></span>
                        <h2 class="text-sm font-bold text-[#005FAC]">Alur Kerja Utama Admin (4 Langkah)</h2>
                    </div>
                    <span class="text-xs text-slate-500">Klik langkah di bawah untuk langsung menuju menu terkait</span>
                </div>
                <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                    <a href="{{ route('risiko.penetapan', ['tahun' => $tahun]) }}"
                        class="group flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3 transition hover:border-[#005FAC]/40 hover:bg-[#005FAC]/5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#005FAC] text-xs font-bold text-[#FAB715]">1</span>
                        <div class="min-w-0 text-xs">
                            <div class="font-bold text-slate-900 group-hover:text-[#005FAC]">Tetapkan &amp; Tugaskan Risiko</div>
                            <p class="mt-0.5 text-slate-600">Tetapkan risiko berlaku awal tahun dan tugaskan ke tiap Bidang.</p>
                        </div>
                    </a>
                    <a href="{{ route('formulir-mitigasi.index', ['tahun' => $tahun]) }}"
                        class="group flex items-start gap-2.5 rounded-xl border {{ $antreanFormulir > 0 ? 'border-[#FAB715] bg-amber-50/50' : 'border-slate-200 bg-slate-50/70' }} p-3 transition hover:border-[#005FAC]/40 hover:bg-[#005FAC]/5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#005FAC] text-xs font-bold text-[#FAB715]">2</span>
                        <div class="min-w-0 text-xs">
                            <div class="flex items-center gap-1.5 font-bold text-slate-900 group-hover:text-[#005FAC]">
                                <span>Approval Formulir Mitigasi</span>
                                @if ($antreanFormulir > 0)
                                    <span class="rounded-full bg-[#FAB715] px-1.5 py-0.5 text-[10px] font-bold text-slate-900">{{ $antreanFormulir }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-slate-600">Superakses isi atau setujui Formulir Mitigasi dari tiap Bidang.</p>
                        </div>
                    </a>
                    <a href="{{ route('persetujuan.index') }}"
                        class="group flex items-start gap-2.5 rounded-xl border {{ $totalMenungguGov > 0 ? 'border-[#FAB715] bg-amber-50/50' : 'border-slate-200 bg-slate-50/70' }} p-3 transition hover:border-[#005FAC]/40 hover:bg-[#005FAC]/5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#005FAC] text-xs font-bold text-[#FAB715]">3</span>
                        <div class="min-w-0 text-xs">
                            <div class="flex items-center gap-1.5 font-bold text-slate-900 group-hover:text-[#005FAC]">
                                <span>Setujui Progres &amp; IRU</span>
                                @if ($totalMenungguGov > 0)
                                    <span class="rounded-full bg-[#FAB715] px-1.5 py-0.5 text-[10px] font-bold text-slate-900">{{ $totalMenungguGov }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-slate-600">Verifikasi laporan progres mitigasi, IRU, &amp; LED bulanan Bidang.</p>
                        </div>
                    </a>
                    <a href="{{ route('risiko.evaluasi-bulanan', array_filter(['tahun' => $tahun, 'bulan' => $bulan ?? now()->month, 'bidang_id' => request('bidang_id')])) }}"
                        class="group flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3 transition hover:border-[#005FAC]/40 hover:bg-[#005FAC]/5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#005FAC] text-xs font-bold text-[#FAB715]">4</span>
                        <div class="min-w-0 text-xs">
                            <div class="font-bold text-slate-900 group-hover:text-[#005FAC]">Tetapkan Level Risiko &amp; Kunci</div>
                            <p class="mt-0.5 text-slate-600">Tetapkan LK/LD bulan berjalan &amp; berikutnya, lalu kunci periode.</p>
                        </div>
                    </a>
                </div>
            </section>
        @endif

        {{-- Bar Filter (Bulanan / Triwulanan / Tahunan) --}}
                {{-- Kepatuhan Pelaporan Bulanan per Bidang --}}
        @if (($kepatuhanPerBidang ?? collect())->isNotEmpty())
            @php
                $namaBulanKep = $daftarBulan[$bulanKepatuhan ?? ($bulan ?? now()->month)] ?? '';
            @endphp
            <section class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#005FAC]">Kepatuhan Pelaporan Bulanan per Bidang ({{ $namaBulanKep }} {{ $tahun }})</h2>
                        <p class="text-xs text-slate-500">Pantau kelengkapan setoran progres mitigasi dan IRU tiap bidang sebelum Rapat UPR.</p>
                    </div>
                    @if (!empty($periodeTerkunci))
                        <span class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
                            Periode {{ $namaBulanKep }} Dikunci
                        </span>
                    @endif
                </div>
                <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ($kepatuhanPerBidang as $kp)
                        @php
                            $lengkap = $kp['progres_terisi'] >= $kp['total'] && $kp['iru_terisi'] >= $kp['total'];
                        @endphp
                        <div class="rounded-xl border {{ $lengkap ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/60' }} px-3.5 py-2.5 text-xs">
                            <div class="flex items-center justify-between gap-1">
                                <span class="font-bold text-slate-900">{{ $kp['bidang']->nama }}</span>
                                <span class="text-[11px] font-semibold {{ $lengkap ? 'text-emerald-700' : 'text-amber-700' }}">{{ $lengkap ? 'Lengkap' : 'Belum' }}</span>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between text-slate-600">
                                <span>Progres: <strong>{{ $kp['progres_terisi'] }}/{{ $kp['total'] }}</strong></span>
                                <span>IRU: <strong>{{ $kp['iru_terisi'] }}/{{ $kp['total'] }}</strong></span>
                            </div>
                            @if ($kp['menunggu'] > 0)
                                <a href="{{ route('persetujuan.index') }}" class="mt-1.5 inline-block font-semibold text-[#005FAC] hover:underline">
                                    {{ $kp['menunggu'] }} menunggu validasi &rarr;
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif


<div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs px-4 py-3">
            @include('partials.filter')
        </div>

        {{-- Ringkasan Angka Cepat --}}
        <div class="grid grid-cols-2 divide-x divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs sm:grid-cols-4 sm:divide-y-0">
            <div class="px-4 py-3">
                <p class="text-xs font-medium text-slate-500">Total Risiko Terpetakan</p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $risiko->count() }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                    <span class="h-2 w-2 rounded-full bg-red-600"></span> Tinggi / Sangat Tinggi
                </p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $jumlahTinggi }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                    <span class="h-2 w-2 rounded-full bg-amber-400"></span> Sedang
                </p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $jumlahSedang }}</p>
            </div>
            <div class="px-4 py-3">
                <p class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                    <span class="h-2 w-2 rounded-full bg-emerald-600"></span> Rendah / Sangat Rendah
                </p>
                <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $jumlahRendah }}</p>
            </div>
        </div>

        <div class="ringkasan-dashboard">
            {{-- 1 & 2. Matriks 5x5 + Tabel Daftar Kejadian Risiko (Prioritas, P(Y-1), Q1-Q4) --}}
            <div class="grid items-start gap-5 lg:grid-cols-12">
                {{-- 1. Matriks 5x5 --}}
                <div class="min-w-0 space-y-3 lg:col-span-5">
                    @include('partials.matriks', [
                        'matriks' => $matriksSaatIni,
                        'judul' => 'Matriks Analisis Risiko 5×5 | ' . $labelPeriodeMatriks,
                    ])
                    @if ($risiko->isEmpty())
                        <p class="rounded-lg border border-dashed border-slate-300 bg-white px-4 py-2.5 text-center text-xs text-slate-500">
                            Belum ada data kejadian/progres risiko pada periode {{ $labelPeriodeMatriks }}.
                        </p>
                    @endif
                    <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs p-3">
                        <img src="{{ asset('image/legenda.png') }}" alt="Legenda Matriks Risiko"
                            class="w-full max-w-md rounded">
                    </div>
                </div>

                {{-- 2. Tabel Daftar Kejadian Risiko (Urut Prioritas, P(Y-1)/P(Y), Q1, Q2, Q3, Q4) --}}
                <section class="min-w-0 rounded-2xl border border-slate-200/90 bg-white shadow-xs p-4 sm:p-5 lg:col-span-7"
                    data-nilai-awal-section data-edit-mode="{{ $sedangEditAwal ? 'true' : 'false' }}">
                    @if ($isAdmin)
                        <form method="POST" action="{{ route('dashboard.nilai-awal.update') }}" data-nilai-awal-form>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                    @endif

                    <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-[#005FAC]">Daftar Kejadian Risiko (Urut Prioritas)</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                <strong>{{ $labelAwalTahun }}</strong> = nilai awal tahun ·
                                <strong>Q1-Q4</strong> = nilai bulan terbaru per kuartal ·
                                <strong>Residual</strong> = Risiko Residual Harapan (Besaran &amp; LK/LD/LR).
                            </p>
                        </div>

                        @if ($isAdmin)
                            <div class="flex items-center gap-2">
                                <button type="button" data-btn-edit-awal
                                    class="{{ $sedangEditAwal ? 'hidden' : '' }} rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Update {{ $labelAwalTahun }}
                                </button>
                                <button type="submit" data-btn-save-awal
                                    class="{{ $sedangEditAwal ? '' : 'hidden' }} rounded-lg bg-[#005FAC] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#004b8a]">
                                    Simpan
                                </button>
                                <button type="button" data-btn-cancel-awal
                                    class="{{ $sedangEditAwal ? '' : 'hidden' }} rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Batalkan
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="w-full border-collapse text-sm">
                            <thead>
                                <tr class="bg-[#005FAC] text-white">
                                    <th class="w-12 border-b border-r border-white/20 px-2 py-2 text-center text-xs font-semibold">#</th>
                                    <th class="border-b border-r border-white/20 px-3 py-2 text-left text-xs font-semibold">Kejadian Risiko</th>
                                    <th class="w-14 border-b border-r border-white/20 px-1.5 py-2 text-center text-xs font-semibold">{{ $labelAwalTahun }}</th>
                                    <th class="w-11 border-b border-r border-white/20 px-1.5 py-2 text-center text-xs font-semibold">Q1</th>
                                    <th class="w-11 border-b border-r border-white/20 px-1.5 py-2 text-center text-xs font-semibold">Q2</th>
                                    <th class="w-11 border-b border-r border-white/20 px-1.5 py-2 text-center text-xs font-semibold">Q3</th>
                                    <th class="w-11 border-b border-r border-white/20 px-1.5 py-2 text-center text-xs font-semibold">Q4</th>
                                    <th class="w-16 border-b border-white/20 bg-[#004b8a] px-1.5 py-2 text-center text-xs font-semibold" title="Risiko Residual Harapan">Residual Harapan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($daftarKejadian as $item)
                                    @php
                                        $kodeAwal = $item['klasifikasi_awal']['kode'] ?? null;
                                        $kodeKuartal = $item['klasifikasi_kuartal']['kode'] ?? null;
                                        $styleBaris = $kodeKuartal
                                            ? $warnaSel[$kodeKuartal] ?? ''
                                            : ($kodeAwal
                                                ? $warnaSel[$kodeAwal] ?? ''
                                                : 'background-color: #F8FAFC; color: #111827;');
                                        $styleAwal = $kodeAwal
                                            ? $warnaSel[$kodeAwal] ?? ''
                                            : 'background-color: #F8FAFC; color: #475569;';
                                    @endphp
                                    <tr>
                                        <td class="border-b border-r border-white px-2 py-2 text-center text-xs font-bold"
                                            style="{{ $styleBaris }}">
                                            {{ $item['prioritas'] }}
                                        </td>
                                        <td class="border-b border-r border-white px-3 py-2 text-xs font-medium leading-snug"
                                            style="{{ $styleBaris }}">
                                            @if ($item['risiko_id'])
                                                <a href="{{ route('risiko.show', $item['risiko_id']) }}" class="hover:underline">
                                                    {{ $item['kejadian_risiko'] }}
                                                </a>
                                            @else
                                                {{ $item['kejadian_risiko'] }}
                                            @endif
                                            @if (!empty($item['bidang_nama']) || !empty($item['kategori_risiko']))
                                                <div class="mt-0.5 text-[10px] opacity-85">
                                                    {{ $item['bidang_nama'] ?? '-' }} · {{ $item['kategori_risiko'] ?? '-' }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="border-b border-r border-white px-1.5 py-2 text-center text-xs font-bold"
                                            style="{{ $styleAwal }}">
                                            <span data-awal-display class="{{ $sedangEditAwal ? 'hidden' : '' }}">
                                                {{ $item['nilai_awal'] ?? '-' }}
                                            </span>
                                            @if ($isAdmin)
                                                <input type="number" name="nilai_awal_batch[{{ $item['kejadian_risiko'] }}]"
                                                    min="1" max="25"
                                                    value="{{ old('nilai_awal_batch.' . $item['kejadian_risiko'], $item['nilai_awal']) }}"
                                                    data-initial-value="{{ $item['nilai_awal'] ?? '' }}" data-awal-input
                                                    placeholder="1-25"
                                                    aria-label="Nilai {{ $labelAwalTahun }} untuk {{ $item['kejadian_risiko'] }}"
                                                    @disabled(!$sedangEditAwal)
                                                    class="{{ $sedangEditAwal ? '' : 'hidden' }} w-12 rounded border border-slate-400 bg-white px-1 py-0.5 text-center text-xs font-semibold text-slate-900">
                                            @endif
                                        </td>
                                        @for ($q = 1; $q <= 4; $q++)
                                            @php
                                                $valQ = $item['kuartal'][$q] ?? null;
                                                $kodeQ = $valQ ? \App\Models\Risiko::klasifikasi($valQ)['kode'] : null;
                                                $styleQ = $kodeQ
                                                    ? $warnaSel[$kodeQ] ?? ''
                                                    : 'background-color: #F8FAFC; color: #94A3B8;';
                                            @endphp
                                            <td class="border-b border-r border-white px-1.5 py-2 text-center text-xs font-bold"
                                                style="{{ $styleQ }}">
                                                {{ $valQ ?? '-' }}
                                            </td>
                                        @endfor
                                        @php
                                            $resBesaran = $item['residual_besaran'] ?? null;
                                            $kodeRes = $item['klasifikasi_residual']['kode'] ?? null;
                                            $styleRes = $kodeRes
                                                ? ($warnaSel[$kodeRes] ?? '')
                                                : 'background-color: #F8FAFC; color: #94A3B8;';
                                        @endphp
                                        <td class="border-b border-white px-1.5 py-1.5 text-center text-xs font-bold leading-tight"
                                            style="{{ $styleRes }}"
                                            title="Risiko Residual Harapan: LK {{ $item['residual_lk'] ?? '-' }}, LD {{ $item['residual_ld'] ?? '-' }}, LR {{ $item['residual_lr'] ?? '-' }}">
                                            @if ($resBesaran !== null)
                                                <div>{{ $resBesaran }}</div>
                                                <div class="text-[9px] font-medium opacity-85">{{ $item['residual_lk'] }}/{{ $item['residual_ld'] }} · LR{{ $item['residual_lr'] }}</div>
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="px-4 py-6 text-center text-xs text-slate-500">
                                            Belum ada kejadian risiko aktif pada tahun {{ $tahun }}. Silakan aktifkan melalui menu Penetapan Risiko.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($isAdmin)
                        </form>
                    @endif
                </section>
            </div>
        </div>

        {{-- 3. Tabel Data Riwayat IRU (Y-2, Y-1, Y) berdasarkan filter Kejadian Risiko --}}
        <section class="rounded-2xl border border-slate-200/90 bg-white shadow-xs p-4 sm:p-5">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-[#005FAC]">Riwayat Indikator Risiko Utama (IRU)</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih kejadian risiko untuk melihat riwayat BM, BA, BB, dan nilai aktual terverifikasi 3 tahun terakhir.</p>
                </div>
                <div class="flex flex-wrap items-end gap-2">
                    <form method="GET" action="{{ route('dashboard.index') }}" class="min-w-0">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        @if ($bulan)
                            <input type="hidden" name="bulan" value="{{ $bulan }}">
                        @endif
                        @if ($triwulan)
                            <input type="hidden" name="triwulan" value="{{ $triwulan }}">
                        @endif
                        @if (request()->filled('bidang_id'))
                            <input type="hidden" name="bidang_id" value="{{ request('bidang_id') }}">
                        @endif
                        <label class="block text-xs font-medium text-slate-600">
                            <span class="mb-1 block">Kejadian Risiko</span>
                            <select name="kejadian_risiko" onchange="this.form.requestSubmit()"
                                class="h-9 w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                @foreach ($opsiKejadianIru as $idx => $namaKejadian)
                                    <option value="{{ $namaKejadian }}" @selected($kejadianTerpilih === $namaKejadian)>
                                        {{ $idx + 1 }}. {{ $namaKejadian }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    </form>

                    <a href="{{ route(
                        'risiko.manual-iru-pdf',
                        array_filter([
                            'kejadian_risiko' => $kejadianTerpilih,
                            'tahun' => $tahun,
                            'bidang_id' => request('bidang_id'),
                        ]),
                    ) }}"
                        class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        Cetak PDF Manual IRU
                    </a>
                </div>
            </div>

            <div class="space-y-4">
                @forelse ($indikatorRiwayat as $indikator)
                    @php
                        $riwayat = $indikator->riwayatTriwulanan($tahun);
                    @endphp
                    <div class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-slate-900">{{ $indikator->nama_indikator }}</h3>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $indikator->risiko->bidang->nama ?? '-' }}
                                    · {{ ucfirst($indikator->polarisasi) }}
                                    · Satuan: {{ $indikator->satuan }}
                                    · {{ ucfirst($indikator->periode_pemantauan) }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3 text-xs">
                                <a href="{{ route('risiko.show', $indikator->risiko_id) }}"
                                    class="font-medium text-slate-600 hover:text-slate-900 hover:underline">
                                    Detail Risiko
                                </a>
                                <span class="text-slate-300">|</span>
                                <a href="{{ route('indikator-iru.manual-pdf', ['indikatorRisiko' => $indikator, 'tahun' => $tahun]) }}"
                                    class="font-semibold text-[#005FAC] hover:underline">
                                    Cetak PDF
                                </a>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse border border-slate-200 text-center text-xs">
                                <thead>
                                    <tr class="bg-slate-100 font-semibold text-slate-800">
                                        <th rowspan="2" class="border border-slate-200 px-3 py-2 text-left">Periode</th>
                                        <th colspan="4" class="border border-slate-200 px-2 py-1.5">{{ 'Y-2 (' . ($tahun - 2) . ')' }}</th>
                                        <th colspan="4" class="border border-slate-200 px-2 py-1.5">{{ 'Y-1 (' . ($tahun - 1) . ')' }}</th>
                                        <th colspan="3" class="border border-slate-200 px-2 py-1.5">{{ 'Y (' . $tahun . ')' }}</th>
                                    </tr>
                                    <tr class="bg-slate-50 font-semibold text-slate-600">
                                        <th class="border border-slate-200 px-2 py-1.5">BM</th>
                                        <th class="border border-slate-200 px-2 py-1.5">BA</th>
                                        <th class="border border-slate-200 px-2 py-1.5">BB</th>
                                        <th class="border border-slate-200 px-2 py-1.5 text-[#005FAC]">Aktual</th>
                                        <th class="border border-slate-200 px-2 py-1.5">BM</th>
                                        <th class="border border-slate-200 px-2 py-1.5">BA</th>
                                        <th class="border border-slate-200 px-2 py-1.5">BB</th>
                                        <th class="border border-slate-200 px-2 py-1.5 text-[#005FAC]">Aktual</th>
                                        <th class="border border-slate-200 px-2 py-1.5">BM</th>
                                        <th class="border border-slate-200 px-2 py-1.5">BA</th>
                                        <th class="border border-slate-200 px-2 py-1.5">BB</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($riwayat as $baris)
                                        <tr class="even:bg-slate-50/50">
                                            <td class="border border-slate-200 px-3 py-2 text-left font-medium text-slate-800">{{ $baris['label'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y_minus_2']['bm'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y_minus_2']['ba'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y_minus_2']['bb'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2 font-semibold text-[#005FAC]">{{ $baris['y_minus_2']['aktual'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y_minus_1']['bm'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y_minus_1']['ba'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y_minus_1']['bb'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2 font-semibold text-[#005FAC]">{{ $baris['y_minus_1']['aktual'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y']['bm'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y']['ba'] }}</td>
                                            <td class="border border-slate-200 px-2 py-2">{{ $baris['y']['bb'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">
                            Keterangan: BM = Batas Aman, BA = Batas Atas, BB = Batas Bawah. Untuk polarisasi Stabilize, BM menampilkan rentang batas aman (A &amp; B).
                        </p>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">
                        Belum ada data indikator IRU untuk kejadian risiko <strong>"{{ $kejadianTerpilih }}"</strong>.
                    </p>
                @endforelse
            </div>
        </section>
    </div>

    @if ($isAdmin)
        <script>
            (function() {
                const section = document.querySelector('[data-nilai-awal-section]');
                if (!section) return;

                const btnEdit = section.querySelector('[data-btn-edit-awal]');
                const btnSave = section.querySelector('[data-btn-save-awal]');
                const btnCancel = section.querySelector('[data-btn-cancel-awal]');
                const displays = section.querySelectorAll('[data-awal-display]');
                const inputs = section.querySelectorAll('[data-awal-input]');

                function setEditMode(editing, resetValues = false) {
                    btnEdit?.classList.toggle('hidden', editing);
                    btnSave?.classList.toggle('hidden', !editing);
                    btnCancel?.classList.toggle('hidden', !editing);

                    displays.forEach((el) => el.classList.toggle('hidden', editing));
                    inputs.forEach((input) => {
                        if (resetValues) {
                            input.value = input.getAttribute('data-initial-value') ?? '';
                        }
                        input.classList.toggle('hidden', !editing);
                        input.disabled = !editing;
                    });

                    if (editing && inputs.length > 0) {
                        inputs[0].focus();
                    }
                }

                btnEdit?.addEventListener('click', () => setEditMode(true));
                btnCancel?.addEventListener('click', () => setEditMode(false, true));
            })();
        </script>
    @endif
@endsection
