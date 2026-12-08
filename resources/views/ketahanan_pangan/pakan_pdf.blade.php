<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Logistik Pakan - Unit Ketahanan Pangan</title>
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
        .summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-grid td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            width: 33.33%;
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
        <p><strong>LAPORAN LOGISTIK PAKAN ({{ $activeTab === 'pembelian' ? 'RIWAYAT PEMBELIAN PAKAN' : 'PEMAKAIAN & PEMBELIAN PAKAN' }})</strong></p>
    </div>

    <table class="meta-table">
        <tr>
            <td width="16%"><strong>Periode Data</strong></td>
            <td width="34%">: {{ $isAll ? 'Semua Data Tercatat' : (\Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y')) }}</td>
            <td width="16%"><strong>Dicetak Pada</strong></td>
            <td width="34%">: {{ now('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
    </table>

    <table class="summary-grid">
        <tr>
            <td>
                <span class="summary-label">Stok Pakan Saat Ini</span>
                <span class="summary-val">{{ number_format($summary['stok_saat_ini_kg'], 1, ',', '.') }} kg</span>
            </td>
            <td>
                <span class="summary-label">Total Pembelian (Periode)</span>
                <span class="summary-val">{{ number_format($summary['total_beli_kg'], 1, ',', '.') }} kg</span><br>
                <span style="font-size:9px;color:#047857;">Rp {{ number_format($summary['total_biaya_beli'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Total Pemakaian (Periode)</span>
                <span class="summary-val">{{ number_format($summary['total_pakai_kg'], 1, ',', '.') }} kg</span>
            </td>
        </tr>
    </table>

    @if($activeTab === 'pemakaian' || $activeTab === 'semua')
        <div class="section-title">Catatan Pemakaian Pakan Harian</div>
        <table class="data">
            <thead>
                <tr>
                    <th width="5%" class="text-center">No</th>
                    <th width="14%">Tanggal</th>
                    <th width="10%">Hari</th>
                    <th width="12%" class="text-center">Umur (Mgg/Hr)</th>
                    <th width="12%" class="text-right">Populasi</th>
                    <th width="12%" class="text-right">Gr/Ekor</th>
                    <th width="15%" class="text-right">Total Pakan (kg)</th>
                    <th width="20%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usages as $idx => $u)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($u->tanggal)->format('d/m/Y') }}</td>
                        <td>{{ $u->hari ?: '-' }}</td>
                        <td class="text-center">{{ $u->umur_minggu ?? '-' }} / {{ $u->hari_ke ?? '-' }}</td>
                        <td class="text-right">{{ number_format((int) $u->populasi_ayam, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format((float) $u->gram_per_ekor, 1, ',', '.') }}</td>
                        <td class="text-right"><strong>{{ number_format((float) $u->total_kebutuhan_kg, 2, ',', '.') }}</strong></td>
                        <td>{{ $u->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="color:#64748b;padding:10px;">Tidak ada catatan pemakaian pakan pada periode ini.</td>
                    </tr>
                @endforelse
                <tr style="background:#f1f5f9;font-weight:bold;">
                    <td colspan="6" class="text-right">TOTAL PEMAKAIAN PAKAN:</td>
                    <td class="text-right">{{ number_format($summary['total_pakai_kg'], 2, ',', '.') }} kg</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif

    @if($activeTab === 'pembelian' || $activeTab === 'semua')
        <div class="section-title">Riwayat Pembelian Pakan</div>
        <table class="data">
            <thead>
                <tr>
                    <th width="5%" class="text-center">No</th>
                    <th width="13%">Tanggal</th>
                    <th width="22%">Nama / Jenis Pakan</th>
                    <th width="16%">Supplier</th>
                    <th width="12%" class="text-right">Jumlah (kg)</th>
                    <th width="14%" class="text-right">Harga/kg (Rp)</th>
                    <th width="18%" class="text-right">Total Biaya (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $idx => $p)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($p->tanggal)->format('d/m/Y') }}</td>
                        <td>{{ $p->nama_pakan }}</td>
                        <td>{{ $p->supplier ?: '-' }}</td>
                        <td class="text-right">{{ number_format((float) $p->jumlah_kg, 2, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format((float) $p->harga_per_kg, 0, ',', '.') }}</td>
                        <td class="text-right"><strong>Rp {{ number_format((float) $p->total_biaya, 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="color:#64748b;padding:10px;">Tidak ada riwayat pembelian pakan pada periode ini.</td>
                    </tr>
                @endforelse
                <tr style="background:#f1f5f9;font-weight:bold;">
                    <td colspan="4" class="text-right">TOTAL PEMBELIAN PAKAN:</td>
                    <td class="text-right">{{ number_format($summary['total_beli_kg'], 2, ',', '.') }} kg</td>
                    <td></td>
                    <td class="text-right">Rp {{ number_format($summary['total_biaya_beli'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endif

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
