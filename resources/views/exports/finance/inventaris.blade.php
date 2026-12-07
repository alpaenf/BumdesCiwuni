<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ isset($isExcel) ? 'Inventaris BUMDes' : 'Daftar Inventaris & Aset BUMDes' }}</title>
    @if(!isset($isExcel))
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color: #0f172a; line-height: 1.4; }
        .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 13px; color: #1e3a8a; text-transform: uppercase; }
        .header h2 { margin: 2px 0 0; font-size: 11px; color: #334155; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; font-size: 8.5px; }
        th { background: #1e3a8a; color: #fff; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row td { background: #eff6ff; font-weight: bold; }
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
        $jenisLabel = [
            'aset_tetap' => 'Aset Tetap (Aktiva)',
            'perlengkapan' => 'Perlengkapan (Non-Aset)',
            'persediaan' => 'Barang Persediaan',
        ];
    @endphp

    @if(isset($isExcel))
    <table>
        <tr><td colspan="10"></td></tr>
        <tr><th colspan="10" style="font-size:14pt;font-weight:bold;text-align:center;">INVENTARIS BUMDES DAMMAR WULAN CIWUNI</th></tr>
        <tr><th colspan="10" style="font-size:10pt;text-align:center;">Aset Tetap: {{ $fmt($summary['aset_tetap_nilai']) }} | Perlengkapan: {{ $fmt($summary['perlengkapan_nilai']) }} | Persediaan: {{ $fmt($summary['persediaan_nilai']) }}</th></tr>
        <tr><td colspan="10"></td></tr>
    </table>
    @else
    <div class="header">
        <h1>Inventaris &amp; Aset BUMDesa Dammar Wulan - Desa Ciwuni</h1>
        <h2>Register Aset Tetap, Perlengkapan, dan Barang Persediaan</h2>
        <p>Dicetak: {{ $printedAt ?? now()->translatedFormat('d M Y H:i') . ' WIB' }}</p>
    </div>
    @endif

    <table>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Kode</th>
                <th>Tanggal Beli</th>
                <th>Toko / Pemasok</th>
                <th>Uraian Barang</th>
                <th>Klasifikasi</th>
                <th class="text-right">Volume</th>
                <th class="text-right">Harga Satuan</th>
                <th class="text-right">Jumlah Nilai</th>
                <th>Kondisi &amp; Pengakuan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $idx => $item)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td>{{ $item['kode_inventaris'] }}</td>
                <td>{{ $item['tanggal_beli'] }}</td>
                <td>{{ $item['pemasok'] ?: '-' }}</td>
                <td>{{ $item['uraian'] }}</td>
                <td>{{ $jenisLabel[$item['jenis_inventaris']] ?? $item['jenis_inventaris'] }}</td>
                <td class="text-right">{{ $item['volume'] }}</td>
                <td class="text-right">{{ $fmt($item['harga_satuan']) }}</td>
                <td class="text-right">{{ $fmt($item['total_nilai']) }}</td>
                <td>{{ $item['kondisi'] }} ({{ $item['is_recognized_asset'] ? 'Diakui Aktiva Tetap' : 'Non-Aktiva Tetap' }})</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="text-center">Belum ada data inventaris yang tercatat.</td>
            </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="8" class="text-right">Total Nilai Aset Tetap (Aktiva Neraca)</td>
                <td class="text-right">{{ $fmt($summary['aset_tetap_nilai']) }}</td>
                <td>Perlengkapan: {{ $fmt($summary['perlengkapan_nilai']) }} | Persediaan: {{ $fmt($summary['persediaan_nilai']) }}</td>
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
