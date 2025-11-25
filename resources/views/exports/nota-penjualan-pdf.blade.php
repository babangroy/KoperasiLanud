<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan Per Nota</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            font-size: 12px; 
            margin: 15px;
        }
        .header { 
            text-align: center; 
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 { 
            margin: 0; 
            font-size: 20px; 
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
            padding: 8px;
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
            margin-top: 5px;
            text-align: right;
            font-size: 10px;
            color: #666;
        }
        .no-data {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }
        .status-lunas {
            color: green;
            font-weight: bold;
        }
        .status-hutang {
            color: orange;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN PENJUALAN PER NOTA</h1>
        <p>Periode: {{ $periode }}</p>
        @if(isset($statusPembayaran))
        <p>Status Pembayaran: {{ $statusPembayaran }}</p>
        @endif
    </div>

    @if($records->count() > 0)
        @php
            // PERBAIKAN: Hitung total modal dengan join ke tabel hargas
            $totalModal = Illuminate\Support\Facades\DB::table('penjualan_details as pd')
                ->join('hargas as h', function($join) {
                    $join->on('h.barang_id', '=', 'pd.barang_id')
                         ->on('h.pembelian_detail_id', '=', 'pd.pembelian_detail_id');
                })
                ->whereIn('pd.penjualan_id', $records->pluck('id'))
                ->selectRaw('SUM(h.modal * pd.qty) as total_modal')
                ->value('total_modal') ?? 0;

            $totalTunai = $records->where('status_pembayaran', 'lunas')->sum('grand_total');
            $totalHutang = $records->where('status_pembayaran', 'hutang')->sum('grand_total');
            $totalPenjualan = $records->sum('grand_total');
            $totalLaba = $totalPenjualan - $totalModal;

            // PERBAIKAN: Hitung modal per nota dengan join ke tabel hargas
            $hppPerNota = [];
            foreach($records as $record) {
                $modal = Illuminate\Support\Facades\DB::table('penjualan_details as pd')
                    ->join('hargas as h', function($join) {
                        $join->on('h.barang_id', '=', 'pd.barang_id')
                             ->on('h.pembelian_detail_id', '=', 'pd.pembelian_detail_id');
                    })
                    ->where('pd.penjualan_id', $record->id)
                    ->selectRaw('SUM(h.modal * pd.qty) as total_modal')
                    ->value('total_modal') ?? 0;
                
                $hppPerNota[$record->id] = $modal;
            }
        @endphp

        <table class="table">
            <thead>
                <tr>
                    <th width="30" class="text-center">No.</th>
                    <th width="90" class="text-center">Nomor Nota</th>
                    <th class="text-center">Anggota</th>
                    <th width="80" class="text-center">Status Bayar</th>
                    <th class="text-center">Total</th>
                    <th class="text-center">Diskon</th>
                    <th class="text-center">Grand Total</th>
                    <th class="text-center">Modal (HPP)</th>
                    <th class="text-center">Laba Bersih</th>
                    <th width="55" class="text-center">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $index => $record)
                @php
                    $modal = $hppPerNota[$record->id] ?? 0;
                    $labaBersih = $record->grand_total - $modal;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $record->nomor_nota }}</td>
                    <td class="text-left">{{ $record->anggota->nama ?? '-' }}</td>
                    <td class="text-center status-{{ $record->status_pembayaran }}">
                        {{ $record->status_pembayaran === 'lunas' ? 'LUNAS' : 'HUTANG' }}
                    </td>
                    <td class="text-right">Rp {{ number_format($record->total, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($record->diskon, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($record->grand_total, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($modal, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($labaBersih, 0, ',', '.') }}</td>
                    <td class="text-center">{{ \Carbon\Carbon::parse($record->tanggal)->locale('id')->translatedFormat('j M Y') }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background-color: #e9ecef; font-weight: bold;">
                    <td colspan="4" class="text-center">TOTAL KESELURUHAN</td>
                    <td class="text-right">Rp {{ number_format($records->sum('total'), 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($records->sum('diskon'), 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($totalModal, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($totalLaba, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
                <tr style="background-color: #f8f9fa; font-weight: bold;">
                    <td colspan="4" class="text-center">TOTAL BERDASARKAN STATUS</td>
                    <td colspan="2" class="text-center">Tunai</td>
                    <td class="text-right">Rp {{ number_format($totalTunai, 0, ',', '.') }}</td>
                    <td colspan="2" class="text-center">Hutang</td>
                    <td class="text-right">Rp {{ number_format($totalHutang, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <div class="no-data">
            <p>Tidak ada data penjualan untuk periode yang dipilih.</p>
        </div>
    @endif

    <div class="footer">
        Dicetak pada: {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('j F Y H:i:s') }}
    </div>
</body>
</html>