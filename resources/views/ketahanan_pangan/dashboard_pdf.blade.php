<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Dashboard Unit Ketahanan Pangan (Hewani)</title>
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
        .section-title {
            font-size: 11.5px;
            font-weight: bold;
            color: #065f46;
            margin-top: 12px;
            margin-bottom: 6px;
            border-left: 3px solid #059669;
            padding-left: 6px;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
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
        .summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-grid td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            width: 25%;
            vertical-align: top;
        }
        .summary-label {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            display: block;
            margin-bottom: 2px;
        }
        .summary-val {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-emerald { color: #047857; }
        .text-rose { color: #be123c; }
        .font-bold { font-weight: bold; }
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
        <p><strong>RINGKASAN DASHBOARD OPERASIONAL &amp; KEUANGAN</strong></p>
    </div>

    <table class="meta-table">
        <tr>
            <td width="16%"><strong>Periode Monitoring</strong></td>
            <td width="34%">: {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</td>
            <td width="16%"><strong>Dicetak Pada</strong></td>
            <td width="34%">: {{ now('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
    </table>

    <div class="section-title">1. Ringkasan Operasional &amp; Stok</div>
    <table class="summary-grid">
        <tr>
            <td>
                <span class="summary-label">Populasi Ayam</span>
                <span class="summary-val">{{ number_format($stats['populasi_ayam'], 0, ',', '.') }} ekor</span>
            </td>
            <td>
                <span class="summary-label">Produksi Telur (Periode)</span>
                <span class="summary-val text-emerald">{{ number_format($stats['total_produksi_kg'], 1, ',', '.') }} kg</span><br>
                <span style="font-size:9px;color:#64748b;">Retak: {{ $stats['total_telur_retak'] }} btr | Rusak: {{ $stats['total_telur_rusak'] }} btr</span>
            </td>
            <td>
                <span class="summary-label">Penjualan Telur (Periode)</span>
                <span class="summary-val">{{ number_format($stats['total_penjualan_kg'], 1, ',', '.') }} kg</span><br>
                <span style="font-size:9px;color:#64748b;">Stok kandang: {{ number_format($stats['stok_telur_kg'], 1, ',', '.') }} kg</span>
            </td>
            <td>
                <span class="summary-label">Stok Pakan &amp; Rekanan</span>
                <span class="summary-val">{{ number_format($stats['stok_pakan_kg'], 1, ',', '.') }} kg pakan</span><br>
                <span style="font-size:9px;color:#64748b;">Beli rekanan: {{ number_format($stats['total_beli_rekanan_kg'], 1, ',', '.') }} kg (sisa {{ number_format($stats['sisa_stok_rekanan_kg'], 1, ',', '.') }} kg)</span>
            </td>
        </tr>
    </table>

    <div class="section-title">2. Ringkasan Keuangan Periode</div>
    <table class="summary-grid">
        <tr>
            <td>
                <span class="summary-label">Total Pendapatan</span>
                <span class="summary-val text-emerald">Rp {{ number_format($stats['total_pendapatan'], 0, ',', '.') }}</span><br>
                <span style="font-size:9px;color:#64748b;">Penjualan: Rp {{ number_format($stats['pendapatan_penjualan'], 0, ',', '.') }} | Lain: Rp {{ number_format($stats['pendapatan_lain'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Total Pengeluaran</span>
                <span class="summary-val text-rose">Rp {{ number_format($stats['total_pengeluaran'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Laba / Rugi Bersih</span>
                <span class="summary-val {{ $stats['laba_bersih'] >= 0 ? 'text-emerald' : 'text-rose' }}">Rp {{ number_format($stats['laba_bersih'], 0, ',', '.') }}</span><br>
                <span style="font-size:9px;color:#64748b;">{{ $stats['laba_bersih'] >= 0 ? 'SURPLUS / LABA' : 'DEFISIT / RUGI' }}</span>
            </td>
            <td>
                <span class="summary-label">Saldo Kas Usaha</span>
                <span class="summary-val">Rp {{ number_format($stats['saldo_kas'], 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">3. Rekap Harian Produksi &amp; Penjualan Telur</div>
    <table class="data">
        <thead>
            <tr>
                <th width="6%" class="text-center">No</th>
                <th width="16%">Tanggal</th>
                <th width="16%" class="text-right">Produksi (kg)</th>
                <th width="12%" class="text-center">Retak (btr)</th>
                <th width="12%" class="text-center">Rusak (btr)</th>
                <th width="16%" class="text-right">Penjualan (kg)</th>
                <th width="22%" class="text-right">Nilai Penjualan (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $activeRows = collect($dailyTrends)->filter(fn($row) => $row['produksi_kg'] > 0 || $row['penjualan_kg'] > 0 || $row['retak'] > 0 || $row['rusak'] > 0)->values();
            @endphp
            @forelse($activeRows as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($row['tanggal_raw'])->format('d/m/Y') }}</td>
                    <td class="text-right">{{ number_format($row['produksi_kg'], 1, ',', '.') }}</td>
                    <td class="text-center">{{ $row['retak'] }}</td>
                    <td class="text-center">{{ $row['rusak'] }}</td>
                    <td class="text-right">{{ number_format($row['penjualan_kg'], 1, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($row['penjualan_rp'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="color:#64748b;padding:12px;">Belum ada aktivitas produksi maupun penjualan telur pada rentang tanggal ini.</td>
                </tr>
            @endforelse
            <tr style="background:#f1f5f9;font-weight:bold;">
                <td colspan="2" class="text-right">TOTAL PERIODE</td>
                <td class="text-right">{{ number_format($stats['total_produksi_kg'], 1, ',', '.') }} kg</td>
                <td class="text-center">{{ $stats['total_telur_retak'] }}</td>
                <td class="text-center">{{ $stats['total_telur_rusak'] }}</td>
                <td class="text-right">{{ number_format($stats['total_penjualan_kg'], 1, ',', '.') }} kg</td>
                <td class="text-right">Rp {{ number_format($stats['pendapatan_penjualan'], 0, ',', '.') }}</td>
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
