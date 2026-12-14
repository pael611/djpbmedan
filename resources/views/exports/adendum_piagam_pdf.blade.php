<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Adendum Piagam Manajemen Risiko {{ $adendum->nomor_adendum }}</title>
    <style>
        @page {
            margin: 14px 16px;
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
            vertical-align: top;
        }

        .section-heading {
            background-color: #005FAC;
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            margin: 8px 0 4px 0;
            padding: 4px 7px;
        }

        table.grid {
            border-collapse: collapse;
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

        .text-center {
            text-align: center;
        }

        .badge {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            display: inline-block;
            font-size: 7.5px;
            font-weight: bold;
            padding: 1px 4px;
        }

        .ttd-wrap {
            break-inside: avoid;
            margin-top: 16px;
            page-break-inside: avoid;
            width: 100%;
        }

        .ttd-box {
            margin-left: 66%;
            width: 34%;
        }

        .ttd-box p {
            font-size: 8.5px;
            margin: 0;
        }
    </style>
</head>

<body>
    <h1 class="doc-title">ADENDUM PIAGAM MANAJEMEN RISIKO</h1>
    <p class="doc-subtitle">{{ $adendum->judul }}</p>

    <table class="meta">
        <tr>
            <td style="width: 17%;">Unit Organisasi</td>
            <td style="width: 1.5%;">:</td>
            <td>KANTOR WILAYAH DIREKTORAT JENDERAL PERBENDAHARAAN PROVINSI SUMATERA UTARA (UPR-Two)</td>
            <td style="width: 15%;">Nomor Adendum</td>
            <td style="width: 1.5%;">:</td>
            <td style="width: 22%;"><strong>{{ $adendum->nomor_adendum }}</strong></td>
        </tr>
        <tr>
            <td>Tahun Penetapan</td>
            <td>:</td>
            <td>{{ $adendum->tahun }}</td>
            <td>Tanggal Terbit</td>
            <td>:</td>
            <td>{{ $adendum->tanggal_terbit?->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td>Dasar Perubahan</td>
            <td>:</td>
            <td colspan="4">{{ $adendum->dasar_perubahan ?: 'Penyesuaian penetapan risiko, ketetapan IRU, atau rencana mitigasi berdasarkan hasil pemantauan/evaluasi UPR.' }}</td>
        </tr>
    </table>

    <div class="section-heading">1. Ringkasan Perubahan (Sebelum vs Setelah Adendum)</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 7%;">Kode</th>
                <th style="width: 21%;">Kejadian Risiko / Objek</th>
                <th style="width: 12%;">Jenis Perubahan</th>
                <th style="width: 24%;">Kondisi Sebelum Adendum</th>
                <th style="width: 24%;">Kondisi Setelah Adendum</th>
                <th style="width: 8%;">Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($adendum->ringkasan_perubahan as $item)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center"><strong>{{ $item['nomor_risiko'] ?? '-' }}</strong></td>
                    <td>
                        <strong>{{ $item['kejadian_risiko'] ?? '-' }}</strong>
                        <div style="color: #475569; font-size: 7.5px;">Bidang: {{ $item['bidang'] ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="badge">{{ $item['aksi'] ?? '-' }}</span>
                        <div style="margin-top: 2px;">{{ $item['ringkasan'] ?? '-' }}</div>
                    </td>
                    <td>{{ $item['sebelum'] ?? '-' }}</td>
                    <td><strong>{{ $item['sesudah'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ $item['terjadi_pada'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada butir perubahan tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-heading">2. Daftar Kejadian Risiko &amp; IRU Berlaku Pasca Adendum (Penomoran Baku KMK-105)</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 6%;">Kode</th>
                <th style="width: 28%;">Sasaran Organisasi</th>
                <th style="width: 30%;">Kejadian Risiko</th>
                <th style="width: 11%;">Kategori</th>
                <th style="width: 25%;">Indikator Risiko Utama (IRU)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($risikoAktif as $r)
                @php($kodeRisiko = $penomoran['risiko'][$r->id] ?? '1.1')
                <tr>
                    <td class="text-center"><strong>{{ $kodeRisiko }}</strong></td>
                    <td>{{ $r->sasaran }}</td>
                    <td>{{ $r->kejadian_risiko }}</td>
                    <td class="text-center">{{ $r->kategori_risiko ?? '-' }}</td>
                    <td>
                        @forelse ($r->indikatorIru as $iru)
                            <div><strong>{{ $penomoran['iru'][$iru->id] ?? ($kodeRisiko . ' a') }}</strong> {{ $iru->nama_indikator }}</div>
                        @empty
                            <span>-</span>
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Belum ada kejadian risiko aktif pada tahun {{ $adendum->tahun }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <p>Medan, {{ $adendum->tanggal_terbit?->translatedFormat('d F Y') }}</p>
            <p>Kepala Kanwil DJPb Provinsi Sumatera Utara</p>
            <div style="height: 44px;"></div>
            <p style="font-weight: bold;">______________________________</p>
        </div>
    </div>
</body>

</html>
