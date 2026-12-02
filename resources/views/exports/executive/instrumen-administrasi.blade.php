<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Instrumen Monitoring Administrasi BUMDes - {{ $period->periode_monitoring }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm 14mm 14mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #0f172a;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 13px;
            color: #1e3a8a;
            text-transform: uppercase;
        }
        .header h2 {
            margin: 3px 0 0 0;
            font-size: 11px;
            color: #1e293b;
            text-transform: uppercase;
        }
        .header p {
            margin: 3px 0 0 0;
            font-size: 8px;
            color: #475569;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 12px 0 5px 0;
            text-transform: uppercase;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.meta-table td {
            padding: 3px 5px;
            border: 1px solid #e2e8f0;
            font-size: 8.5px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            font-size: 8px;
            vertical-align: top;
        }
        table.data-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            text-align: left;
            font-size: 8px;
        }
        .text-center { text-align: center; }
        .badge-ok { color: #047857; font-weight: bold; }
        .badge-warn { color: #b45309; font-weight: bold; }
        .badge-none { color: #be123c; font-weight: bold; }
        .box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 8px;
            margin-bottom: 8px;
            font-size: 8.5px;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5px;
            padding: 6px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Instrumen Monitoring Administrasi BUMDes</h1>
        <h2>Kecamatan {{ $period->kecamatan }}, Kabupaten {{ $period->kabupaten }}</h2>
        <p>{{ $period->nama_bumdes }} (Desa {{ $period->desa }}) | Dicetak: {{ $printedAt }}</p>
    </div>

    <div class="section-title">A. Identitas BUMDes &amp; Pemeriksaan</div>
    <table class="meta-table">
        <tr>
            <td style="width:24%;"><strong>Nama BUMDes</strong></td>
            <td style="width:26%;">{{ $period->nama_bumdes }}</td>
            <td style="width:24%;"><strong>Periode Monitoring</strong></td>
            <td style="width:26%;">{{ $period->periode_monitoring }}</td>
        </tr>
        <tr>
            <td><strong>Desa / Kecamatan</strong></td>
            <td>Desa {{ $period->desa }}, Kec. {{ $period->kecamatan }}</td>
            <td><strong>Tanggal Monitoring</strong></td>
            <td>{{ optional($period->tanggal_monitoring)->format('d/m/Y') ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Kabupaten</strong></td>
            <td>{{ $period->kabupaten }}</td>
            <td><strong>Petugas Monitoring</strong></td>
            <td>{{ $period->petugas_monitoring ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Ketua / Direktur</strong></td>
            <td>{{ $period->ketua_direktur ?: '-' }}</td>
            <td><strong>Sekretaris / Bendahara</strong></td>
            <td>{{ $period->sekretaris ?: '-' }} / {{ $period->bendahara ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Penasehat / Pengawas</strong></td>
            <td>{{ $period->penasehat ?: '-' }} / {{ $period->pengawas ?: '-' }}</td>
            <td><strong>Kelengkapan Dokumen</strong></td>
            <td><strong>{{ $stats['lengkap'] }}/{{ $stats['total_items'] }} ({{ $stats['persentase_kelengkapan'] }}%)</strong></td>
        </tr>
    </table>

    @foreach($aspekLabels as $aspekKey => $aspekTitle)
        @php $items = $period->items->where('aspek', $aspekKey)->values(); @endphp
        <div class="section-title">{{ $aspekTitle }}</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:6%;" class="text-center">No</th>
                    <th style="width:20%;">Kelompok</th>
                    <th style="width:36%;">Komponen Instrumen</th>
                    <th style="width:10%;" class="text-center">Ada/Tidak</th>
                    <th style="width:14%;">Status</th>
                    <th style="width:14%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $i => $item)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $item->kelompok ?: '-' }}</td>
                    <td>{{ $item->nama_komponen }}</td>
                    <td class="text-center">{{ $item->keberadaan ? 'Ada' : 'Tidak' }}</td>
                    <td>
                        @if($item->status_kelengkapan === 'Lengkap')
                            <span class="badge-ok">Lengkap</span>
                        @elseif($item->status_kelengkapan === 'Belum Ada')
                            <span class="badge-none">Belum Ada</span>
                        @else
                            <span class="badge-warn">{{ $item->status_kelengkapan }}</span>
                        @endif
                    </td>
                    <td>{{ $item->keterangan ?: '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <div class="section-title">G. Penilaian Kinerja Administrasi (Skala 1-5)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Aspek Penilaian</th>
                <th style="width:15%;" class="text-center">Nilai (1-5)</th>
                <th>Kategori / Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Legalitas dan Kelembagaan</td><td class="text-center">{{ $period->skor_legalitas ?? '-' }}</td><td>1=Tidak ada, 2=Ada tdk lengkap, 3=Cukup, 4=Lengkap, 5=Sangat lengkap</td></tr>
            <tr><td>Administrasi Umum</td><td class="text-center">{{ $period->skor_administrasi_umum ?? '-' }}</td><td>Tata persuratan, buku tamu, notulen rapat, dokumentasi</td></tr>
            <tr><td>Administrasi Keuangan</td><td class="text-center">{{ $period->skor_keuangan ?? '-' }}</td><td>BKU, buku bank, buku pembantu, laporan bulanan &amp; tahunan</td></tr>
            <tr><td>Administrasi Usaha</td><td class="text-center">{{ $period->skor_usaha ?? '-' }}</td><td>Profil unit, SOP, catatan produksi, penjualan &amp; stok</td></tr>
            <tr><td>Administrasi SDM</td><td class="text-center">{{ $period->skor_sdm ?? '-' }}</td><td>Data pengurus, kontrak/SK, absensi, pembagian tugas</td></tr>
            <tr>
                <td><strong>Rata-Rata Nilai Monitoring</strong></td>
                <td class="text-center"><strong>{{ $stats['rata_skor'] ?? '-' }}</strong></td>
                <td><strong>{{ $stats['kategori_skor'] ?? 'Belum Dinilai' }}</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">H. Progres Pemutakhiran Profil &amp; Pemeringkatan BUMDes Tahun 2025</div>
    <div class="box">
        <strong>Progres Pemutakhiran Profil:</strong> {{ $period->progres_pemutakhiran_profil }} ({{ $period->persentase_profil }}%) |
        <strong>Status Pemeringkatan 2025:</strong> {{ $period->status_pemeringkatan_2025 }}<br>
        <strong>Catatan:</strong> {{ $period->catatan_pemeringkatan ?: '-' }}
    </div>

    <div class="section-title">I. Temuan dan Rekomendasi Monitoring</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:14%;">Aspek</th>
                <th style="width:26%;">Temuan &amp; Permasalahan</th>
                <th style="width:26%;">Rekomendasi</th>
                <th style="width:20%;">Tindak Lanjut &amp; PJ</th>
                <th style="width:14%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($period->findings as $f)
            <tr>
                <td>{{ strtoupper(str_replace('_', ' ', $f->aspek)) }}</td>
                <td><strong>{{ $f->temuan }}</strong>@if($f->permasalahan)<br>{{ $f->permasalahan }}@endif</td>
                <td>{{ $f->rekomendasi }}</td>
                <td>{{ $f->tindak_lanjut ?: '-' }}<br><em>PJ: {{ $f->penanggung_jawab ?: '-' }}</em></td>
                <td>{{ $f->status_penyelesaian }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center">Belum ada catatan temuan untuk periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                Mengetahui,<br>
                Direktur {{ $period->nama_bumdes }}
                <br><br><br><br>
                <strong><u>{{ $period->ketua_direktur ?: '.........................' }}</u></strong>
            </td>
            <td>
                Desa {{ $period->desa }}, {{ optional($period->tanggal_monitoring)->translatedFormat('d F Y') ?? '-' }}<br>
                Petugas Monitoring Kecamatan {{ $period->kecamatan }}
                <br><br><br><br>
                <strong><u>{{ $period->petugas_monitoring ?: '.........................' }}</u></strong>
            </td>
        </tr>
    </table>
</body>
</html>
