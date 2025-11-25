<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Pergerakan Stok</title>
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
        .header p {
            margin: 5px 0 0 0;
            color: #666;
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
        .text-right { 
            text-align: right; 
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
        .badge-pembelian {
            background-color: #d1fae5;
            color: #065f46;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: bold;
        }
        .badge-penjualan {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN PERGERAKAN STOK</h1>
        <p>Periode: {{ $periode }}</p>
    </div>

    @if($records->count() > 0)
        <table class="table">
            <thead>
                <tr>
                    <th width="30" class="text-center">No.</th>
                    <th class="text-center">Nama Barang</th>
                    <th width="80" class="text-center">Proses</th>
                    <th width="70" class="text-center">Stok Awal</th>
                    <th width="70" class="text-center">Perubahan</th>
                    <th width="70" class="text-center">Stok Akhir</th>
                    <th width="120" class="text-center">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $index => $record)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-left">{{ $record->barang->nama ?? '-' }} | {{ $record->barang->merek ?? '-' }}</td>
                    <td class="text-center">
                        <span class="badge-{{ strtolower($record->proses) }}">
                            {{ $record->proses }}
                        </span>
                    </td>
                    <td class="text-center">{{ number_format($record->sebelum, 0, ',', '.') }}</td>
                    <td class="text-center {{ $record->proses === 'Penjualan' ? 'text-danger' : 'text-success' }}">
                        {{ $record->proses === 'Penjualan' ? '-' : '+' }}{{ number_format($record->perubahan, 0, ',', '.') }}
                    </td>
                    <td class="text-center">{{ number_format($record->sesudah, 0, ',', '.') }}</td>
                    <td class="text-center">{{ \Carbon\Carbon::parse($record->created_at)->locale('id')->translatedFormat('d M Y H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="no-data">
            <p>Tidak ada data pergerakan stok untuk periode yang dipilih.</p>
        </div>
    @endif

    <div class="footer">
        Dicetak pada: {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('j F Y H:i:s') }}
    </div>
</body>
</html>