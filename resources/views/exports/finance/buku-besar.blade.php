<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ isset($isExcel) ? 'Buku Besar' : 'Buku Besar - ' . ($period['label'] ?? '') }}</title>
    @if(!isset($isExcel))
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color: #0f172a; line-height: 1.4; }
        .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 13px; color: #1e3a8a; text-transform: uppercase; }
        .header h2 { margin: 2px 0 0; font-size: 11px; color: #334155; text-transform: uppercase; }
        .acc-title { font-size: 9.5px; font-weight: bold; color: #1e3a8a; margin: 10px 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; font-size: 8px; }
        th { background: #1e3a8a; color: #fff; text-align: left; }
        .text-right { text-align: right; }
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
        <tr><td colspan="6"></td></tr>
        <tr><th colspan="6" style="font-size:14pt;font-weight:bold;text-align:center;">BUMDesa Dammar Wulan - Laporan Buku Besar</th></tr>
        <tr><th colspan="6" style="font-size:10pt;text-align:center;">Periode: {{ $period['label'] ?? '-' }} | Status: {{ $summary['report_status_label'] ?? '-' }}</th></tr>
        <tr><td colspan="6"></td></tr>
    </table>
    @else
    <div class="header">
        <h1>BUMDesa Dammar Wulan - Desa Ciwuni</h1>
        <h2>Laporan Buku Besar per Akun</h2>
        <p>Periode: {{ $period['label'] ?? '-' }} | Status: {{ $summary['report_status_label'] ?? '-' }} | Dicetak: {{ $printedAt ?? now()->translatedFormat('d M Y H:i') . ' WIB' }}</p>
    </div>
    @endif

    @if(($summary['unverified_count'] ?? 0) > 0)
    <div class="warn">
        Peringatan: Terdapat {{ $summary['unverified_count'] }} transaksi berstatus "Tercatat" (belum diverifikasi) pada Buku Besar ini.
    </div>
    @endif

    @foreach($accounts as $acc)
        <div class="acc-title">{{ $acc['kode_akun'] }} - {{ $acc['nama_akun'] }} (Normal: {{ strtoupper($acc['normal_saldo']) }})</div>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>No. Transaksi</th>
                    <th>Keterangan</th>
                    <th class="text-right">Debit</th>
                    <th class="text-right">Kredit</th>
                    <th class="text-right">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr class="total-row">
                    <td>{{ $period['start_date'] ?? '' }}</td>
                    <td>-</td>
                    <td>Saldo Awal Akun</td>
                    <td class="text-right">-</td>
                    <td class="text-right">-</td>
                    <td class="text-right">{{ $fmt($acc['saldo_awal']) }}</td>
                </tr>
                @foreach($acc['entries'] as $line)
                <tr>
                    <td>{{ $line['tanggal'] }}</td>
                    <td>{{ $line['nomor_transaksi'] }}</td>
                    <td>{{ $line['keterangan'] }}{{ ($line['status'] ?? '') === 'tercatat' ? ' [Belum Diverifikasi]' : '' }}</td>
                    <td class="text-right">{{ $line['debit'] > 0 ? $fmt($line['debit']) : '-' }}</td>
                    <td class="text-right">{{ $line['kredit'] > 0 ? $fmt($line['kredit']) : '-' }}</td>
                    <td class="text-right">{{ $fmt($line['saldo']) }}</td>
                </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" class="text-right">Total Mutasi &amp; Saldo Akhir Akun</td>
                    <td class="text-right">{{ $fmt($acc['total_debit']) }}</td>
                    <td class="text-right">{{ $fmt($acc['total_kredit']) }}</td>
                    <td class="text-right">{{ $fmt($acc['saldo_akhir']) }}</td>
                </tr>
            </tbody>
        </table>
    @endforeach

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
