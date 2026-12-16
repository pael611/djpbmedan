<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Adendum Piagam Manajemen Risiko {{ $adendum->nomor_adendum }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 16mm;
        }

        body {
            color: #000000;
            font-family: "Times New Roman", DejaVu Serif, Georgia, serif;
            font-size: 11pt;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        .page-frame {
            border: 1px solid #000000;
            box-sizing: border-box;
            min-height: 245mm;
            padding: 20px 30px 26px 30px;
        }

        .crest-wrap {
            margin: 0 0 10px 0;
            text-align: center;
        }

        .crest-img {
            height: 76px;
            width: auto;
        }

        .header-block {
            margin: 0 0 22px 0;
            text-align: center;
        }

        .header-title {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.2px;
            line-height: 1.35;
            margin: 0;
            text-transform: uppercase;
        }

        .header-unit {
            font-size: 11pt;
            font-weight: normal;
            line-height: 1.4;
            margin: 2px 0 0 0;
            text-transform: uppercase;
        }

        .header-meta {
            font-size: 11pt;
            line-height: 1.4;
            margin: 2px 0 0 0;
        }

        .opening-text {
            margin: 0 0 14px 0;
            text-align: justify;
            text-indent: 34px;
        }

        table.section-list {
            border-collapse: collapse;
            margin: 0 0 12px 0;
            width: 100%;
        }

        table.section-list td {
            padding: 2px 0;
            vertical-align: top;
        }

        .section-letter {
            width: 22px;
        }

        .section-heading {
            margin: 0 0 4px 0;
        }

        ol.item-list {
            margin: 0 0 10px 0;
            padding-left: 18px;
        }

        ol.item-list li {
            margin-bottom: 5px;
            text-align: justify;
        }

        .item-context {
            font-weight: bold;
        }

        .item-detail {
            margin-top: 1px;
        }

        .dasar-note {
            margin: 8px 0 14px 0;
            text-align: justify;
        }

        .ttd-wrap {
            break-inside: avoid;
            margin-top: 32px;
            page-break-inside: avoid;
            width: 100%;
        }

        table.ttd-table {
            border-collapse: collapse;
            width: 100%;
        }

        table.ttd-table td.ttd-spacer {
            width: 44%;
        }

        table.ttd-table td.ttd-col {
            text-align: center;
            vertical-align: top;
            width: 56%;
        }

        .ttd-col p {
            margin: 0 0 4px 0;
        }

        .ttd-space {
            height: 58px;
            line-height: 58px;
        }

        .ttd-name {
            margin-top: 6px;
        }
    </style>
</head>

<body>
    @php
        $tanggalPenetapan = $adendum->tanggal_terbit?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y');
        $items = $butirPerubahan ?? ($adendum->ringkasan_perubahan ?? []);
    @endphp

    <div class="page-frame">
        @if (! empty($logoDataUri))
            <div class="crest-wrap">
                <img src="{{ $logoDataUri }}" alt="Logo Kementerian Keuangan Republik Indonesia" class="crest-img">
            </div>
        @endif

        <div class="header-block">
            <p class="header-title">ADENDUM PIAGAM DAN DATA PENDUKUNG</p>
            <p class="header-title">MANAJEMEN RISIKO</p>
            <p class="header-unit">KANTOR WILAYAH DIREKTORAT JENDERAL PERBENDAHARAAN PROVINSI SUMATERA UTARA</p>
            <p class="header-unit">DIREKTORAT JENDERAL PERBENDAHARAAN</p>
            <p class="header-unit">KEMENTERIAN KEUANGAN</p>
            <p class="header-meta">TAHUN {{ $adendum->tahun }}</p>
            <p class="header-meta">NOMOR: {{ $adendum->nomor_adendum }}</p>
        </div>

        <p class="opening-text">
            Pada hari ini, telah disepakati adanya adendum piagam manajemen risiko nomor {{ $adendum->nomor_adendum }}
            dan/atau data pendukung manajemen risiko tahun {{ $adendum->tahun }}, dengan rincian sebagai berikut:
        </p>

        <table class="section-list">
            <tr>
                <td class="section-letter">a.</td>
                <td>
                    <div class="section-heading">Sebelum adendum</div>
                    @if (! empty($items))
                        <ol class="item-list">
                            @foreach ($items as $item)
                                <li>
                                    <span class="item-context">
                                        [{{ $item['nomor_risiko'] ?? '-' }}] {{ $item['kejadian_risiko'] ?? '-' }}
                                        @if (! empty($item['bidang']) && $item['bidang'] !== '-')
                                            ({{ $item['bidang'] }})
                                        @endif
                                    </span>
                                    <div class="item-detail">{!! nl2br(e($item['sebelum'] ?? '-')) !!}</div>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <div class="item-detail">..................................................</div>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="section-letter">b.</td>
                <td>
                    <div class="section-heading">Setelah adendum</div>
                    @if (! empty($items))
                        <ol class="item-list">
                            @foreach ($items as $item)
                                <li>
                                    <span class="item-context">
                                        [{{ $item['nomor_risiko'] ?? '-' }}] {{ $item['kejadian_risiko'] ?? '-' }}
                                        @if (! empty($item['bidang']) && $item['bidang'] !== '-')
                                            ({{ $item['bidang'] }})
                                        @endif
                                    </span>
                                    <div class="item-detail">{!! nl2br(e($item['sesudah'] ?? '-')) !!}</div>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <div class="item-detail">..................................................</div>
                    @endif
                </td>
            </tr>
        </table>

        @if (! empty($adendum->dasar_perubahan))
            <p class="dasar-note">
                Dasar perubahan: {{ $adendum->dasar_perubahan }}
            </p>
        @endif

        <div class="ttd-wrap">
            <table class="ttd-table">
                <tr>
                    <td class="ttd-spacer"></td>
                    <td class="ttd-col">
                        <p>Medan, {{ $tanggalPenetapan }}</p>
                        <p>Kepala Kantor Wilayah Direktorat Jenderal Perbendaharaan Provinsi Sumatera Utara,</p>
                        <div class="ttd-space">&nbsp;</div>
                        <p class="ttd-name">..................................................</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>

</html>
