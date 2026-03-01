<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            margin: 0;
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
        }

        .header h2 {
            margin: 0;
        }

        .info {
            margin-bottom: 15px;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        th, td {
            border: 1px solid #000;
            padding: 6px;
        }

        th {
            background: #eaeaea;
            text-align: center;
        }

        td {
            vertical-align: top;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .summary {
            margin-top: 10px;
            width: 40%;
            float: right;
        }

        .footer {
            margin-top: 40px;
            font-size: 10px;
            text-align: right;
        }

        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
    </style>
</head>
<body>

    <div class="header">
        <h2>LAPORAN PENJUALAN</h2>
        <strong>{{ config('app.name') }}</strong>
    </div>

    <div class="info">
        <strong>Periode:</strong> {{ $startDate ?? '-' }} s/d {{ $endDate ?? '-' }} <br>
        <strong>Tanggal Cetak:</strong> {{ now()->format('d-m-Y H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">Kode</th>
                <th width="20%">Tanggal</th>
                <th width="20%">Kasir</th>
                <th width="20%">Jumlah Item</th>
                <th width="20%">Total</th>
            </tr>
        </thead>
        <tbody>
            @php
                $grandTotal = 0;
                $totalItems = 0;
            @endphp

            @foreach($transactions as $index => $trx)
                @php
                    $grandTotal += $trx->total;
                    $totalItems += $trx->items->sum('quantity');
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $trx->code ?? '-' }}</td>
                    <td>{{ \Carbon\Carbon::parse($trx->created_at)->format('d-m-Y H:i') }}</td>
                    <td>{{ $trx->user->name ?? '-' }}</td>
                    <td class="text-center">{{ $trx->items->sum('quantity') }}</td>
                    <td class="text-right">Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary clearfix">
        <table>
            <tr>
                <th>Total Transaksi</th>
                <td class="text-right">{{ $transactions->count() }}</td>
            </tr>
            <tr>
                <th>Total Item Terjual</th>
                <td class="text-right">{{ $totalItems }}</td>
            </tr>
            <tr>
                <th>Grand Total</th>
                <td class="text-right"><strong>Rp {{ number_format($grandTotal, 0, ',', '.') }}</strong></td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Dicetak oleh: {{ auth()->user()->name ?? 'System' }}
    </div>

</body>
</html>
