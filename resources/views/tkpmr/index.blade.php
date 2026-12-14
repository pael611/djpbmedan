@extends('layouts.app')
@section('title', 'Penilaian Mandiri TKPMR (KMK-105)')
@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#005FAC]">Penilaian Mandiri TKPMR | Tahun {{ $tahun }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Evaluasi Tingkat Kematangan Penerapan Manajemen Risiko (KMK-105 Lampiran I) untuk UKMR (SKKI) berbobot Perencanaan 30%, Kapabilitas 50%, dan Hasil 20%.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('tkpmr.index') }}" class="flex items-center gap-2">
                    <label for="tahun-tkpmr" class="text-xs font-medium text-slate-600">Tahun</label>
                    <input id="tahun-tkpmr" type="number" name="tahun" min="2020" max="2100" value="{{ $tahun }}"
                        onchange="this.form.requestSubmit()"
                        class="h-9 w-24 rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">
                </form>
                @if ($penilaian)
                    <a href="{{ route('tkpmr.pdf', $penilaian) }}"
                        class="inline-flex h-9 items-center rounded-lg bg-[#FAB715] px-4 text-sm font-bold text-slate-900 transition hover:bg-[#e6a300]">
                        Unduh PDF TKPMR
                    </a>
                @endif
            </div>
        </div>

        {{-- Ringkasan Skor & Level Maturitas --}}
        <section class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-xl border border-[#005FAC]/25 bg-white p-4">
                <div class="text-xs font-semibold text-slate-500">Total Skor Maturitas</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span id="tkpmr-total-skor" class="text-3xl font-extrabold text-[#005FAC]">{{ number_format($rekap['skor_total'], 2) }}</span>
                    <span class="text-xs text-slate-400">/ 5.00</span>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span id="tkpmr-level-badge" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold text-white"
                        style="background-color: {{ $rekap['level_detail']['warna'] }}">
                        {{ $rekap['level_maturitas'] }}
                    </span>
                    @if ($penilaian)
                        <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                            Status: {{ $penilaian->status === 'final' ? 'Final' : 'Draf' }}
                        </span>
                    @else
                        <span class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                            Belum Disimpan
                        </span>
                    @endif
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-semibold text-slate-500">Perencanaan (Bobot 30%)</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">
                    <span id="tkpmr-skor-perencanaan">{{ number_format($rekap['skor_perencanaan'], 2) }}</span>
                </div>
                <div class="mt-1 text-xs text-slate-500">Kontribusi: <span id="tkpmr-kontribusi-perencanaan">{{ number_format($rekap['skor_perencanaan'] * 0.30, 2) }}</span></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-semibold text-slate-500">Kapabilitas (Bobot 50%)</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">
                    <span id="tkpmr-skor-kapabilitas">{{ number_format($rekap['skor_kapabilitas'], 2) }}</span>
                </div>
                <div class="mt-1 text-xs text-slate-500">Kontribusi: <span id="tkpmr-kontribusi-kapabilitas">{{ number_format($rekap['skor_kapabilitas'] * 0.50, 2) }}</span></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-semibold text-slate-500">Hasil (Bobot 20%)</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">
                    <span id="tkpmr-skor-hasil">{{ number_format($rekap['skor_hasil'], 2) }}</span>
                </div>
                <div class="mt-1 text-xs text-slate-500">Kontribusi: <span id="tkpmr-kontribusi-hasil">{{ number_format($rekap['skor_hasil'] * 0.20, 2) }}</span></div>
            </div>
        </section>

        {{-- Skala Maturitas KMK-105 --}}
        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="mb-2 text-xs font-bold text-slate-700">Skala Level Maturitas TKPMR (KMK-105/KMK.01/2022)</div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-5">
                @foreach (array_reverse($skalaMaturitas) as $skala)
                    <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5 text-xs">
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-bold text-slate-900">{{ $skala['label'] }}</span>
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold text-white" style="background-color: {{ $skala['warna'] }}">
                                {{ number_format($skala['min'], 2) }} - {{ number_format($skala['max'], 2) }}
                            </span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-600">{{ $skala['deskripsi'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Form Checklist Penilaian Mandiri --}}
        <form method="POST" action="{{ route('tkpmr.store') }}" class="space-y-5" id="form-tkpmr">
            @csrf
            <input type="hidden" name="tahun" value="{{ $tahun }}">

            @php
                $dimensiMeta = [
                    'perencanaan' => ['judul' => 'Dimensi 1: Perencanaan (Bobot 30%)', 'bobot' => '30%'],
                    'kapabilitas' => ['judul' => 'Dimensi 2: Kapabilitas (Bobot 50%)', 'bobot' => '50%'],
                    'hasil' => ['judul' => 'Dimensi 3: Hasil (Bobot 20%)', 'bobot' => '20%'],
                ];
            @endphp

            @foreach ($dimensiMeta as $dimKey => $dimInfo)
                @php
                    $itemsDimensi = collect($checklist)->where('dimensi', $dimKey)->values();
                @endphp
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-[#005FAC]/[0.04] px-5 py-3">
                        <h2 class="text-base font-bold text-[#005FAC]">{{ $dimInfo['judul'] }}</h2>
                        <span class="rounded-full bg-[#005FAC]/10 px-2.5 py-0.5 text-xs font-semibold text-[#005FAC]">{{ $itemsDimensi->count() }} Indikator</span>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach ($itemsDimensi as $item)
                            <div class="grid grid-cols-1 gap-4 p-5 lg:grid-cols-12">
                                <div class="space-y-1.5 lg:col-span-6">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-[#005FAC] px-2 py-0.5 text-xs font-bold text-white">{{ $item['kode'] }}</span>
                                        <h3 class="text-sm font-bold text-slate-900">{{ $item['judul'] }}</h3>
                                    </div>
                                    <p class="text-xs text-slate-600">{{ $item['kriteria_kmk105'] }}</p>
                                    <div class="mt-2 rounded-lg border border-sky-200 bg-sky-50/70 px-3 py-2 text-xs text-sky-950">
                                        <div><strong>Data Aktual PARIBAN:</strong> {{ $item['metrik_aktual'] }}</div>
                                        <div class="mt-1 flex flex-wrap items-center gap-3">
                                            <a href="{{ $item['tautan_url'] }}" target="_blank" rel="noopener noreferrer"
                                                class="font-semibold text-[#005FAC] underline hover:text-[#004b8a]">
                                                {{ $item['tautan_label'] }} &rarr;
                                            </a>
                                            <span class="text-[11px] text-slate-500">Saran skor otomatis: <strong>{{ $item['saran_skor'] }}/5</strong></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="lg:col-span-2">
                                    <label for="skor-{{ $item['kode'] }}" class="mb-1 block text-xs font-semibold text-slate-700">Skor (1-5)</label>
                                    <select id="skor-{{ $item['kode'] }}" name="skor[{{ $item['kode'] }}]"
                                        data-tkpmr-dimensi="{{ $dimKey }}"
                                        class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-sm font-semibold text-slate-800 focus:border-[#005FAC] focus:outline-none">
                                        @for ($s = 1; $s <= 5; $s++)
                                            <option value="{{ $s }}" @selected((int) $item['skor'] === $s)>
                                                {{ $s }} - {{ [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'][$s] }}
                                            </option>
                                        @endfor
                                    </select>
                                </div>

                                <div class="lg:col-span-4">
                                    <label for="catatan-{{ $item['kode'] }}" class="mb-1 block text-xs font-semibold text-slate-700">Catatan / Referensi Bukti Tambahan</label>
                                    <textarea id="catatan-{{ $item['kode'] }}" name="catatan[{{ $item['kode'] }}]" rows="2"
                                        placeholder="Opsional: nomor ND, tautan dokumen, atau catatan UKMR..."
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ $item['catatan'] }}</textarea>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            {{-- Catatan Umum UKMR & Tombol Simpan --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <label for="catatan_ukmr" class="mb-1.5 block text-sm font-bold text-[#005FAC]">Kesimpulan &amp; Rekomendasi UKMR (SKKI)</label>
                <textarea id="catatan_ukmr" name="catatan_ukmr" rows="3"
                    placeholder="Tuliskan catatan strategis peningkatan maturitas manajemen risiko tahun berjalan..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#005FAC] focus:outline-none">{{ old('catatan_ukmr', $penilaian?->catatan_ukmr) }}</textarea>

                <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                    <button type="submit" name="status" value="draft"
                        class="inline-flex h-9 items-center rounded-lg border border-[#005FAC] bg-white px-4 text-sm font-semibold text-[#005FAC] transition hover:bg-[#005FAC]/5">
                        Simpan sebagai Draf
                    </button>
                    <button type="submit" name="status" value="final"
                        class="inline-flex h-9 items-center rounded-lg bg-[#005FAC] px-4 text-sm font-semibold text-white transition hover:bg-[#004b8a]">
                        Finalisasi Penilaian TKPMR
                    </button>
                </div>
            </section>
        </form>
    </div>

    <script>
        (function () {
            const selects = document.querySelectorAll('select[data-tkpmr-dimensi]');
            if (!selects.length) return;

            const skala = [
                { min: 4.21, label: 'Risk Enabled', warna: '#059669' },
                { min: 3.41, label: 'Risk Managed', warna: '#0284c7' },
                { min: 2.61, label: 'Risk Defined', warna: '#d97706' },
                { min: 1.81, label: 'Risk Aware', warna: '#ea580c' },
                { min: 1.00, label: 'Risk Naïve', warna: '#dc2626' }
            ];

            function updatePreview() {
                const groups = { perencanaan: [], kapabilitas: [], hasil: [] };
                selects.forEach(function (el) {
                    const dim = el.getAttribute('data-tkpmr-dimensi');
                    if (groups[dim]) {
                        groups[dim].push(parseFloat(el.value || '1'));
                    }
                });

                const avg = function (arr) {
                    if (!arr.length) return 1;
                    return arr.reduce(function (a, b) { return a + b; }, 0) / arr.length;
                };

                const p = avg(groups.perencanaan);
                const k = avg(groups.kapabilitas);
                const h = avg(groups.hasil);
                const total = (p * 0.30) + (k * 0.50) + (h * 0.20);

                document.getElementById('tkpmr-skor-perencanaan').textContent = p.toFixed(2);
                document.getElementById('tkpmr-kontribusi-perencanaan').textContent = (p * 0.30).toFixed(2);
                document.getElementById('tkpmr-skor-kapabilitas').textContent = k.toFixed(2);
                document.getElementById('tkpmr-kontribusi-kapabilitas').textContent = (k * 0.50).toFixed(2);
                document.getElementById('tkpmr-skor-hasil').textContent = h.toFixed(2);
                document.getElementById('tkpmr-kontribusi-hasil').textContent = (h * 0.20).toFixed(2);
                document.getElementById('tkpmr-total-skor').textContent = total.toFixed(2);

                let matched = skala[skala.length - 1];
                for (let i = 0; i < skala.length; i++) {
                    if (total >= skala[i].min) {
                        matched = skala[i];
                        break;
                    }
                }
                const badge = document.getElementById('tkpmr-level-badge');
                badge.textContent = matched.label;
                badge.style.backgroundColor = matched.warna;
            }

            selects.forEach(function (el) {
                el.addEventListener('change', updatePreview);
            });
        })();
    </script>
@endsection
