<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi SplitBill</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #212529; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 13px; margin: 18px 0 6px; }
        p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #dee2e6; padding: 4px 6px; text-align: left; }
        th { background: #f1f3f5; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; background: #f8f9fa; }
        .muted { color: #6c757d; }
    </style>
</head>
<body>
    <h1>Laporan Transaksi SplitBill</h1>
    @yield('content')
    <p class="muted" style="margin-top: 16px;">Dicetak {{ now()->format('d/m/Y H:i') }} WIB</p>
</body>
</html>
