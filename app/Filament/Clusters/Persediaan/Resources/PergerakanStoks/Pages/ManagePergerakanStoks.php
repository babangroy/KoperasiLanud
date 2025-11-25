<?php

namespace App\Filament\Clusters\Persediaan\Resources\PergerakanStoks\Pages;

use App\Filament\Clusters\Persediaan\Resources\PergerakanStoks\PergerakanStokResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManagePergerakanStoks extends ManageRecords
{
    protected static string $resource = PergerakanStokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->action(function ($livewire) {
                    $baseQuery = $livewire->getFilteredTableQuery();
                    
                    $records = $baseQuery->with(['barang'])->get();
                    
                    $periode = 'Semua Periode';
                    $filters = $livewire->tableFilters ?? [];

                    $mulai = $filters['created_at']['mulai'] ?? null;
                    $sampai = $filters['created_at']['sampai'] ?? null;

                    if ($mulai && $sampai) {
                        $periode = Carbon::parse($mulai)
                            ->locale('id')
                            ->translatedFormat('j M Y')
                            . ' - ' .
                            Carbon::parse($sampai)
                            ->locale('id')
                            ->translatedFormat('j M Y');
                    } elseif ($mulai && !$sampai) {
                        $periode = 'Mulai ' . Carbon::parse($mulai)
                            ->locale('id')
                            ->translatedFormat('j M Y');
                    } elseif (!$mulai && $sampai) {
                        $periode = 'Sampai ' . Carbon::parse($sampai)
                            ->locale('id')
                            ->translatedFormat('j M Y');
                    }

                    $pdf = Pdf::loadView('exports.pergerakan-stok-pdf', [
                        'records' => $records,
                        'periode' => $periode,
                    ])->setPaper('a4', 'landscape');

                    return response()->streamDownload(
                        fn() => print($pdf->output()),
                        'laporan-pergerakan-stok-' . date('Y-m-d-His') . '.pdf'
                    );
                }),
        ];
    }
}
