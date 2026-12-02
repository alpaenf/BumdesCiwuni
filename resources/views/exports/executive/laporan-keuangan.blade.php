<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ isset($isExcel) ? 'Rekap Keuangan BUMDes' : 'Laporan Keuangan Konsolidasi BUMDes - ' . ($period['label'] ?? '') }}</title>
    @if(!isset($isExcel))
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 12mm 14mm 12mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #0f172a;
            line-height: 1.4;
        }
        .header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 14px;
            color: #1e3a8a;
            text-transform: uppercase;
        }
        .header h2 {
            margin: 2px 0 0 0;
            font-size: 11px;
            color: #334155;
        }
        .header p {
            margin: 3px 0 0 0;
            font-size: 8.5px;
            color: #475569;
        }
        .kpi-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .kpi-grid td {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 8px;
            width: 20%;
        }
        .kpi-label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #475569;
            font-weight: bold;
        }
        .kpi-val {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 12px 0 6px 0;
            text-transform: uppercase;
        }
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.report-table th,
        table.report-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            font-size: 8.5px;
            vertical-align: top;
        }
        table.report-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            text-align: left;
            font-size: 8px;
            text-transform: uppercase;
        }
        table.report-table tr.total-row td {
            background-color: #eff6ff;
            font-weight: bold;
            border-top: 2px solid #1e3a8a;
        }
        .text-right { text-align: right; }
        .note-box {
            border: 1px solid #fde68a;
            background-color: #fffbeb;
            padding: 7px 9px;
            font-size: 8.5px;
            color: #78350f;
            margin-top: 8px;
        }
    </style>
    @endif
</head>
<body>
    @php
        $fmtRp = function ($val) {
            if ($val === null) {
                return 'Belum Tercatat';
            }
            $num = (float) $val;
            $prefix = $num < 0 ? '-Rp ' : 'Rp ';
            return $prefix . number_format(abs($num), 0, ',', '.');
        };
    @endphp

    @if(isset($isExcel))
    <table>
        <tr><td colspan="9"></td></tr>
        <tr><td colspan="9"></td></tr>
        <tr>
            <th colspan="9" style="font-size:14pt; font-weight:bold; text-align:center;">BUMDesa Dammar Wulan - Desa Ciwuni</th>
        </tr>
        <tr>
            <th colspan="9" style="font-size:12pt; font-weight:bold; text-align:center;">Laporan Keuangan Konsolidasi Unit Usaha</th>
        </tr>
        <tr>
            <th colspan="9" style="font-size:10pt; text-align:center;">Periode: {{ $period['label'] ?? '-' }} ({{ $period['start_date'] ?? '' }} s.d. {{ $period['end_date'] ?? '' }})</th>
        </tr>
        <tr><td colspan="9"></td></tr>
    </table>
    @else
    <div class="header">
        <h1>BUMDesa Dammar Wulan - Desa Ciwuni</h1>
        <h2>Laporan Keuangan Konsolidasi Unit Usaha</h2>
        <p>Periode: {{ $period['label'] ?? '-' }} ({{ $period['start_date'] ?? '' }} s.d. {{ $period['end_date'] ?? '' }}) | Dicetak: {{ $lastUpdated ?? '' }}</p>
    </div>

    <table class="kpi-grid">
        <tr>
            <td>
                <div class="kpi-label">Pendapatan Tercatat</div>
                <div class="kpi-val">{{ $fmtRp($consolidatedSummary['totalPendapatan'] ?? 0) }}</div>
            </td>
            <td>
                <div class="kpi-label">Pengeluaran Tercatat</div>
                <div class="kpi-val">{{ $fmtRp($consolidatedSummary['totalPengeluaran'] ?? null) }}</div>
            </td>
            <td>
                <div class="kpi-label">Laba/Rugi Tercatat</div>
                <div class="kpi-val">{{ $fmtRp($consolidatedSummary['labaRugiTercatat'] ?? null) }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Kas & Bank Unit</div>
                <div class="kpi-val">{{ $fmtRp($consolidatedSummary['totalKasDanBankTercatat'] ?? null) }}</div>
            </td>
            <td>
                <div class="kpi-label">Piutang / Kewajiban</div>
                <div class="kpi-val">{{ $fmtRp($consolidatedSummary['totalPiutangUsaha'] ?? 0) }}</div>
            </td>
        </tr>
    </table>
    @endif

    <div class="section-title">A. Rekapitulasi Keuangan Konsolidasi per Unit Usaha</div>
    <table class="report-table">
        <thead>
            <tr>
                <th>Unit Usaha</th>
                <th class="text-right">Pendapatan</th>
                <th class="text-right">Pengeluaran</th>
                <th class="text-right">Laba / Rugi</th>
                <th class="text-right">Kas Tunai</th>
                <th class="text-right">Saldo Bank</th>
                <th class="text-right">Kas Gabungan</th>
                <th class="text-right">Piutang Usaha</th>
                <th class="text-right">Utang / Kewajiban</th>
            </tr>
        </thead>
        <tbody>
            @foreach($unitRecap as $row)
            <tr>
                <td>
                    <strong>{{ $row['nama'] }}</strong>
                    @if(!empty($row['catatan']))
                        <br><span style="color:#475569;font-size:7.5px;">{{ $row['catatan'] }}</span>
                    @endif
                </td>
                <td class="text-right">{{ $fmtRp($row['pendapatan'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($row['pengeluaran'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($row['laba_rugi'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($row['saldo_kas_tunai'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($row['saldo_bank'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($row['saldo_kas_gabungan'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($row['piutang_usaha'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($row['utang_usaha'] ?? null) }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td>{{ $totalRow['nama'] ?? 'Total Konsolidasi' }}</td>
                <td class="text-right">{{ $fmtRp($totalRow['pendapatan'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($totalRow['pengeluaran'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($totalRow['laba_rugi'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($totalRow['saldo_kas_tunai'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($totalRow['saldo_bank'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($totalRow['saldo_kas_gabungan'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($totalRow['piutang_usaha'] ?? null) }}</td>
                <td class="text-right">{{ $fmtRp($totalRow['utang_usaha'] ?? null) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">B. Tren Bulanan Konsolidasi (6 Bulan Terakhir)</div>
    <table class="report-table">
        <thead>
            <tr>
                <th>Bulan</th>
                <th class="text-right">Pendapatan</th>
                <th class="text-right">Pengeluaran Tercatat</th>
                <th class="text-right">Laba/Rugi Tercatat</th>
                <th class="text-right">Arus Kas Masuk</th>
                <th class="text-right">Arus Kas Keluar</th>
                <th class="text-right">Arus Kas Bersih</th>
            </tr>
        </thead>
        <tbody>
            @foreach($monthlyTrend as $m)
            <tr>
                <td>{{ $m['bulan'] }}</td>
                <td class="text-right">{{ $fmtRp($m['total_pendapatan']) }}</td>
                <td class="text-right">{{ $fmtRp($m['total_pengeluaran']) }}</td>
                <td class="text-right">{{ $fmtRp($m['laba_rugi_tercatat']) }}</td>
                <td class="text-right">{{ $fmtRp($m['kas_masuk']) }}</td>
                <td class="text-right">{{ $fmtRp($m['kas_keluar']) }}</td>
                <td class="text-right">{{ $fmtRp($m['arus_kas_bersih']) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if(!empty($consolidatedSummary['isPartialConsolidation']))
    <div class="note-box">
        <strong>Catatan Keterbatasan Pembukuan:</strong>
        Beban operasional dan buku kas terpisah baru tersedia di Ketahanan Pangan dan Perdagangan Besar. Simpan Pinjam dan WiFi belum memiliki tabel pengeluaran maupun buku kas/bank tersendiri, sehingga angka laba/rugi dan saldo kas konsolidasi di atas hanya mencerminkan transaksi yang benar-benar tercatat.
    </div>
    @endif
</body>
</html>
