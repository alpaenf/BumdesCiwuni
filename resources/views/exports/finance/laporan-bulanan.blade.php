<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ isset($isExcel) ? 'Laporan Bulanan' : 'Laporan Keuangan Bulanan - ' . ($period['label'] ?? '') }}</title>
    @if(!isset($isExcel))
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color: #0f172a; line-height: 1.4; }
        .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 13px; color: #1e3a8a; text-transform: uppercase; }
        .header h2 { margin: 2px 0 0; font-size: 11px; color: #334155; text-transform: uppercase; }
        .sec { font-size: 10px; font-weight: bold; color: #1e3a8a; margin: 12px 0 5px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; font-size: 8.5px; }
        th { background: #1e3a8a; color: #fff; text-align: left; }
        .text-right { text-align: right; }
        .total-row td { background: #eff6ff; font-weight: bold; }
        .warn { border: 1px solid #fde68a; background: #fffbeb; padding: 6px 8px; color: #78350f; margin-bottom: 8px; font-size: 8px; }
        .sign-table td { border: none; text-align: center; padding-top: 20px; width: 50%; }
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
        <tr><td colspan="2"></td></tr>
        <tr><th colspan="2" style="font-size:14pt;font-weight:bold;text-align:center;">BUMDesa Dammar Wulan - Desa Ciwuni</th></tr>
        <tr><th colspan="2" style="font-size:12pt;font-weight:bold;text-align:center;">LAPORAN KEUANGAN BULANAN</th></tr>
        <tr><th colspan="2" style="font-size:10pt;text-align:center;">Periode: {{ $period['label'] ?? '-' }} | Status: {{ $reportStatusLabel ?? '-' }}</th></tr>
        <tr><td colspan="2"></td></tr>
    </table>
    @else
    <div class="header">
        <h1>BUMDesa Dammar Wulan - Desa Ciwuni</h1>
        <h2>Laporan Keuangan Bulanan (Laba Rugi, Arus Kas &amp; Rekapitulasi)</h2>
        <p>Kec. Kesugihan Kidul, Kab. Cilacap | Periode: {{ $period['label'] ?? '-' }} | Status: {{ $reportStatusLabel ?? '-' }} | Dicetak: {{ $printedAt }}</p>
    </div>
    @endif

    @if(($unverifiedCount ?? 0) > 0 || ($priorUnverifiedCount ?? 0) > 0)
    <div class="warn">
        Peringatan: Terdapat {{ $unverifiedCount ?? 0 }} transaksi periode ini dan {{ $priorUnverifiedCount ?? 0 }} transaksi periode sebelumnya berstatus "Tercatat" (belum diverifikasi). Untuk laporan final resmi, aktifkan filter Hanya Transaksi Diverifikasi.
    </div>
    @endif
    @if(!empty($labaRugi['pad_negative_warning']))
    <div class="warn">
        Peringatan Verifikasi PAD: {{ $labaRugi['pad_dasar_label'] }} bernilai negatif ({{ $fmt($labaRugi['pad_dasar_nominal']) }}), sehingga Alokasi PAD dihitung negatif ({{ $fmt($labaRugi['alokasi_pad']) }}) karena batas minimum nol dinonaktifkan.
    </div>
    @elseif(!empty($labaRugi['pad_floored_to_zero']))
    <div class="warn">
        Info Kebijakan PAD: {{ $labaRugi['pad_dasar_label'] }} bernilai negatif ({{ $fmt($labaRugi['pad_dasar_nominal']) }}), sehingga Alokasi PAD ditetapkan Rp0 karena batas minimum nol aktif.
    </div>
    @endif

    <div class="sec">1. Laporan Laba Rugi ({{ $period['label'] }})</div>
    <table>
        <thead>
            <tr>
                <th>Uraian / Akun</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr><td><strong>A. Pendapatan Usaha</strong></td><td></td></tr>
            @forelse($labaRugi['pendapatan_items'] as $item)
            <tr><td>{{ $item['kode_akun'] }} - {{ $item['nama_akun'] }}</td><td class="text-right">{{ $fmt($item['total']) }}</td></tr>
            @empty
            <tr><td>Belum ada pendapatan usaha tercatat</td><td class="text-right">Rp0</td></tr>
            @endforelse
            <tr class="total-row"><td>Total Pendapatan Usaha</td><td class="text-right">{{ $fmt($labaRugi['total_pendapatan_usaha']) }}</td></tr>

            <tr><td><strong>B. Pengeluaran / Beban Usaha</strong></td><td></td></tr>
            <tr><td>1. Biaya Operasional</td><td class="text-right">{{ $fmt($labaRugi['total_operasional']) }}</td></tr>
            <tr><td>2. Perlengkapan (ATK &amp; Kebersihan)</td><td class="text-right">{{ $fmt($labaRugi['total_perlengkapan']) }}</td></tr>
            <tr><td>3. Peralatan (Beban Non-Aset)</td><td class="text-right">{{ $fmt($labaRugi['total_peralatan']) }}</td></tr>
            <tr class="total-row"><td>Total Pengeluaran Usaha</td><td class="text-right">{{ $fmt($labaRugi['total_pengeluaran_usaha']) }}</td></tr>

            <tr class="total-row"><td>C. Laba Kotor Usaha (A - B)</td><td class="text-right">{{ $fmt($labaRugi['laba_kotor']) }}</td></tr>
            <tr><td>D. Pendapatan Lain-lain (Non-Operasional)</td><td class="text-right">{{ $fmt($labaRugi['total_pendapatan_lain']) }}</td></tr>
            <tr><td>E. Beban Pajak &amp; Administrasi Bank</td><td class="text-right">{{ $fmt($labaRugi['total_pajak_admin']) }}</td></tr>
            <tr class="total-row"><td>F. Laba Bersih Sebelum PAD (C + D - E)</td><td class="text-right">{{ $fmt($labaRugi['laba_bersih_sebelum_pad']) }}</td></tr>
            <tr><td>G. Alokasi PAD Desa ({{ $labaRugi['pad_audit']['formula_text'] ?? ($labaRugi['pad_persentase'] . '% dari ' . $labaRugi['pad_dasar_label']) }})</td><td class="text-right">{{ $fmt($labaRugi['alokasi_pad']) }}</td></tr>
            <tr class="total-row"><td>H. Laba Bersih / Ditahan Setelah PAD (F - G)</td><td class="text-right">{{ $fmt($labaRugi['laba_bersih_ditahan']) }}</td></tr>
            <tr><td>Referensi Penyetoran PAD Kas Aktual</td><td class="text-right">{{ $fmt($labaRugi['pad_disetorkan_aktual']) }}</td></tr>
            <tr><td>Selisih PAD Terhitung vs Disetor Aktual</td><td class="text-right">{{ $fmt($labaRugi['selisih_pad_belum_disetor']) }}</td></tr>
        </tbody>
    </table>

    <div class="sec">2. Laporan Arus Kas ({{ $period['label'] }})</div>
    <table>
        <thead>
            <tr>
                <th>Uraian Arus Kas Aktual</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr><td><strong>I. Saldo Awal Kas &amp; Bank</strong></td><td class="text-right"><strong>{{ $fmt($arusKas['saldo_awal_total']) }}</strong></td></tr>
            <tr><td>- Kas Tunai</td><td class="text-right">{{ $fmt($arusKas['saldo_awal_kas_tunai']) }}</td></tr>
            <tr><td>- Rekening Bank</td><td class="text-right">{{ $fmt($arusKas['saldo_awal_bank']) }}</td></tr>

            <tr><td><strong>II. Aktivitas Kas Masuk</strong></td><td></td></tr>
            @foreach($arusKas['aktivitas_pendapatan_unit'] as $u)
            <tr><td>- {{ $u['label'] }}</td><td class="text-right">{{ $fmt($u['total']) }}</td></tr>
            @endforeach
            @if(($arusKas['penerimaan_pendapatan_lain'] ?? 0) > 0)
            <tr><td>- Pendapatan Lain-lain (Non-Operasional)</td><td class="text-right">{{ $fmt($arusKas['penerimaan_pendapatan_lain']) }}</td></tr>
            @endif
            @if($arusKas['penerimaan_titipan'] > 0)
            <tr><td>- Deposit / Penerimaan Titipan (Non-Laba)</td><td class="text-right">{{ $fmt($arusKas['penerimaan_titipan']) }}</td></tr>
            @endif
            @if($arusKas['penyertaan_modal'] > 0)
            <tr><td>- Investasi / Penyertaan Modal (Ekuitas)</td><td class="text-right">{{ $fmt($arusKas['penyertaan_modal']) }}</td></tr>
            @endif
            <tr class="total-row"><td>Jumlah Aktivitas Kas Masuk</td><td class="text-right">{{ $fmt($arusKas['total_kas_masuk']) }}</td></tr>

            <tr><td><strong>III. Aktivitas Kas Keluar</strong></td><td></td></tr>
            <tr><td>- Operasional Usaha</td><td class="text-right">{{ $fmt($arusKas['pengeluaran_operasional']) }}</td></tr>
            <tr><td>- Perlengkapan</td><td class="text-right">{{ $fmt($arusKas['pengeluaran_perlengkapan']) }}</td></tr>
            <tr><td>- Peralatan Non-Aset</td><td class="text-right">{{ $fmt($arusKas['pengeluaran_peralatan']) }}</td></tr>
            <tr><td>- Beban Pajak &amp; Administrasi Bank</td><td class="text-right">{{ $fmt($arusKas['pengeluaran_pajak_admin'] ?? 0) }}</td></tr>
            <tr><td>- Pembelian Aset Tetap / Inventaris</td><td class="text-right">{{ $fmt($arusKas['pembelian_aset_tetap']) }}</td></tr>
            <tr><td>- Pembayaran Utang Usaha/Bank</td><td class="text-right">{{ $fmt($arusKas['pembayaran_utang']) }}</td></tr>
            <tr><td>- Penyetoran Kas PAD Desa Aktual</td><td class="text-right">{{ $fmt($arusKas['penyetoran_pad_aktual']) }}</td></tr>
            <tr class="total-row"><td>Jumlah Aktivitas Kas Keluar</td><td class="text-right">{{ $fmt($arusKas['total_kas_keluar']) }}</td></tr>

            <tr class="total-row"><td>IV. Hasil Usaha Kas Bersih</td><td class="text-right">{{ $fmt($arusKas['hasil_usaha_kas_bersih']) }}</td></tr>
            <tr><td>V. Alokasi PAD Desa ({{ $labaRugi['pad_persentase'] }}% - Kebijakan Aktif)</td><td class="text-right">{{ $fmt($arusKas['alokasi_pad_referensi']) }}</td></tr>
            <tr><td>VI. Laba Ditahan Referensi Setelah PAD</td><td class="text-right">{{ $fmt($arusKas['laba_ditahan_referensi']) }}</td></tr>
            <tr class="total-row"><td>VII. Saldo Akhir Kas Aktual (Sesuai BKU)</td><td class="text-right">{{ $fmt($arusKas['saldo_akhir_kas']) }}</td></tr>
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
