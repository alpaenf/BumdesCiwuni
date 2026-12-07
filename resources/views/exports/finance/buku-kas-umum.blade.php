<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ isset($isExcel) ? 'Buku Kas Umum' : 'Buku Kas Umum - ' . ($period['label'] ?? '') }}</title>
    @if(!isset($isExcel))
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color: #0f172a; line-height: 1.4; }
        .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 13px; color: #1e3a8a; text-transform: uppercase; }
        .header h2 { margin: 2px 0 0; font-size: 11px; color: #334155; text-transform: uppercase; }
        .header p { margin: 3px 0 0; font-size: 8.5px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; font-size: 8.5px; }
        th { background: #1e3a8a; color: #fff; text-transform: uppercase; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row td { background: #eff6ff; font-weight: bold; }
        .warn { border: 1px solid #fde68a; background: #fffbeb; padding: 6px 8px; color: #78350f; margin-bottom: 8px; font-size: 8px; }
        .sign-table td { border: none; text-align: center; padding-top: 18px; width: 50%; }
    </style>
    @endif
</head>
<body>
    @php
        $fmt = function ($val) {
            $num = (float) ($val ?? 0);
            return ($num < 0 ? '-Rp' : 'Rp') . number_format(abs($num), 0, ',', '.');
        };
    @endphp

    @if(isset($isExcel))
    <table>
        <tr><td colspan="8"></td></tr>
        <tr><th colspan="8" style="font-size:14pt;font-weight:bold;text-align:center;">BUMDesa Dammar Wulan - Desa Ciwuni</th></tr>
        <tr><th colspan="8" style="font-size:12pt;font-weight:bold;text-align:center;">LAPORAN BUKU KAS UMUM</th></tr>
        <tr><th colspan="8" style="font-size:10pt;text-align:center;">Periode: {{ $period['label'] ?? '-' }} | Status: {{ $summary['report_status_label'] ?? '-' }}</th></tr>
        <tr><td colspan="8"></td></tr>
    </table>
    @else
    <div class="header">
        <h1>BUMDesa Dammar Wulan - Desa Ciwuni</h1>
        <h2>Laporan Buku Kas Umum (BKU)</h2>
        <p>Kec. Kesugihan Kidul, Kab. Cilacap | Periode: {{ $period['label'] ?? '-' }} | Status: {{ $summary['report_status_label'] ?? '-' }} | Dicetak: {{ $printedAt ?? now()->translatedFormat('d M Y H:i') . ' WIB' }}</p>
    </div>
    @endif

    @if(($summary['unverified_count'] ?? 0) > 0 || ($summary['prior_unverified_count'] ?? 0) > 0)
    <div class="warn">
        Peringatan: Terdapat {{ $summary['unverified_count'] ?? 0 }} transaksi periode ini dan {{ $summary['prior_unverified_count'] ?? 0 }} transaksi periode sebelumnya yang berstatus "Tercatat" (belum diverifikasi). Gunakan filter Hanya Diverifikasi untuk laporan final resmi.
    </div>
    @endif

    <table>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Tanggal</th>
                <th>No. Transaksi</th>
                <th>Kategori</th>
                <th class="text-right">Pemasukan</th>
                <th class="text-right">Pengeluaran</th>
                <th class="text-right">Saldo Berjalan</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr class="total-row">
                <td class="text-center">0</td>
                <td>{{ $period['start_date'] ?? '' }}</td>
                <td>-</td>
                <td>Saldo Awal Periode</td>
                <td class="text-right">-</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ $fmt($summary['saldo_awal']) }}</td>
                <td>Saldo awal kas/bank (tidak dihitung sebagai pendapatan berjalan)</td>
            </tr>
            @foreach($rows as $row)
            <tr>
                <td class="text-center">{{ $row['no'] }}</td>
                <td>{{ $row['tanggal'] }}</td>
                <td>{{ $row['nomor_transaksi'] }}</td>
                <td>{{ $row['kategori'] }}</td>
                <td class="text-right">{{ $row['pemasukan'] > 0 ? $fmt($row['pemasukan']) : '-' }}</td>
                <td class="text-right">{{ $row['pengeluaran'] > 0 ? $fmt($row['pengeluaran']) : '-' }}</td>
                <td class="text-right">{{ $fmt($row['saldo_berjalan']) }}</td>
                <td>{{ $row['keterangan'] }} ({{ $row['status'] }})</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="text-right">Jumlah Transaksi Periode</td>
                <td class="text-right">{{ $fmt($summary['total_pemasukan']) }}</td>
                <td class="text-right">{{ $fmt($summary['total_pengeluaran']) }}</td>
                <td class="text-right">{{ $fmt($summary['saldo_akhir']) }}</td>
                <td>Saldo Akhir = Saldo Awal + Pemasukan - Pengeluaran</td>
            </tr>
        </tbody>
    </table>

    @if(!isset($isExcel))
    <table class="sign-table">
        <tr>
            <td>Dibuat Oleh,<br>Bendahara BUMDes<br><br><br><br><strong><u>DWI GUNAWAN</u></strong></td>
            <td>Disetujui Oleh,<br>Direktur BUMDes<br><br><br><br><strong><u>P. YULIANTORO, S.E.</u></strong></td>
        </tr>
    </table>
    @endif
</body>
</html>
