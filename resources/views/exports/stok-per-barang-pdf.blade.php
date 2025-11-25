<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Stok Per Barang</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            font-size: 11px; 
            margin: 15px;
        }
        .header { 
            text-align: center; 
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 { 
            margin: 0; 
            font-size: 18px; 
            color: #333;
        }
        .table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px;
        }
        .table th, .table td { 
            border: 1px solid #ddd; 
            padding: 6px;
        }
        .table th { 
            background-color: #f8f9fa; 
            font-weight: bold;
            color: #333;
        }
        .table tbody tr:nth-child(even) { 
            background-color: #f9f9f9; 
        }
        .text-center { 
            text-align: center; 
            vertical-align: middle;
        }
        .text-left { 
            text-align: left; 
        }
        .footer {
            margin-top: 10px;
            text-align: right;
            font-size: 9px;
            color: #666;
        }
        .no-data {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN STOK PER BARANG</h1>
    </div>

    @if($records->count() > 0)
        @php
            $totalStok = $records->sum('stok');
        @endphp

        <table class="table">
            <thead>
                <tr>
                    <th width="50" class="text-center">No.</th>
                    <th class="text-left">Nama Barang</th>
                    <th width="100" class="text-center">Stok</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $index => $record)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-left">{{ $record->barang->nama ?? '-' }} | {{ $record->barang->merek ?? '-' }}</td>
                    <td class="text-center">{{ number_format($record->stok, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="no-data">
            <p>Tidak ada data stok.</p>
        </div>
    @endif

    <div class="footer">
        Dicetak pada: {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('j F Y H:i:s') }}
    </div>
</body>
</html>