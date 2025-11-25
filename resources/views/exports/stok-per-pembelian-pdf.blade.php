<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Stok per Pembelian</title>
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
        .filters-info {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px;
            margin-bottom: 15px;
            font-size: 10px;
        }
        .filter-badge {
            background-color: #e9ecef;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
            margin-right: 8px;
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
        <h1>LAPORAN STOK PER PEMBELIAN</h1>
        <p>Status: {{ $statusFilter ?? 'Semua' }}</p>
    </div>

    @if($records->count() > 0)
        @php
            $totalStok = $records->sum('tersedia');
            $expiredCount = $records->where('exp_date', '<', now())->count();
            $hampirExpiredCount = $records->filter(function($record) {
                return $record->exp_date && 
                       \Carbon\Carbon::parse($record->exp_date)->diffInDays(now()) <= 60 &&
                       \Carbon\Carbon::parse($record->exp_date)->isFuture();
            })->count();
        @endphp

        <table class="table">
            <thead>
                <tr>
                    <th width="30" class="text-center">No.</th>
                    <th class="text-center">Nama Barang</th>
                    <th width="100" class="text-center">Kode Pembelian</th>
                    <th width="100" class="text-center">Tanggal Pembelian</th>
                    <th width="70" class="text-center">Stok Tersedia</th>
                    <th width="100" class="text-center">Tanggal Kadaluarsa</th>
                    <th width="80" class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $index => $record)
                @php
                    $today = now();
                    $exp = \Carbon\Carbon::parse($record->exp_date);
                    $isExpired = $today->gt($exp);
                    $isHampirExpired = !$isExpired && $today->diffInDays($exp) <= 60;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-left">{{ $record->barang->nama ?? '-' }} | {{ $record->barang->merek ?? '-' }}</td>
                    <td class="text-center">{{ $record->pembelian->kode ?? '-' }}</td>
                    <td class="text-center">
                        @if($record->pembelian->tgl_pembelian ?? false)
                            {{ \Carbon\Carbon::parse($record->pembelian->tgl_pembelian)->locale('id')->translatedFormat('d M Y') }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center">{{ number_format($record->tersedia, 0, ',', '.') }}</td>
                    <td class="text-center">
                        {{ \Carbon\Carbon::parse($record->exp_date)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="text-center">
                        @if($isExpired)
                            <span style="color: #dc2626; font-weight: bold;">EXPIRED</span>
                        @elseif($isHampirExpired)
                            <span style="color: #f59e0b; font-weight: bold;">HAMPIR EXPIRED</span>
                        @else
                            <span style="color: #16a34a; font-weight: bold;">BAIK</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="no-data">
            <p>Tidak ada data stok untuk filter yang dipilih.</p>
        </div>
    @endif

    <div class="footer">
        Dicetak pada: {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('j F Y H:i:s') }}
    </div>
</body>
</html>