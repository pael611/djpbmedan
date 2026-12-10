@extends('layouts.app')
@section('title', 'Penilaian Besaran Risiko Bulanan')
@section('content')
    @php
        $romawiTw = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
        $namaBulanAktif = $daftarBulan[$bulan] ?? (string) $bulan;
        $matriksBesaranJs = [];
        for ($k = 1; $k <= 5; $k++) {
            for ($d = 1; $d <= 5; $d++) {
                $matriksBesaranJs[$k][$d] = \App\Models\Risiko::hitungBesaran($k, $d);
            }
        }
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('dashboard.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-[#005FAC]">
                    &larr; Kembali ke Dashboard Master
                </a>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#005FAC]">Penilaian Besaran Risiko Bulanan</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    Periode <strong>{{ $namaBulanAktif }} {{ $tahun }}</strong> (otomatis mengisi kolom
                    <strong>Q{{ $triwulan }}</strong> di Dashboard Master &amp; Matriks 5×5).
                </p>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white px-4 py-3 shadow-xs">
            <form method="GET" action="{{ route('risiko.evaluasi-bulanan') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Tahun</label>
                    <input type="number" name="tahun" min="2020" max="2100" value="{{ $tahun }}"
                        onchange="this.form.requestSubmit()"
                        class="h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Bulan Penilaian</label>
                    <select name="bulan" onchange="this.form.requestSubmit()"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                        @foreach ($daftarBulan as $n => $nama)
                            <option value="{{ $n }}" @selected($bulan === $n)>{{ $nama }} (TW
                                {{ $romawiTw[(int) ceil($n / 3)] }})</option>
                        @endforeach
                    </select>
                </div>
                <div
                    class="flex h-9 items-center rounded-lg border border-[#005FAC]/20 bg-[#005FAC]/5 px-3 text-xs font-semibold text-[#005FAC]">
                    Triwulan {{ $romawiTw[$triwulan] }} (otomatis)
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Bidang</label>
                    <select name="bidang_id" onchange="this.form.requestSubmit()"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                        <option value="">Semua Bidang</option>
                        @foreach ($bidangList as $b)
                            <option value="{{ $b->id }}" @selected($bidangId === $b->id)>{{ $b->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="h-9 rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                    Tampilkan
                </button>
            </form>
        </div>

        @if ($baris->isEmpty())
            <div class="rounded-2xl border border-slate-200/90 bg-white p-8 text-center text-sm text-slate-500 shadow-xs">
                Belum ada kejadian risiko aktif pada tahun {{ $tahun }}.
            </div>
        @else
            <form method="POST" action="{{ route('risiko.evaluasi-bulanan.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">

                <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Daftar Kejadian Risiko Aktif
                                ({{ $baris->count() }})</h2>
                            <p class="text-xs text-slate-500">Nilai LK &amp; LD otomatis diisi dari bulan sebelumnya.
                                Sesuaikan yang berubah lalu klik simpan.</p>
                        </div>
                        <button type="submit"
                            class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-[#004b8a]">
                            Simpan Penilaian {{ $namaBulanAktif }} {{ $tahun }}
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th class="w-28 whitespace-nowrap px-3 py-2.5 text-center">
                                        <label
                                            class="inline-flex cursor-pointer select-none items-center justify-center gap-1.5">
                                            <input type="checkbox" id="eval-select-all" checked
                                                class="h-4 w-4 accent-[#005FAC]" aria-label="Pilih semua kejadian risiko">
                                            <span>Pilih Semua</span>
                                        </label>
                                    </th>
                                    <th class="min-w-[230px] px-3 py-2.5">Kejadian Risiko &amp; Bidang</th>
                                    <th class="whitespace-nowrap px-3 py-2.5 text-center">Acuan</th>
                                    <th class="whitespace-nowrap px-3 py-2.5 text-center">IRU / Progres</th>
                                    <th class="w-24 px-2 py-2.5 text-center">LK (1–5)</th>
                                    <th class="w-24 px-2 py-2.5 text-center">LD (1–5)</th>
                                    <th class="w-24 px-3 py-2.5 text-center">Besaran</th>
                                    <th class="min-w-[160px] px-3 py-2.5">Catatan (Opsional)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($baris as $row)
                                    @php
                                        $r = $row['risiko'];
                                        $eval = $row['evaluasi'];
                                        $prev = $row['sebelumnya'];
                                        $klas = \App\Models\Risiko::klasifikasi($row['besaran_default']);
                                    @endphp
                                    <tr class="align-middle transition hover:bg-slate-50/70"
                                        data-eval-row="{{ $r->id }}">
                                        <td class="px-3 py-3 text-center">
                                            <input type="hidden" name="items[{{ $r->id }}][simpan]" value="0">
                                            <input type="checkbox" name="items[{{ $r->id }}][simpan]" value="1"
                                                checked data-eval-check class="h-4 w-4 accent-[#005FAC]"
                                                aria-label="Simpan penilaian {{ $r->kejadian_risiko }}">
                                        </td>
                                        <td class="px-3 py-3">
                                            <a href="{{ route('risiko.show', ['risiko' => $r, 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                                class="font-medium text-slate-900 hover:text-[#005FAC] hover:underline">
                                                {{ \Illuminate\Support\Str::limit($r->kejadian_risiko, 80) }}
                                            </a>
                                            <div class="mt-0.5 text-xs text-slate-500">
                                                {{ $r->bidang?->nama ?? 'Belum di-assign' }}
                                                @if ($eval)
                                                    · <span class="font-medium text-emerald-700">Sudah dinilai</span>
                                                @else
                                                    · <span class="text-slate-400">Belum dinilai bulan ini</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-center text-xs text-slate-600">
                                            @if ($prev)
                                                <div class="font-semibold text-slate-800">{{ $prev->besaran_risiko }}</div>
                                                <div class="text-[11px] text-slate-400">
                                                    {{ $daftarBulan[$prev->bulan] ?? $prev->bulan }}</div>
                                            @else
                                                <div class="font-semibold text-slate-800">{{ $r->besaran_risiko }}</div>
                                                <div class="text-[11px] text-slate-400">Awal tahun</div>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-center text-xs">
                                            @if ($row['status_iru'])
                                                <span @class([
                                                    'font-semibold',
                                                    'text-emerald-700' => $row['status_iru'] === 'Aman',
                                                    'text-amber-700' => $row['status_iru'] === 'Waspada',
                                                    'text-red-700' => $row['status_iru'] === 'Awas',
                                                ])>IRU: {{ $row['status_iru'] }}</span>
                                            @else
                                                <span class="text-slate-400">IRU: -</span>
                                            @endif
                                            <div class="text-[11px] text-slate-500">{{ $row['jumlah_progres'] }} progres
                                            </div>
                                        </td>
                                        <td class="px-2 py-3 text-center">
                                            <select name="items[{{ $r->id }}][level_kemungkinan]" data-eval-lk
                                                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-center text-sm font-semibold text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <option value="{{ $i }}" @selected($row['lk_default'] === $i)>
                                                        {{ $i }}</option>
                                                @endfor
                                            </select>
                                        </td>
                                        <td class="px-2 py-3 text-center">
                                            <select name="items[{{ $r->id }}][level_dampak]" data-eval-ld
                                                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-center text-sm font-semibold text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <option value="{{ $i }}" @selected($row['ld_default'] === $i)>
                                                        {{ $i }}</option>
                                                @endfor
                                            </select>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-center">
                                            <span class="inline-flex items-center gap-1.5 font-bold text-slate-900"
                                                data-eval-preview>
                                                <span class="h-2.5 w-2.5 rounded-full" data-eval-dot
                                                    style="background-color: {{ $klas['hex'] }}"></span>
                                                <span data-eval-score>{{ $row['besaran_default'] }}</span>
                                            </span>
                                        </td>
                                        <td class="px-3 py-3">
                                            <input type="text" name="items[{{ $r->id }}][catatan]"
                                                maxlength="500"
                                                value="{{ old('items.' . $r->id . '.catatan', $eval?->catatan) }}"
                                                placeholder="Catatan rapat UPR…"
                                                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50/60 px-5 py-3.5">
                        <button type="submit"
                            class="inline-flex h-10 items-center rounded-lg bg-[#005FAC] px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#004b8a]">
                            Simpan Penilaian {{ $namaBulanAktif }} {{ $tahun }}
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </div>

    <script>
        (function() {
            const matriks = @json($matriksBesaranJs);
            const warnaUntuk = (b) => {
                if (b >= 20) return '#DC2626';
                if (b >= 16) return '#F97316';
                if (b >= 12) return '#EAB308';
                if (b >= 6) return '#22C55E';
                return '#3B82F6';
            };

            document.querySelectorAll('[data-eval-row]').forEach((row) => {
                const lkEl = row.querySelector('[data-eval-lk]');
                const ldEl = row.querySelector('[data-eval-ld]');
                const scoreEl = row.querySelector('[data-eval-score]');
                const dotEl = row.querySelector('[data-eval-dot]');
                if (!lkEl || !ldEl || !scoreEl) return;

                const update = () => {
                    const lk = parseInt(lkEl.value, 10);
                    const ld = parseInt(ldEl.value, 10);
                    const score = matriks[lk] && matriks[lk][ld] ? matriks[lk][ld] : 1;
                    scoreEl.textContent = String(score);
                    if (dotEl) dotEl.style.backgroundColor = warnaUntuk(score);
                };

                lkEl.addEventListener('change', update);
                ldEl.addEventListener('change', update);
            });

            const selectAll = document.getElementById('eval-select-all');
            const rowChecks = Array.from(document.querySelectorAll('[data-eval-check]'));
            if (selectAll && rowChecks.length > 0) {
                const syncHeaderState = () => {
                    const checkedCount = rowChecks.filter((cb) => cb.checked).length;
                    selectAll.checked = checkedCount === rowChecks.length;
                    selectAll.indeterminate = checkedCount > 0 && checkedCount < rowChecks.length;
                };

                selectAll.addEventListener('change', () => {
                    rowChecks.forEach((cb) => {
                        cb.checked = selectAll.checked;
                    });
                    selectAll.indeterminate = false;
                });

                rowChecks.forEach((cb) => {
                    cb.addEventListener('change', syncHeaderState);
                });

                syncHeaderState();
            }
        })();
    </script>
@endsection
