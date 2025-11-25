<?php

namespace App\Filament\Resources\LaporanPerItems\Pages;

use App\Filament\Resources\LaporanPerItems\LaporanPerItemResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\DB;

class ManageLaporanPerItems extends ManageRecords
{
    protected static string $resource = LaporanPerItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->action(function ($livewire) {
                    // Ambil base query dengan filter yang aktif
                    $baseQuery = $livewire->getFilteredTableQuery();
                    
                    // Apply modifyQueryUsing manual
                    $records = $baseQuery->select([
                            'penjualan_details.barang_id',
                            DB::raw('MIN(penjualan_details.id) as id'),
                            DB::raw('SUM(penjualan_details.qty) as total_qty'),
                            DB::raw('SUM(penjualan_details.subtotal) as total_subtotal')
                        ])
                        ->groupBy('penjualan_details.barang_id')
                        ->with('barang')
                        ->get();
                    
                    $periode = 'Semua Periode';
                    $filters = $livewire->tableFilters ?? [];

                    $dari = $filters['periode']['dari_tanggal'] ?? null;
                    $sampai = $filters['periode']['sampai_tanggal'] ?? null;

                    if ($dari && $sampai) {
                        $periode = Carbon::parse($dari)
                            ->locale('id')
                            ->translatedFormat('j M Y')
                            . ' - ' .
                            Carbon::parse($sampai)
                            ->locale('id')
                            ->translatedFormat('j M Y');
                    } elseif ($dari && !$sampai) {
                        $periode = 'Mulai ' . Carbon::parse($dari)
                            ->locale('id')
                            ->translatedFormat('j M Y');
                    } elseif (!$dari && $sampai) {
                        $periode = 'Sampai ' . Carbon::parse($sampai)
                            ->locale('id')
                            ->translatedFormat('j M Y');
                    }

                    $pdf = Pdf::loadView('exports.item-penjualan-pdf', [
                        'records' => $records,
                        'periode' => $periode,
                    ])->setPaper('a4', 'portrait');

                    return response()->streamDownload(
                        fn() => print($pdf->output()),
                        'laporan-penjualan-per-barang-' . date('Y-m-d-His') . '.pdf'
                    );
                }),
        ];
    }
}
