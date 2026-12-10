<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Formulir Mitigasi Risiko {{ $tahun }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 6mm 6mm 8mm 6mm;
        }

        body {
            color: #111827;
            font-family: DejaVu Sans, sans-serif;
            font-size: 7.5px;
            line-height: 1.3;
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
            font-size: 8px;
            font-weight: bold;
            padding: 1px 0;
            vertical-align: top;
        }

        /* Tabel utama Formulir Mitigasi | table-layout: auto + width 1% pada kolom angka agar sel teks panjang maksimal */
        table.mitigasi {
            border-collapse: collapse;
            table-layout: auto;
            width: 100%;
        }

        table.mitigasi thead {
            display: table-header-group;
        }

        table.mitigasi tfoot {
            display: table-footer-group;
        }

        table.mitigasi tbody tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        table.mitigasi th,
        table.mitigasi td {
            border: 1px solid #111827;
            padding: 3px 4px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.mitigasi th {
            background-color: #ffffff;
            font-size: 7.2px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        table.mitigasi td {
            font-size: 7.2px;
            vertical-align: top;
        }

        table.mitigasi th.num-col,
        table.mitigasi td.num-col {
            font-size: 6.8px;
            padding: 2.5px 3px;
            text-align: center;
            white-space: nowrap;
            width: 1%;
        }

        table.mitigasi th.text-col,
        table.mitigasi td.text-col {
            font-size: 7.2px;
            padding: 3px 4px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .bullet-line {
            margin: 0 0 2px 0;
            padding-left: 8px;
            text-indent: -8px;
        }

        .ttd-wrap {
            break-inside: avoid;
            margin-top: 18px;
            page-break-inside: avoid;
            width: 100%;
        }

        .ttd-box {
            margin-left: 68%;
            width: 32%;
        }

        .ttd-box p {
            font-size: 8.5px;
            margin: 0;
        }
    </style>
</head>

<body>
    @php
        $formatBullets = static function (?string $text): array {
            $trimmed = trim((string) $text);
            if ($trimmed === '') {
                return [];
            }

            $lines = preg_split('/\r\n|\r|\n/', $trimmed) ?: [];
            $result = [];
            foreach ($lines as $line) {
                $clean = ltrim(trim($line), "•-* \t");
                if ($clean !== '') {
                    $result[] = $clean;
                }
            }

            return $result;
        };
    @endphp

    <h1 class="doc-title">FORMULIR MITIGASI RISIKO</h1>

    <table class="meta">
        <tr>
            <td style="width: 18%;">Unit Organisasi</td>
            <td style="width: 2%;">:</td>
            <td>KANTOR WILAYAH DIREKTORAT JENDERAL PERBENDAHARAAN PROVINSI SUMATERA UTARA{{ $bidangFilter ? ' | ' . strtoupper($bidangFilter->nama) : '' }}</td>
        </tr>
        <tr>
            <td>Periode Penetapan</td>
            <td>:</td>
            <td>{{ $tahun }}</td>
        </tr>
    </table>

    <table class="mitigasi">
        <thead>
            <tr>
                <th rowspan="2" class="num-col">No</th>
                <th rowspan="2" class="text-col">Kejadian Risiko</th>
                <th colspan="8">Rencana Mitigasi</th>
            </tr>
            <tr>
                <th class="text-col">Opsi Mitigasi Risiko</th>
                <th class="text-col">Rencana Aksi<br>Mitigasi Risiko</th>
                <th class="text-col">Output</th>
                <th class="num-col">Target</th>
                <th class="text-col">Kendala</th>
                <th class="text-col">Sumber Daya<br>yang<br>Dibutuhkan</th>
                <th class="text-col">Jadwal<br>Implementasi</th>
                <th class="text-col">Penanggung<br>Jawab</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarRisiko as $r)
                @php
                    $fm = $r->formulirMitigasi;
                    $aksiLines = $formatBullets($fm?->rencana_aksi);
                    $outputLines = $formatBullets($fm?->output);
                    $targetLines = $formatBullets($fm?->target);
                    $kendalaLines = $formatBullets($fm?->kendala);
                    $sumberLines = $formatBullets($fm?->sumber_daya);
                    $jadwalLines = $formatBullets($fm?->jadwal_implementasi);
                    $pjLines = $formatBullets($fm?->penanggung_jawab ?: ($r->bidang?->nama ?? ''));
                @endphp
                <tr>
                    <td class="num-col">{{ $penomoranRisiko[$r->id] ?? ($r->kode_risiko ?: $loop->iteration) }}</td>
                    <td class="text-col">{{ $r->kejadian_risiko }}</td>
                    <td class="text-col">{{ $fm?->opsi_mitigasi ?: '-' }}</td>
                    <td class="text-col">
                        @forelse ($aksiLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="text-col">
                        @forelse ($outputLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="num-col">
                        @forelse ($targetLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="text-col">
                        @forelse ($kendalaLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="text-col">
                        @forelse ($sumberLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="text-col">
                        @forelse ($jadwalLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="text-col">
                        @forelse ($pjLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="padding: 14px; text-align: center; color: #64748b;">
                        Belum ada data kejadian risiko aktif untuk periode {{ $tahun }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <p>Medan, {{ now()->translatedFormat('d F Y') }}</p>
            <p>Kepala Kanwil DJPb Provinsi Sumatera Utara</p>
            <div style="height: 46px;"></div>
            <p style="font-weight: bold;">______________________________</p>
        </div>
    </div>
</body>

</html>
