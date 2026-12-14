<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Penilaian Mandiri TKPMR Tahun {{ $penilaian->tahun }}</title>
    <style>
        @page {
            margin: 16px 18px;
        }

        body {
            color: #111827;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5px;
            line-height: 1.35;
        }

        .doc-title {
            font-size: 13px;
            font-weight: bold;
            margin: 0 0 2px 0;
            text-align: center;
            text-transform: uppercase;
        }

        .doc-subtitle {
            color: #374151;
            font-size: 9px;
            margin: 0 0 10px 0;
            text-align: center;
        }

        table.meta {
            border-collapse: collapse;
            margin-bottom: 10px;
            width: 100%;
        }

        table.meta td {
            font-size: 8.5px;
            padding: 1.5px 3px;
        }

        table.grid {
            border-collapse: collapse;
            margin-bottom: 10px;
            table-layout: fixed;
            width: 100%;
        }

        table.grid th,
        table.grid td {
            border: 1px solid #111827;
            padding: 4px 5px;
            vertical-align: top;
            word-wrap: break-word;
        }

        table.grid th {
            background-color: #e2e8f0;
            font-size: 8px;
            font-weight: bold;
            text-align: center;
        }

        .section-heading {
            background-color: #005FAC;
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            margin: 8px 0 4px 0;
            padding: 4px 7px;
        }

        .text-center {
            text-align: center;
        }

        .ttd-wrap {
            break-inside: avoid;
            margin-top: 16px;
            page-break-inside: avoid;
            width: 100%;
        }

        .ttd-box {
            margin-left: 62%;
            width: 38%;
        }

        .ttd-box p {
            font-size: 8.5px;
            margin: 0;
        }
    </style>
</head>

<body>
    <h1 class="doc-title">LAPORAN PENILAIAN MANDIRI TKPMR</h1>
    <p class="doc-subtitle">Tingkat Kematangan Penerapan Manajemen Risiko (KMK-105/KMK.01/2022)</p>

    <table class="meta">
        <tr>
            <td style="width: 22%;">Unit Organisasi</td>
            <td style="width: 2%;">:</td>
            <td>KANTOR WILAYAH DIREKTORAT JENDERAL PERBENDAHARAAN PROVINSI SUMATERA UTARA (UPR-Two)</td>
        </tr>
        <tr>
            <td>Tahun Penilaian</td>
            <td>:</td>
            <td>{{ $penilaian->tahun }} ({{ $penilaian->status === 'final' ? 'Final' : 'Draf' }})</td>
        </tr>
        <tr>
            <td>Skor Total &amp; Level Maturitas</td>
            <td>:</td>
            <td><strong>{{ number_format($penilaian->skor_total, 2) }} / 5.00 ({{ $penilaian->level_maturitas }})</strong></td>
        </tr>
    </table>

    <div class="section-heading">1. Rekapitulasi Skor Berbobot (Perencanaan 30%, Kapabilitas 50%, Hasil 20%)</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 35%;">Dimensi Penilaian</th>
                <th style="width: 15%;">Bobot</th>
                <th style="width: 20%;">Skor Dimensi (1-5)</th>
                <th style="width: 30%;">Kontribusi Skor Terbobot</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Perencanaan</td>
                <td class="text-center">30%</td>
                <td class="text-center">{{ number_format($penilaian->skor_perencanaan, 2) }}</td>
                <td class="text-center">{{ number_format($penilaian->skor_perencanaan * 0.30, 2) }}</td>
            </tr>
            <tr>
                <td>Kapabilitas</td>
                <td class="text-center">50%</td>
                <td class="text-center">{{ number_format($penilaian->skor_kapabilitas, 2) }}</td>
                <td class="text-center">{{ number_format($penilaian->skor_kapabilitas * 0.50, 2) }}</td>
            </tr>
            <tr>
                <td>Hasil</td>
                <td class="text-center">20%</td>
                <td class="text-center">{{ number_format($penilaian->skor_hasil, 2) }}</td>
                <td class="text-center">{{ number_format($penilaian->skor_hasil * 0.20, 2) }}</td>
            </tr>
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td>Total Skor Maturitas TKPMR</td>
                <td class="text-center">100%</td>
                <td class="text-center">{{ number_format($penilaian->skor_total, 2) }}</td>
                <td class="text-center">{{ $penilaian->level_maturitas }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-heading">2. Rincian Indikator &amp; Bukti Dukung Data Aktual PARIBAN</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 7%;">Kode</th>
                <th style="width: 14%;">Dimensi</th>
                <th style="width: 28%;">Indikator Penilaian</th>
                <th style="width: 33%;">Bukti Dukung Aktual PARIBAN &amp; Catatan</th>
                <th style="width: 8%;">Skor</th>
                <th style="width: 10%;">Tautan Sistem</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($penilaian->detail_indikator as $row)
                <tr>
                    <td class="text-center"><strong>{{ $row['kode'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ ucfirst($row['dimensi'] ?? '-') }}</td>
                    <td>
                        <strong>{{ $row['judul'] ?? '-' }}</strong>
                        <div style="color: #475569; font-size: 7.5px;">{{ $row['kriteria_kmk105'] ?? '' }}</div>
                    </td>
                    <td>
                        <div>{{ $row['metrik_aktual'] ?? '-' }}</div>
                        @if (! empty($row['catatan']))
                            <div style="margin-top: 2px; color: #1e293b;"><em>Catatan: {{ $row['catatan'] }}</em></div>
                        @endif
                    </td>
                    <td class="text-center"><strong>{{ $row['skor'] ?? '-' }}</strong></td>
                    <td style="font-size: 7px;">{{ $row['tautan_label'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($penilaian->catatan_ukmr)
        <div class="section-heading">3. Kesimpulan &amp; Rekomendasi UKMR (SKKI)</div>
        <div style="border: 1px solid #111827; padding: 6px 8px;">{{ $penilaian->catatan_ukmr }}</div>
    @endif

    <div class="ttd-wrap">
        <div class="ttd-box">
            <p>Medan, {{ ($penilaian->difinalisasi_pada ?? now())->translatedFormat('d F Y') }}</p>
            <p>Unit Kepatuhan Manajemen Risiko (SKKI)</p>
            <div style="height: 44px;"></div>
            <p style="font-weight: bold;">{{ $penilaian->penilai?->name ?? '______________________________' }}</p>
        </div>
    </div>
</body>

</html>
