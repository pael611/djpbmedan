<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Profil dan Daftar Kejadian Risiko {{ $tahun }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 9mm 10mm;
        }

        body {
            color: #0f172a;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5px;
            line-height: 1.35;
            margin: 0;
        }

        .header {
            border-bottom: 2px solid #005FAC;
            margin-bottom: 10px;
            padding-bottom: 6px;
        }

        .header-title {
            color: #005FAC;
            font-size: 14px;
            font-weight: bold;
            margin: 0;
        }

        .header-sub {
            color: #475569;
            font-size: 9px;
            margin: 2px 0 0 0;
        }

        .meta-bar {
            margin-bottom: 8px;
            width: 100%;
        }

        .meta-bar td {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 8px;
            padding: 4px 7px;
        }

        table.profil {
            border-collapse: collapse;
            width: 100%;
        }

        table.profil th {
            background-color: #005FAC;
            border: 1px solid #004b8a;
            color: #ffffff;
            font-size: 8px;
            font-weight: bold;
            padding: 5px 4px;
            text-align: center;
            vertical-align: middle;
        }

        table.profil td {
            border: 1px solid #cbd5e1;
            padding: 4px 5px;
            vertical-align: top;
        }

        .text-center {
            text-align: center;
        }

        .muted {
            color: #64748b;
            font-size: 7.5px;
        }

        .badge {
            border-radius: 3px;
            display: inline-block;
            font-size: 8px;
            font-weight: bold;
            padding: 1.5px 5px;
        }

        .badge-ya {
            background-color: #dcfce7;
            color: #166534;
        }

        .badge-tidak {
            background-color: #f1f5f9;
            color: #475569;
        }

        .footer {
            color: #64748b;
            font-size: 7.5px;
            margin-top: 8px;
            text-align: right;
        }
    </style>
</head>

<body>
    @php
        $totalRisiko = $items->count();
        $totalMitigasi = $items->filter(fn ($it) => (bool) ($it['risiko']->keputusan_mitigasi ?? true))->count();
        $totalNonMitigasi = $totalRisiko - $totalMitigasi;
        $totalTinggi = $items->filter(fn ($it) => (int) $it['besaran'] >= 16)->count();
        $bulanSingkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    @endphp

    <div class="header">
        <h1 class="header-title">PROFIL DAN DAFTAR KEJADIAN RISIKO — {{ strtoupper($labelPeriode) }}</h1>
        <p class="header-sub">
            Kanwil Direktorat Jenderal Perbendaharaan Provinsi Sumatera Utara
            @if ($bidangFilter)
                · Bidang {{ $bidangFilter->nama }}
            @else
                · Seluruh Bidang
            @endif
        </p>
    </div>

    <table class="meta-bar" cellspacing="0">
        <tr>
            <td><strong>Total Kejadian Risiko:</strong> {{ $totalRisiko }}</td>
            <td><strong>Keputusan Mitigasi (Ya):</strong> {{ $totalMitigasi }}</td>
            <td><strong>Tidak Dimitigasi (Tidak):</strong> {{ $totalNonMitigasi }}</td>
            <td><strong>Tinggi / Sangat Tinggi (&ge; 16):</strong> {{ $totalTinggi }}</td>
            <td><strong>Tanggal Cetak:</strong> {{ now()->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    <table class="profil">
        <thead>
            <tr>
                <th style="width: 4%;">Kode</th>
                <th style="width: 15%;">Sasaran Organisasi</th>
                <th style="width: 19%;">Kejadian Risiko</th>
                <th style="width: 9%;">Bidang &amp; Kategori</th>
                <th style="width: 11%;">Area Dampak</th>
                <th style="width: 5%;">{{ $labelAwalTahun }}</th>
                <th style="width: 8%;">Nilai Terkini<br>(LK·LD·B)</th>
                <th style="width: 5%;">Prio / Mitigasi</th>
                <th style="width: 16%;">Indikator Risiko Utama (IRU)</th>
                <th style="width: 8%;">Residual Harapan<br>(LK·LD·LR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $it)
                @php
                    $r = $it['risiko'];
                    $klas = $it['klasifikasi'];
                    $warnaTeks = in_array($klas['kode'] ?? '', ['merah', 'biru'], true) ? '#FFFFFF' : '#111827';
                    $mitigasiYa = $r->keputusan_mitigasi === null ? true : (bool) $r->keputusan_mitigasi;
                @endphp
                <tr>
                    <td class="text-center">
                        <strong>{{ $r->kode_risiko ?: $loop->iteration }}</strong>
                    </td>
                    <td>{{ $r->sasaran }}</td>
                    <td>
                        <strong>{{ $r->kejadian_risiko }}</strong>
                        @if ($r->jenis_risiko === 'upside')
                            <div class="muted">(Upside Risk)</div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $r->bidang?->nama ?? 'Tidak di-assign' }}</strong>
                        <div class="muted">{{ $r->kategori_risiko ?? '—' }}</div>
                    </td>
                    <td>{{ $r->area_dampak ?? (\App\Models\Risiko::areaDampakUntuk($r->bobot_area_dampak) ?? '—') }}</td>
                    <td class="text-center"><strong>{{ $it['nilai_awal'] ?? '—' }}</strong></td>
                    <td class="text-center">
                        <span class="badge" style="background-color: {{ $klas['hex'] }}; color: {{ $warnaTeks }};">
                            {{ $it['besaran'] }}
                        </span>
                        <div class="muted">LK {{ $it['lk'] }} · LD {{ $it['ld'] }}</div>
                        @if ($it['bulan_evaluasi'])
                            <div class="muted">Eval {{ $bulanSingkat[$it['bulan_evaluasi']] ?? '' }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        <div><strong>{{ $r->prioritas_risiko ? '#' . $r->prioritas_risiko : '—' }}</strong></div>
                        <span class="badge {{ $mitigasiYa ? 'badge-ya' : 'badge-tidak' }}">
                            {{ $mitigasiYa ? 'Ya' : 'Tidak' }}
                        </span>
                    </td>
                    <td>
                        @forelse ($r->indikatorIru as $iru)
                            <div style="margin-bottom: 3px;">
                                <strong>{{ $iru->nama_indikator }}</strong>
                                <div class="muted">
                                    Satuan: {{ $iru->satuan }}
                                    @if ($iru->batas_aman !== null)
                                        · Aman: {{ $iru->batas_aman }}
                                    @endif
                                    @if ($iru->batas_atas !== null)
                                        · Atas: {{ $iru->batas_atas }}
                                    @endif
                                    @if ($iru->batas_bawah !== null)
                                        · Bawah: {{ $iru->batas_bawah }}
                                    @endif
                                </div>
                            </div>
                        @empty
                            <span class="muted">—</span>
                        @endforelse
                    </td>
                    <td class="text-center">
                        @if ($r->residual_lk || $r->residual_ld || $r->residual_lr)
                            <strong>{{ $r->residual_lk ?? '-' }} · {{ $r->residual_ld ?? '-' }} · {{ $r->residual_lr ?? '-' }}</strong>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 14px; color: #64748b;">
                        Belum ada data profil risiko untuk periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        PARIBAN — Pemantauan Risiko Berbasis Online · Kanwil DJPb Provinsi Sumatera Utara
    </div>
</body>

</html>
