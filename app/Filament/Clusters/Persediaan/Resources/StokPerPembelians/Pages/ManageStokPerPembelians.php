<?php

namespace App\Filament\Clusters\Persediaan\Resources\StokPerPembelians\Pages;

use App\Filament\Clusters\Persediaan\Resources\StokPerPembelians\StokPerPembelianResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageStokPerPembelians extends ManageRecords
{
    protected static string $resource = StokPerPembelianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->action(function ($livewire) {

                    $query = method_exists($livewire, 'getFilteredTableQuery')
                        ? $livewire->getFilteredTableQuery()
                        : $this->getResource()::getEloquentQuery();

                    $filters = $livewire->tableFilters ?? [];

                    $statusFilter = $filters['status_expired']['value'] ?? null;
                    $statusLabel = match($statusFilter) {
                        'expired' => 'Expired',
                        'hampir_expired' => 'Hampir Expired', 
                        'baik' => 'Baik',
                        default => 'Semua',
                    };

                    $query = $query->orderBy('exp_date', 'asc');

                    $records = $query->with(['barang', 'pembelian'])->get();

                    $pdf = Pdf::loadView('exports.stok-per-pembelian-pdf', [
                        'records' => $records,
                        'statusFilter' => $statusLabel,
                    ])->setPaper('a4', 'landscape');

                    return response()->streamDownload(
                        fn () => print($pdf->output()),
                        'laporan-stok-per-pembelian-' . date('Y-m-d-His') . '.pdf'
                    );
                }),            
        ];
    }
}
