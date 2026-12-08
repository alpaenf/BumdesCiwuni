<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Poppins', 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1a1a1a; }

    .page-header { border-bottom: 2.5px solid {{ $headerColor ?? '#1B5E20' }}; padding-bottom: 6px; margin-bottom: 10px; }
    .org-name { font-size: 14pt; font-weight: bold; color: {{ $headerColor ?? '#1B5E20' }}; }
    .report-title { font-size: 11pt; font-weight: bold; margin-top: 2px; }
    .report-meta { font-size: 8pt; color: #555; margin-top: 3px; }

    .summary-box { display: flex; gap: 8px; margin-bottom: 10px; flex-wrap: wrap; }
    .summary-card { border: 1px solid #ddd; border-radius: 4px; padding: 6px 10px; flex: 1; min-width: 100px; background: #f9f9f9; }
    .summary-card .label { font-size: 7.5pt; color: #666; margin-bottom: 2px; }
    .summary-card .value { font-size: 10pt; font-weight: bold; color: {{ $headerColor ?? '#1B5E20' }}; }

    table { width: 100%; border-collapse: collapse; font-size: 8pt; margin-bottom: 10px; }
    thead tr { background-color: {{ $headerColor ?? '#1B5E20' }}; color: white; }
    thead th { padding: 4px 5px; text-align: left; font-weight: bold; font-size: 8pt; }
    tbody tr:nth-child(even) { background-color: #f5f5f5; }
    tbody tr td { padding: 3px 5px; border-bottom: 1px solid #eee; vertical-align: top; }
    tbody tr:last-child td { border-bottom: 2px solid {{ $headerColor ?? '#1B5E20' }}; }

    .text-right { text-align: right; }
    .text-center { text-align: center; }

    .footer-sign { width: 100%; margin-top: 24px; border-collapse: collapse; page-break-inside: avoid; }
    .footer-sign tr, .footer-sign tr:nth-child(even), .footer-sign tr:last-child { background: transparent !important; }
    .footer-sign td, .footer-sign tr:last-child td { border: none !important; text-align: center; vertical-align: top; font-size: 8.5pt; padding: 4px 8px; }
    .footer-sign p { margin: 2px 0; }
    .sign-space { height: 52px; }

    .page-footer { margin-top: 14px; border-top: 1px solid #ddd; padding-top: 6px; font-size: 7.5pt; color: #888; display: flex; justify-content: space-between; }
</style>
</head>
<body>
    <div class="page-header">
        <div class="org-name">BUMDes Dammar Wulan &mdash; Unit Simpan Pinjam</div>
        <div class="report-title">{{ $reportTitle }}</div>
        <div class="report-meta">
            {{ $periodLabel ?? '' }}
            &nbsp;|&nbsp; Dicetak: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    @if(isset($summaryItems) && count($summaryItems))
    <div class="summary-box">
        @foreach($summaryItems as $item)
        <div class="summary-card">
            <div class="label">{{ $item['label'] }}</div>
            <div class="value">{{ $item['value'] }}</div>
        </div>
        @endforeach
    </div>
    @endif

    @yield('content')

    <table class="footer-sign">
        <tr>
            <td style="width: 33%;">
                <p>Mengetahui,</p>
                <p><strong>Direktur BUMDes Dammar Wulan</strong></p>
                <div class="sign-space"></div>
                <p><strong>( ............................................ )</strong></p>
            </td>
            <td style="width: 34%;">
                <p>Mengetahui,</p>
                <p><strong>Bendahara BUMDes Dammar Wulan</strong></p>
                <div class="sign-space"></div>
                <p><strong>( ............................................ )</strong></p>
            </td>
            <td style="width: 33%;">
                <p>Desa Ciwuni, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}</p>
                <p><strong>Manager Unit Simpan Pinjam</strong></p>
                <div class="sign-space"></div>
                <p><strong>( ............................................ )</strong></p>
            </td>
        </tr>
    </table>

    <div class="page-footer">
        <span>BUMDes Dammar Wulan &mdash; Unit Simpan Pinjam</span>
        <span>Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
    </div>
</body>
</html>
