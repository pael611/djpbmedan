{{--
  Variabel: $matriks (array [kemungkinan][dampak] => Collection<Risiko>), $judul
  Baris = Level Kemungkinan (5 di atas -> 1 di bawah), Kolom = Level Dampak (1 -> 5)
--}}
@php
    $cls = fn($b) => \App\Models\Risiko::klasifikasi($b);
    $labelK = [5 => 'Hampir Pasti', 4 => 'Sering', 3 => 'Kadang', 2 => 'Jarang', 1 => 'Sangat Jarang'];
    $labelD = [1 => 'Tidak Signifikan', 2 => 'Minor', 3 => 'Moderat', 4 => 'Signifikan', 5 => 'Sangat Signifikan'];
@endphp
<div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
    <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-base font-bold text-[#005FAC]">{{ $judul }}</h2>
        <span class="text-xs text-slate-500">Klik angka ID untuk membuka detail</span>
    </div>
    <div class="overflow-x-auto">
        <table class="mx-auto border-separate border-spacing-1">
            <tbody>
                @for ($k = 5; $k >= 1; $k--)
                    <tr>
                        <th class="w-28 pr-2 text-right text-xs font-medium text-slate-600">
                            <span class="font-semibold text-slate-800">{{ $k }}</span> &middot; {{ $labelK[$k] }}
                        </th>
                        @for ($d = 1; $d <= 5; $d++)
                            @php
                                $besaran = \App\Models\Risiko::hitungBesaran($k, $d);
                                $c = $cls($besaran);
                            @endphp
                            <td class="h-18 w-24 rounded-md p-1.5 align-top transition"
                                style="background: {{ $c['hex'] }}; color: {{ $c['teks'] }};"
                                title="Kemungkinan {{ $k }} × Dampak {{ $d }} = {{ $besaran }} ({{ $c['label'] }})">
                                <div class="mb-1 text-[10px] font-semibold leading-none opacity-75">{{ $besaran }}</div>
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($matriks[$k][$d] as $r)
                                        <a href="{{ route('risiko.show', $r) }}"
                                            title="{{ \App\Models\Risiko::JENIS_RISIKO[$r->jenis_risiko] }} — {{ $r->bidang->nama }}: {{ \Illuminate\Support\Str::limit($r->kejadian_risiko, 80) }}"
                                            aria-label="{{ \App\Models\Risiko::JENIS_RISIKO[$r->jenis_risiko] }} ID {{ $r->id }}"
                                            data-jenis-risiko="{{ $r->jenis_risiko }}"
                                            @if ($r->jenis_risiko === 'downside') style="clip-path: polygon(50% 0%, 61% 35%, 98% 35%, 68% 57%, 79% 91%, 50% 70%, 21% 91%, 32% 57%, 2% 35%, 39% 35%)" @endif
                                            class="bg-white/95 text-slate-900 text-xs font-bold shadow-xs {{ $r->jenis_risiko === 'upside' ? 'rounded-full min-w-8 h-6 px-2' : 'min-w-7 h-7 px-1' }} inline-flex items-center justify-center transition hover:scale-105 hover:bg-white">
                                            {{ $r->id }}
                                        </a>
                                    @endforeach
                                </div>
                            </td>
                        @endfor
                    </tr>
                @endfor
                <tr>
                    <td></td>
                    @for ($d = 1; $d <= 5; $d++)
                        <th class="pt-1.5 text-center text-xs font-semibold text-slate-700">
                            {{ $d }}<br>
                            <span class="text-[10px] font-normal text-slate-500">{{ $labelD[$d] }}</span>
                        </th>
                    @endfor
                </tr>
            </tbody>
        </table>
        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 text-xs text-slate-500">
            <span>Level Dampak &rarr; &nbsp;|&nbsp; Level Kemungkinan &uarr;</span>
            <span class="inline-flex items-center gap-3">
                <span class="inline-flex items-center gap-1">
                    <span class="inline-block h-3 w-3 bg-slate-700" style="clip-path: polygon(50% 0%, 61% 35%, 98% 35%, 68% 57%, 79% 91%, 50% 70%, 21% 91%, 32% 57%, 2% 35%, 39% 35%)"></span>
                    Downside
                </span>
                <span class="inline-flex items-center gap-1">
                    <span class="inline-block h-2.5 w-4 rounded-full border border-slate-700 bg-white"></span>
                    Upside
                </span>
            </span>
        </div>
    </div>
</div>
