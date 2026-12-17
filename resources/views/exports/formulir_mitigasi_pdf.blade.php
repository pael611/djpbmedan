<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Formulir Mitigasi Risiko {{ $tahun }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 12mm 10mm;
        }

        body {
            color: #111827;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5px;
            line-height: 1.35;
            margin: 0;
        }

        .doc-title {
            font-size: 12px;
            font-weight: bold;
            margin: 0 0 10px 0;
            text-align: center;
            text-transform: uppercase;
        }

        table.meta {
            border-collapse: collapse;
            margin-bottom: 10px;
            width: 100%;
        }

        table.meta td {
            border: none;
            font-size: 9px;
            font-weight: bold;
            padding: 1.5px 0;
            vertical-align: top;
        }

        /* Tabel utama Formulir Mitigasi | header otomatis berulang di tiap halaman & baris tidak terpotong */
        table.mitigasi {
            border-collapse: collapse;
            table-layout: fixed;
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
            padding: 4px 5px;
            word-wrap: break-word;
        }

        table.mitigasi th {
            background-color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        table.mitigasi td {
            font-size: 8px;
            vertical-align: top;
        }

        .col-no {
            text-align: center;
            width: 3%;
        }

        .col-kejadian {
            width: 15%;
        }

        .col-opsi {
            width: 10%;
        }

        .col-aksi {
            width: 33%;
        }

        .col-output {
            width: 8%;
        }

        .col-target {
            padding: 3px 2px;
            text-align: center;
            width: 1%;
        }

        .col-kendala {
            width: 10%;
        }

        .col-sumber {
            width: 8%;
        }

        .col-jadwal {
            padding: 3px 3px;
            width: 5%;
        }

        .col-pj {
            width: 7%;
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
                <th rowspan="2" class="col-no">No</th>
                <th rowspan="2" class="col-kejadian">Kejadian Risiko</th>
                <th colspan="8">Rencana Mitigasi</th>
            </tr>
            <tr>
                <th class="col-opsi">Opsi Mitigasi Risiko</th>
                <th class="col-aksi">Rencana Aksi<br>Mitigasi Risiko</th>
                <th class="col-output">Output</th>
                <th class="col-target">Target</th>
                <th class="col-kendala">Kendala</th>
                <th class="col-sumber">Sumber Daya<br>yang<br>Dibutuhkan</th>
                <th class="col-jadwal">Jadwal<br>Implementasi</th>
                <th class="col-pj">Penanggung<br>Jawab</th>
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
                    <td class="col-no">{{ $penomoranRisiko[$r->id] ?? ($r->kode_risiko ?: $loop->iteration) }}</td>
                    <td class="col-kejadian">{{ $r->kejadian_risiko }}</td>
                    <td class="col-opsi">{{ $fm?->opsi_mitigasi ?: '-' }}</td>
                    <td class="col-aksi">
                        @forelse ($aksiLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="col-output">
                        @forelse ($outputLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="col-target">
                        @forelse ($targetLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="col-kendala">
                        @forelse ($kendalaLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="col-sumber">
                        @forelse ($sumberLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="col-jadwal">
                        @forelse ($jadwalLines as $ln)
                            <div class="bullet-line">&bull; {{ $ln }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                    <td class="col-pj">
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
