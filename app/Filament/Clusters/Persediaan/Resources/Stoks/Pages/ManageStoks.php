<?php

namespace App\Filament\Clusters\Persediaan\Resources\Stoks\Pages;

use App\Filament\Clusters\Persediaan\Resources\Stoks\StokResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageStoks extends ManageRecords
{
    protected static string $resource = StokResource::class;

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

                    // Urutkan berdasarkan nama barang ascending
                    $query = $query->join('barangs', 'stoks.barang_id', '=', 'barangs.id')
                        ->orderBy('barangs.nama', 'asc')
                        ->select('stoks.*');

                    $records = $query->with(['barang'])->get();

                    $pdf = Pdf::loadView('exports.stok-per-barang-pdf', [
                        'records' => $records,
                    ])->setPaper('a4', 'portrait');

                    return response()->streamDownload(
                        fn () => print($pdf->output()),
                        'laporan-stok-per-barang-' . date('Y-m-d-His') . '.pdf'
                    );
                }),            
        ];
    }
}
