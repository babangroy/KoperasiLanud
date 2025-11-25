<?php

namespace App\Filament\Resources\LaporanPerNotas\Widgets;

use App\Filament\Resources\LaporanPerNotas\Pages\ManageLaporanPerNotas;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Illuminate\Support\Facades\DB;

class CustomerOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return ManageLaporanPerNotas::class;
    }

protected function getStats(): array
{
    $query = $this->getPageTableQuery();

    $totalModal = DB::table('penjualan_details as pd')
        ->join('hargas as h', function($join) {
            $join->on('h.barang_id', '=', 'pd.barang_id')
                 ->on('h.pembelian_detail_id', '=', 'pd.pembelian_detail_id');
        })
        ->whereIn('pd.penjualan_id', (clone $query)->pluck('id'))
        ->selectRaw('SUM(h.modal * pd.qty) as total_modal')
        ->value('total_modal') ?? 0;

    $totalTunai = (clone $query)
        ->where('status_pembayaran', 'lunas')
        ->sum('grand_total');

    $totalHutang = (clone $query)
        ->where('status_pembayaran', 'hutang')
        ->sum('grand_total');

    $totalPenjualan = (clone $query)->sum('grand_total');

    $labaBersih = $totalPenjualan - $totalModal;

    return [
        Stat::make('Total Modal', 'Rp. '. number_format($totalModal, 0, ',', '.'))
            ->description('Total modal barang yang terjual')
            ->chart([10, 14, 11, 15, 12, 16, 13])
            ->color('warning'),

        Stat::make('Total Lunas', 'Rp. '. number_format($totalTunai, 0, ',', '.'))
            ->description('Transaksi lunas')
            ->chart([5, 12, 6, 14, 7, 15, 8])
            ->color('info'),

        Stat::make('Total Hutang', 'Rp. '. number_format($totalHutang, 0, ',', '.'))
            ->description('Transaksi hutang')
            ->chart([5, 12, 6, 14, 7, 15, 8])
            ->color('danger'),

        Stat::make('Total Laba', 'Rp. '. number_format($labaBersih, 0, ',', '.'))
            ->description('Laba bersih')
            ->chart([5, 12, 6, 14, 7, 15, 8])
            ->color('success'),
    ];
}

}
