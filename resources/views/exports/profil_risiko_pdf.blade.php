<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Formulir Profil dan Peta Risiko {{ $tahun }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 6mm 6mm 8mm 6mm;
        }

        body {
            color: #111827;
            font-family: DejaVu Sans, sans-serif;
            font-size: 6.5px;
            line-height: 1.25;
            margin: 0;
        }

        .doc-title {
            font-size: 11px;
            font-weight: bold;
            margin: 0 0 6px 0;
            text-align: center;
            text-transform: uppercase;
        }

        table.meta {
            border-collapse: collapse;
            margin-bottom: 6px;
            width: 100%;
        }

        table.meta td {
            border: none;
            font-size: 7.5px;
            font-weight: bold;
            padding: 1px 0;
            vertical-align: top;
        }

        .section-heading {
            border: 1px solid #111827;
            border-bottom: none;
            font-size: 8px;
            font-weight: bold;
            padding: 3px 5px;
        }

        /* Tabel 18 Kolom Resmi INCRIMA | header otomatis berulang di setiap halaman & baris tidak terpotong */
        table.profil {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        table.profil thead {
            display: table-header-group;
        }

        table.profil tfoot {
            display: table-footer-group;
        }

        table.profil tbody tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        table.profil th,
        table.profil td {
            border: 1px solid #111827;
            padding: 2.5px 3px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.profil th {
            background-color: #ffffff;
            font-size: 6.3px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        table.profil td {
            font-size: 6.2px;
            padding: 2.5px 3.5px;
            vertical-align: top;
        }

        table.profil td.num-col,
        table.profil th.num-col {
            font-size: 5.8px;
            padding: 1.5px 1px;
            text-align: center;
        }

        .text-center {
            text-align: center;
        }

        .muted {
            color: #64748b;
            font-size: 5.8px;
        }

        /* Halaman 2: Peta Risiko 5x5 */
        .page-break {
            page-break-before: always;
        }

        table.peta {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        table.peta th,
        table.peta td {
            border: 1px solid #111827;
            padding: 4px 5px;
        }

        .peta-hdr {
            background-color: #f8fafc;
            font-size: 8px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        .peta-subhdr {
            background-color: #ffffff;
            font-size: 7.5px;
            font-weight: normal;
            text-align: left;
            vertical-align: middle;
        }

        .peta-cell {
            height: 62px;
            text-align: left;
            vertical-align: top;
        }

        .peta-score {
            font-size: 18px;
            font-weight: bold;
            line-height: 1;
        }

        .peta-chips {
            margin-top: 5px;
        }

        .chip-downside {
            background-color: #ffffff;
            border: 1.2px solid #111827;
            border-radius: 2px;
            color: #111827;
            display: inline-block;
            font-size: 7px;
            font-weight: bold;
            margin: 1px 2px 0 0;
            padding: 1.5px 4px;
        }

        .chip-upside {
            background-color: #ffffff;
            border: 1.2px solid #111827;
            border-radius: 10px;
            color: #111827;
            display: inline-block;
            font-size: 7px;
            font-weight: bold;
            margin: 1px 2px 0 0;
            padding: 1.5px 5px;
        }

        .ttd-wrap {
            break-inside: avoid;
            margin-top: 16px;
            page-break-inside: avoid;
            width: 100%;
        }

        .ttd-box {
            margin-left: 68%;
            width: 32%;
        }

        .ttd-box p {
            font-size: 8px;
            margin: 0;
        }
    </style>
</head>

<body>
    @php
        $labelK = [
            5 => 'Hampir Pasti Terjadi',
            4 => 'Sering Terjadi',
            3 => 'Kadang Terjadi',
            2 => 'Jarang Terjadi',
            1 => 'Hampir Tidak Terjadi',
        ];
        $labelD = [
            1 => '1 - Tidak Signifikan',
            2 => '2 - Minor',
            3 => '3 - Moderat',
            4 => '4 - Signifikan',
            5 => '5 - Sangat Signifikan',
        ];
        $warnaMatriks = [
            'biru' => '#5CC8FF',
            'hijau' => '#1EEB77',
            'kuning' => '#FFFF00',
            'oranye' => '#F79646',
            'merah' => '#F24C4C',
        ];
    @endphp

    <h1 class="doc-title">FORMULIR PROFIL DAN PETA RISIKO</h1>

    <table class="meta">
        <tr>
            <td style="width: 16%;">Unit Organisasi</td>
            <td style="width: 1.5%;">:</td>
            <td>KANTOR WILAYAH DIREKTORAT JENDERAL PERBENDAHARAAN PROVINSI SUMATERA UTARA{{ $bidangFilter ? ' | ' . strtoupper($bidangFilter->nama) : '' }}</td>
        </tr>
        <tr>
            <td>Periode Penetapan</td>
            <td>:</td>
            <td>{{ $tahun }} ({{ $modeLabel }})</td>
        </tr>
    </table>

    <div class="section-heading">1. Profil Risiko</div>
    <table class="profil">
        <colgroup>
            <col style="width: 8.0%;">  {{-- Sasaran Organisasi (teks prioritas) --}}
            <col style="width: 1.6%;">  {{-- No. (angka ringkas) --}}
            <col style="width: 9.0%;">  {{-- Kejadian (teks prioritas) --}}
            <col style="width: 11.5%;"> {{-- Penyebab (teks prioritas) --}}
            <col style="width: 7.0%;">  {{-- Dampak (teks prioritas) --}}
            <col style="width: 3.0%;">  {{-- Kategori Risiko --}}
            <col style="width: 11.5%;"> {{-- Sistem pengendalian yang dilaksanakan (teks prioritas) --}}
            <col style="width: 1.4%;">  {{-- LK (angka ringkas) --}}
            <col style="width: 10.0%;"> {{-- Kemungkinan Penjelasan (teks prioritas) --}}
            <col style="width: 1.4%;">  {{-- LD (angka ringkas) --}}
            <col style="width: 10.5%;"> {{-- Dampak Penjelasan (teks prioritas) --}}
            <col style="width: 1.8%;">  {{-- Besaran Risiko (angka ringkas) --}}
            <col style="width: 1.4%;">  {{-- LR (angka ringkas) --}}
            <col style="width: 1.9%;">  {{-- Prioritas Risiko (angka ringkas) --}}
            <col style="width: 2.5%;">  {{-- Keputusan Mitigasi --}}
            <col style="width: 1.4%;">  {{-- Residual LK (angka ringkas) --}}
            <col style="width: 1.4%;">  {{-- Residual LD (angka ringkas) --}}
            <col style="width: 1.4%;">  {{-- Residual LR (angka ringkas) --}}
            <col style="width: 9.5%;">  {{-- IRU Nama (teks prioritas) --}}
            <col style="width: 3.8%;">  {{-- IRU Batasan Nilai --}}
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2">Sasaran Organisasi</th>
                <th colspan="4">Risiko</th>
                <th rowspan="2">Kategori<br>Risiko</th>
                <th rowspan="2">Sistem pengendalian<br>yang dilaksanakan</th>
                <th colspan="2">Kemungkinan</th>
                <th colspan="2">Dampak</th>
                <th rowspan="2" class="num-col">BR</th>
                <th rowspan="2" class="num-col">LR</th>
                <th rowspan="2" class="num-col">Prio</th>
                <th rowspan="2">Keputusan<br>Mitigasi</th>
                <th colspan="3">Risiko<br>Residual<br>Harapan</th>
                <th colspan="2">Indikator Risiko Utama (IRU)</th>
            </tr>
            <tr>
                <th class="num-col">No</th>
                <th>Kejadian</th>
                <th>Penyebab</th>
                <th>Dampak</th>
                <th class="num-col">LK</th>
                <th>Penjelasan</th>
                <th class="num-col">LD</th>
                <th>Penjelasan</th>
                <th class="num-col">LK</th>
                <th class="num-col">LD</th>
                <th class="num-col">LR</th>
                <th>Nama</th>
                <th>Batasan<br>Nilai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $it)
                @php
                    $r = $it['risiko'];
                    $mitigasiYa = $r->keputusan_mitigasi === null ? true : (bool) $r->keputusan_mitigasi;
                    $formatDuaDigit = fn (?int $val): string => $val !== null ? str_pad((string) $val, 2, '0', STR_PAD_LEFT) : '-';
                @endphp
                <tr>
                    <td>{{ $r->sasaran }}</td>
                    <td class="num-col">{{ $r->kode_risiko ?: $loop->iteration }}</td>
                    <td>{{ $r->kejadian_risiko }}</td>
                    <td>{{ $r->penyebab ?: '-' }}</td>
                    <td>{{ $r->area_dampak ?? (\App\Models\Risiko::areaDampakUntuk($r->bobot_area_dampak) ?? '-') }}</td>
                    <td>{{ $r->kategori_risiko ?: '-' }}</td>
                    <td>{{ $r->sistem_pengendalian ?: '-' }}</td>
                    <td class="num-col">{{ $formatDuaDigit($it['lk']) }}</td>
                    <td>{{ $r->penjelasan_lk ?: '-' }}</td>
                    <td class="num-col">{{ $formatDuaDigit($it['ld']) }}</td>
                    <td>{{ $r->penjelasan_ld ?: '-' }}</td>
                    <td class="num-col"><strong>{{ $it['besaran'] }}</strong></td>
                    <td class="num-col">{{ $formatDuaDigit($it['lr']) }}</td>
                    <td class="num-col">{{ $r->prioritas_risiko ?: '-' }}</td>
                    <td class="num-col">{{ $mitigasiYa ? 'Ya' : 'Tidak' }}</td>
                    <td class="num-col">{{ $formatDuaDigit($r->residual_lk) }}</td>
                    <td class="num-col">{{ $formatDuaDigit($r->residual_ld) }}</td>
                    <td class="num-col">{{ $formatDuaDigit($r->residual_lr) }}</td>
                    <td>
                        @forelse ($r->indikatorIru as $iru)
                            <div style="margin-bottom: 2px;">{{ $iru->nama_indikator }}</div>
                        @empty
                            <span class="muted">-</span>
                        @endforelse
                    </td>
                    <td>
                        @forelse ($r->indikatorIru as $iru)
                            <div style="margin-bottom: 2px;">
                                @if ($iru->batas_atas !== null)
                                    <div>BA:{{ rtrim(rtrim(number_format((float) $iru->batas_atas, 2, '.', ''), '0'), '.') }}</div>
                                @endif
                                @if ($iru->polarisasi === 'stabilize')
                                    @if ($iru->batas_aman_atas !== null)
                                        <div>BM(A):{{ rtrim(rtrim(number_format((float) $iru->batas_aman_atas, 2, '.', ''), '0'), '.') }}</div>
                                    @endif
                                    @if ($iru->batas_aman_bawah !== null)
                                        <div>BM(B):{{ rtrim(rtrim(number_format((float) $iru->batas_aman_bawah, 2, '.', ''), '0'), '.') }}</div>
                                    @endif
                                @elseif ($iru->batas_aman !== null)
                                    <div>BM:{{ rtrim(rtrim(number_format((float) $iru->batas_aman, 2, '.', ''), '0'), '.') }}</div>
                                @endif
                                @if ($iru->batas_bawah !== null)
                                    <div>BB:{{ rtrim(rtrim(number_format((float) $iru->batas_bawah, 2, '.', ''), '0'), '.') }}</div>
                                @endif
                            </div>
                        @empty
                            <span class="muted">-</span>
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="20" class="text-center" style="padding: 12px; color: #64748b;">
                        Belum ada data profil risiko untuk periode {{ $tahun }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Halaman 2: Peta Risiko 5x5 --}}
    <div class="page-break">
        <div class="section-heading">2. Peta Risiko ({{ $modeLabel }})</div>
        <table class="peta">
            <colgroup>
                <col style="width: 4%;">
                <col style="width: 3%;">
                <col style="width: 13%;">
                <col style="width: 16%;">
                <col style="width: 16%;">
                <col style="width: 16%;">
                <col style="width: 16%;">
                <col style="width: 16%;">
            </colgroup>
            <tr>
                <th rowspan="2" colspan="3" class="peta-hdr">Matriks Analisis<br>Risiko</th>
                <th colspan="5" class="peta-hdr">Level Dampak</th>
            </tr>
            <tr>
                @for ($d = 1; $d <= 5; $d++)
                    <th class="peta-subhdr">{{ $labelD[$d] }}</th>
                @endfor
            </tr>
            @for ($k = 5; $k >= 1; $k--)
                <tr>
                    @if ($k === 5)
                        <td rowspan="5" class="peta-hdr">Level<br>Kemung-<br>kinan</td>
                    @endif
                    <td class="peta-hdr">{{ $k }}</td>
                    <td class="peta-subhdr">{{ $labelK[$k] }}</td>
                    @for ($d = 1; $d <= 5; $d++)
                        @php
                            $skorSel = \App\Models\Risiko::hitungBesaran($k, $d);
                            $kodeSel = \App\Models\Risiko::klasifikasi($skorSel)['kode'];
                            $bgSel = $warnaMatriks[$kodeSel] ?? '#FFFFFF';
                            $isiSel = $matriksPeta[$k][$d] ?? collect();
                        @endphp
                        <td class="peta-cell" style="background-color: {{ $bgSel }};">
                            <div class="peta-score">{{ $skorSel }}</div>
                            @if ($isiSel->isNotEmpty())
                                <div class="peta-chips">
                                    @foreach ($isiSel as $entry)
                                        <span class="{{ $entry['jenis_risiko'] === 'upside' ? 'chip-upside' : 'chip-downside' }}">
                                            {{ $entry['kode'] }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                    @endfor
                </tr>
            @endfor
        </table>

        <div class="ttd-wrap">
            <div class="ttd-box">
                <p>Medan, {{ now()->translatedFormat('d F Y') }}</p>
                <p>Kepala Kanwil DJPb Provinsi Sumatera Utara</p>
                <div style="height: 44px;"></div>
                <p style="font-weight: bold;">______________________________</p>
            </div>
        </div>
    </div>
</body>

</html>
