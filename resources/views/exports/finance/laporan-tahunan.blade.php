<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ isset($isExcel) ? 'Laporan Tahunan' : 'Laporan Keuangan Tahunan - ' . $tahun }}</title>
    @if(!isset($isExcel))
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5px; color: #0f172a; line-height: 1.35; }
        .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 10px; }
        .header h1 { margin: 0; font-size: 13px; color: #1e3a8a; text-transform: uppercase; }
        .header h2 { margin: 2px 0 0; font-size: 10.5px; color: #334155; text-transform: uppercase; }
        .header p { margin: 2px 0 0; font-size: 8px; color: #475569; }
        .sec { font-size: 9.5px; font-weight: bold; color: #1e3a8a; margin: 10px 0 4px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 3px 4px; font-size: 7.5px; }
        th { background: #1e3a8a; color: #fff; text-align: left; }
        .text-right { text-align: right; }
        .total-row td { background: #eff6ff; font-weight: bold; }
        .warn { border: 1px solid #fde68a; background: #fffbeb; padding: 5px 8px; color: #78350f; margin-bottom: 6px; font-size: 8px; }
        .crit { border: 1px solid #fecaca; background: #fef2f2; padding: 5px 8px; color: #991b1b; margin-bottom: 6px; font-size: 8px; }
        .page-break { page-break-before: always; }
        .sign-table td { border: none; text-align: center; padding-top: 16px; width: 50%; font-size: 8.5px; }
    </style>
    @endif
</head>
<body>
    @php
        $fmt = function ($val) {
            $num = (float) ($val ?? 0);
            return ($num < 0 ? '-Rp' : 'Rp') . number_format(abs($num), 0, ',', '.');
        };
        $months = $rekapKas['months'];
        $tot = $rekapKas['totals'];
    @endphp

    @if(isset($isExcel))
    <table>
        <tr><td colspan="14"></td></tr>
        <tr><th colspan="14" style="font-size:14pt;font-weight:bold;text-align:center;">BUMDesa Dammar Wulan - Desa Ciwuni</th></tr>
        <tr><th colspan="14" style="font-size:12pt;font-weight:bold;text-align:center;">LAPORAN KEUANGAN TAHUNAN PERIODE {{ $tahun }}</th></tr>
        <tr><th colspan="14" style="font-size:10pt;text-align:center;">Status: {{ $reportStatusLabel }} | Dicetak: {{ $printedAt }}</th></tr>
        <tr><td colspan="14"></td></tr>
    </table>
    @else
    <div class="header">
        <h1>BUMDesa Dammar Wulan - Desa Ciwuni</h1>
        <h2>Laporan Keuangan Tahunan Terpadu (Rekap Kas, Laba Rugi, Arus Kas, Perubahan Ekuitas &amp; Neraca)</h2>
        <p>Kec. Kesugihan Kidul, Kab. Cilacap | Tahun Buku: {{ $tahun }} | Status: {{ $reportStatusLabel }} | Dicetak: {{ $printedAt }}</p>
    </div>
    @endif

    @foreach($findings as $f)
        <div class="{{ $f['tingkat'] === 'kritis' ? 'crit' : 'warn' }}">
            <strong>{{ $f['judul'] }}:</strong> {{ $f['pesan'] }}
        </div>
    @endforeach

    <div class="sec">1. Rekapitulasi Kas &amp; Laba Rugi Bulanan (Januari - Desember {{ $tahun }})</div>
    <table>
        <thead>
            <tr>
                <th>Uraian</th>
                @foreach($months as $m)
                <th class="text-right">{{ substr($m['bulan_nama'], 0, 3) }}</th>
                @endforeach
                <th class="text-right">Total / Akhir</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>I. Sisa Saldo Awal Kas</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['saldo_awal']) }}</td>@endforeach
                <td class="text-right"><strong>{{ $fmt($tot['saldo_awal']) }}</strong></td>
            </tr>
            <tr>
                <td>II.1 Pendapatan Simpan Pinjam</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['unit_simpan_pinjam']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['unit_simpan_pinjam']) }}</td>
            </tr>
            <tr>
                <td>II.2 Pendapatan WiFi / Internet</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['unit_wifi']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['unit_wifi']) }}</td>
            </tr>
            <tr>
                <td>II.3 Pendapatan Ketahanan Pangan</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['unit_ketahanan_pangan']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['unit_ketahanan_pangan']) }}</td>
            </tr>
            <tr>
                <td>II.4 Pendapatan Perdagangan Besar</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['unit_perdagangan_besar']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['unit_perdagangan_besar']) }}</td>
            </tr>
            <tr>
                <td>II.5 Pendapatan Unit Lainnya &amp; Umum</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['unit_lainnya']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['unit_lainnya']) }}</td>
            </tr>
            <tr class="total-row">
                <td>Total Pendapatan Usaha</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['total_pendapatan_usaha']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['total_pendapatan_usaha']) }}</td>
            </tr>
            <tr>
                <td>III.1 Biaya Operasional Usaha</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['pengeluaran_operasional']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['pengeluaran_operasional']) }}</td>
            </tr>
            <tr>
                <td>III.2 Perlengkapan</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['pengeluaran_perlengkapan']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['pengeluaran_perlengkapan']) }}</td>
            </tr>
            <tr>
                <td>III.3 Peralatan (Non-Aset)</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['pengeluaran_peralatan']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['pengeluaran_peralatan']) }}</td>
            </tr>
            <tr class="total-row">
                <td>Total Pengeluaran Usaha</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['total_pengeluaran_usaha']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['total_pengeluaran_usaha']) }}</td>
            </tr>
            <tr class="total-row">
                <td>IV. Laba Kotor Usaha</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['laba_kotor']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['laba_kotor']) }}</td>
            </tr>
            <tr>
                <td>Pos Lain-lain Neto (+Pend. Lain -Pajak)</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['pendapatan_lain'] - $m['pengeluaran_pajak_admin']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['pendapatan_lain'] - $tot['pengeluaran_pajak_admin']) }}</td>
            </tr>
            <tr>
                <td>V. Alokasi PAD Desa (Kebijakan Aktif)</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['alokasi_pad']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['alokasi_pad']) }}</td>
            </tr>
            <tr class="total-row">
                <td>VI. Laba Bersih Ditahan Setelah PAD</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['laba_bersih_ditahan']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['laba_bersih_ditahan']) }}</td>
            </tr>
            <tr class="total-row">
                <td>VII. Saldo Akhir Kas Bulan</td>
                @foreach($months as $m)<td class="text-right">{{ $fmt($m['saldo_akhir_kas']) }}</td>@endforeach
                <td class="text-right">{{ $fmt($tot['saldo_akhir_kas']) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="page-break"></div>

    <div class="sec">2. Laporan Laba Rugi &amp; Arus Kas Tahunan ({{ $tahun }})</div>
    <table>
        <thead>
            <tr>
                <th>Uraian Laba Rugi Tahunan</th>
                <th class="text-right">Nominal</th>
                <th>Uraian Arus Kas Tahunan</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total Pendapatan Usaha</td>
                <td class="text-right">{{ $fmt($labaRugiTahunan['total_pendapatan_usaha']) }}</td>
                <td>Saldo Awal Kas 1 Januari {{ $tahun }}</td>
                <td class="text-right">{{ $fmt($arusKasTahunan['saldo_awal_kas']) }}</td>
            </tr>
            <tr>
                <td>Total Pengeluaran Usaha (Ops + Perlengkapan + Peralatan)</td>
                <td class="text-right">{{ $fmt($labaRugiTahunan['total_pengeluaran_usaha']) }}</td>
                <td>Kas Masuk Usaha &amp; Non-Operasional</td>
                <td class="text-right">{{ $fmt($arusKasTahunan['total_kas_masuk'] - $arusKasTahunan['penerimaan_titipan'] - $arusKasTahunan['penyertaan_modal']) }}</td>
            </tr>
            <tr>
                <td>Laba Kotor Usaha</td>
                <td class="text-right"><strong>{{ $fmt($labaRugiTahunan['laba_kotor']) }}</strong></td>
                <td>Titipan ({{ $fmt($arusKasTahunan['penerimaan_titipan']) }}) &amp; Modal ({{ $fmt($arusKasTahunan['penyertaan_modal']) }})</td>
                <td class="text-right">{{ $fmt($arusKasTahunan['penerimaan_titipan'] + $arusKasTahunan['penyertaan_modal']) }}</td>
            </tr>
            <tr>
                <td>Pendapatan Lain ({{ $fmt($labaRugiTahunan['total_pendapatan_lain']) }}) - Pajak/Admin ({{ $fmt($labaRugiTahunan['total_pajak_admin']) }})</td>
                <td class="text-right">{{ $fmt($labaRugiTahunan['total_pendapatan_lain'] - $labaRugiTahunan['total_pajak_admin']) }}</td>
                <td>Kas Keluar Usaha, Pajak, Aset Tetap, Utang &amp; PAD Disetor</td>
                <td class="text-right">{{ $fmt($arusKasTahunan['total_kas_keluar']) }}</td>
            </tr>
            <tr>
                <td>Alokasi PAD Desa (Kebijakan Aktif)</td>
                <td class="text-right">{{ $fmt($labaRugiTahunan['alokasi_pad']) }}</td>
                <td>Pembelian Aset Tetap ({{ $fmt($arusKasTahunan['pembelian_aset_tetap']) }}) | Utang ({{ $fmt($arusKasTahunan['pembayaran_utang']) }})</td>
                <td class="text-right">{{ $fmt($arusKasTahunan['penyetoran_pad_aktual']) }} (PAD Disetor)</td>
            </tr>
            <tr class="total-row">
                <td>Laba Bersih Ditahan Setelah PAD</td>
                <td class="text-right">{{ $fmt($labaRugiTahunan['laba_bersih_ditahan']) }}</td>
                <td>Saldo Akhir Kas 31 Desember {{ $tahun }}</td>
                <td class="text-right">{{ $fmt($arusKasTahunan['saldo_akhir_kas']) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="sec">3. Laporan Perubahan Ekuitas (Tahun {{ $tahun }})</div>
    <table>
        <thead>
            <tr>
                <th>Komponen Ekuitas</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Modal Disetor Awal Periode (Desa &amp; Pihak Ketiga)</td><td class="text-right">{{ $fmt($perubahanEkuitas['modal_disetor_awal']) }}</td></tr>
            <tr><td>Surplus / Defisit Ditahan Awal Periode</td><td class="text-right">{{ $fmt($perubahanEkuitas['surplus_ditahan_awal']) }}</td></tr>
            <tr class="total-row"><td>Ekuitas Awal Periode (1 Januari {{ $tahun }})</td><td class="text-right">{{ $fmt($perubahanEkuitas['ekuitas_awal_total']) }}</td></tr>
            <tr><td>(+) Tambahan Penyertaan Modal Tahun Berjalan</td><td class="text-right">{{ $fmt($perubahanEkuitas['tambahan_modal']) }}</td></tr>
            <tr><td>(+) Laba / Rugi Bersih Sebelum PAD</td><td class="text-right">{{ $fmt($perubahanEkuitas['laba_rugi_sebelum_pad']) }}</td></tr>
            <tr><td>(-) Alokasi PAD Desa (PAD Disetor Aktual: {{ $fmt($perubahanEkuitas['pad_disetorkan_aktual']) }})</td><td class="text-right">{{ $fmt(-$perubahanEkuitas['alokasi_pad_desa']) }}</td></tr>
            <tr><td>(+/-) Perubahan Ekuitas Lainnya (Mutasi Ditahan/Penyesuaian)</td><td class="text-right">{{ $fmt($perubahanEkuitas['perubahan_ekuitas_lainnya']) }}</td></tr>
            <tr class="total-row"><td>Ekuitas Akhir Periode (31 Desember {{ $tahun }})</td><td class="text-right">{{ $fmt($perubahanEkuitas['ekuitas_akhir_total']) }}</td></tr>
        </tbody>
    </table>

    <div class="sec">4. Laporan Neraca per 31 Desember {{ $tahun }} ({{ $neraca['is_seimbang'] ? 'SEIMBANG' : 'TIDAK SEIMBANG - PERLU VERIFIKASI' }})</div>
    <table>
        <thead>
            <tr>
                <th>AKTIVA</th>
                <th class="text-right">Nominal</th>
                <th>KEWAJIBAN &amp; EKUITAS (PASIVA)</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @php
                $aktivaRows = [];
                foreach ($neraca['aktiva_groups'] as $grp) {
                    $aktivaRows[] = [$grp['label'], $grp['total'], true];
                    foreach ($grp['items'] as $item) {
                        $aktivaRows[] = ['  ' . $item['kode_akun'] . ' - ' . $item['nama_akun'], $item['nominal'], false];
                    }
                }
                $pasivaRows = [];
                $pasivaRows[] = ['2. KEWAJIBAN / HUTANG', $neraca['total_kewajiban'], true];
                foreach ($neraca['kewajiban_items'] as $k) {
                    $pasivaRows[] = ['  ' . $k['kode_akun'] . ' - ' . $k['nama_akun'], $k['nominal'], false];
                }
                $pasivaRows[] = ['  Kewajiban Alokasi PAD Belum Disetor', $neraca['kewajiban_pad_belum_disetor'], false];
                $pasivaRows[] = ['3. EKUITAS / MODAL', $neraca['ekuitas']['total_ekuitas'], true];
                $pasivaRows[] = ['  Modal Disetor Akhir (Desa & Hibah)', $neraca['ekuitas']['modal_disetor_akhir'], false];
                $pasivaRows[] = ['  Surplus / Defisit Ditahan & Penyesuaian', $neraca['ekuitas']['surplus_ditahan_dan_lainnya'], false];
                $pasivaRows[] = ['  Surplus / Defisit Tahun Berjalan Setelah PAD', $neraca['ekuitas']['surplus_defisit_tahun_berjalan'], false];
                $maxRows = max(count($aktivaRows), count($pasivaRows));
            @endphp
            @for($i = 0; $i < $maxRows; $i++)
            <tr>
                <td>{!! isset($aktivaRows[$i]) ? ($aktivaRows[$i][2] ? '<strong>' . e($aktivaRows[$i][0]) . '</strong>' : e($aktivaRows[$i][0])) : '' !!}</td>
                <td class="text-right">{{ isset($aktivaRows[$i]) ? $fmt($aktivaRows[$i][1]) : '' }}</td>
                <td>{!! isset($pasivaRows[$i]) ? ($pasivaRows[$i][2] ? '<strong>' . e($pasivaRows[$i][0]) . '</strong>' : e($pasivaRows[$i][0])) : '' !!}</td>
                <td class="text-right">{{ isset($pasivaRows[$i]) ? $fmt($pasivaRows[$i][1]) : '' }}</td>
            </tr>
            @endfor
            <tr class="total-row">
                <td>TOTAL AKTIVA</td>
                <td class="text-right">{{ $fmt($neraca['total_aktiva']) }}</td>
                <td>TOTAL KEWAJIBAN &amp; EKUITAS (PASIVA)</td>
                <td class="text-right">{{ $fmt($neraca['total_pasiva']) }}</td>
            </tr>
            @if(!$neraca['is_seimbang'])
            <tr class="crit">
                <td colspan="2"><strong>SELISIH NERACA (Aktiva - Pasiva)</strong></td>
                <td colspan="2" class="text-right"><strong>{{ $fmt($neraca['selisih_neraca']) }} (Tidak dikoreksi otomatis)</strong></td>
            </tr>
            @endif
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
