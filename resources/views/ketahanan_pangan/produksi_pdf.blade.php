<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Produksi Telur - Unit Ketahanan Pangan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #059669;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .header h2 {
            margin: 0;
            color: #065f46;
            font-size: 15px;
            text-transform: uppercase;
        }
        .header p {
            margin: 2px 0;
            font-size: 10px;
            color: #475569;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 12px;
        }
        .meta-table td {
            padding: 2px 4px;
            font-size: 10px;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data th, table.data td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            text-align: left;
        }
        table.data th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 10px;
            font-weight: bold;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer {
            margin-top: 26px;
            width: 100%;
        }
        .footer td {
            text-align: center;
            font-size: 10px;
            width: 33.33%;
            vertical-align: top;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>BUMDES DAMMAR WULAN — DESA CIWUNI</h2>
        <p>UNIT KETAHANAN PANGAN (BUDIDAYA AYAM RAS PETELUR / HEWANI)</p>
        <p><strong>REKAP HASIL PRODUKSI TELUR HARIAN</strong></p>
    </div>

    <table class="meta-table">
        <tr>
            <td width="16%"><strong>Periode Data</strong></td>
            <td width="34%">: {{ $isAll ? 'Semua Data Tercatat' : (\Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y')) }}</td>
            <td width="16%"><strong>Dicetak Pada</strong></td>
            <td width="34%">: {{ now('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="13%">Tanggal</th>
                <th width="10%">Hari</th>
                <th width="12%" class="text-right">Butir</th>
                <th width="13%" class="text-right">Produksi (kg)</th>
                <th width="10%" class="text-center">Retak (btr)</th>
                <th width="10%" class="text-center">Rusak (btr)</th>
                <th width="13%" class="text-right">Harga/kg</th>
                <th width="14%" class="text-right">Estimasi Nilai</th>
            </tr>
        </thead>
        <tbody>
            @forelse($productions as $idx => $p)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($p->tanggal)->format('d/m/Y') }}</td>
                    <td>{{ $p->hari ?: '-' }}</td>
                    <td class="text-right">{{ number_format((int) $p->produksi_butir, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>{{ number_format((float) $p->produksi_kg, 2, ',', '.') }}</strong></td>
                    <td class="text-center">{{ (int) $p->telur_retak_butir }}</td>
                    <td class="text-center">{{ (int) $p->telur_rusak_butir }}</td>
                    <td class="text-right">Rp {{ number_format((float) $p->harga_per_kg, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format((float) $p->pendapatan_estimasi, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="color:#64748b;padding:12px;">Belum ada data produksi telur pada periode ini.</td>
                </tr>
            @endforelse
            <tr style="background:#f1f5f9;font-weight:bold;">
                <td colspan="3" class="text-right">TOTAL PRODUKSI:</td>
                <td class="text-right">{{ number_format((int) $summary['total_produksi_butir'], 0, ',', '.') }} btr</td>
                <td class="text-right">{{ number_format((float) $summary['total_produksi_kg'], 2, ',', '.') }} kg</td>
                <td class="text-center">{{ (int) $summary['total_retak_butir'] }} btr</td>
                <td class="text-center">{{ (int) $summary['total_rusak_butir'] }} btr</td>
                <td></td>
                <td class="text-right">Rp {{ number_format((float) $summary['total_estimasi_pendapatan'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="footer" style="page-break-inside: avoid;">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Direktur BUMDes Dammar Wulan</strong>
                <div style="height:55px;"></div>
                <strong>( ............................................ )</strong>
            </td>
            <td>
                Mengetahui,<br>
                <strong>Bendahara BUMDes Dammar Wulan</strong>
                <div style="height:55px;"></div>
                <strong>( ............................................ )</strong>
            </td>
            <td>
                Desa Ciwuni, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}<br>
                <strong>Manager Unit Ketahanan Pangan</strong>
                <div style="height:55px;"></div>
                <strong>( ............................................ )</strong>
            </td>
        </tr>
    </table>
</body>
</html>
