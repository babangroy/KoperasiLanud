<?php

namespace App\Filament\Resources\LaporanPerNotas\Pages;

use App\Filament\Resources\LaporanPerNotas\LaporanPerNotaResource;
use App\Filament\Resources\LaporanPerNotas\Widgets\CustomerOverview;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ManageRecords;

class ManageLaporanPerNotas extends ManageRecords
{
    use ExposesTableToWidgets;
    
    protected static string $resource = LaporanPerNotaResource::class;
    protected static ?string $title = 'Laporan Per Nota';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->action(function ($livewire) {
                    $query = $this->getResource()::getEloquentQuery();

                    if (method_exists($livewire, 'getFilteredTableQuery')) {
                        $query = $livewire->getFilteredTableQuery();
                    }

                    $records = $query->get();
                    $periode = 'Semua Periode';
                    $statusLabel = 'Semua Status';
                    
                    $filters = $livewire->tableFilters ?? [];

                    // Filter Periode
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

                    // Filter Status Pembayaran
                    $statusPembayaran = $filters['status_pembayaran'] ?? null;
                    
                    if ($statusPembayaran) {
                        $statusLabel = match($statusPembayaran) {
                            'lunas' => 'Lunas',
                            'hutang' => 'Hutang',
                            default => 'Semua Status'
                        };
                    }

                    $pdf = Pdf::loadView('exports.nota-penjualan-pdf', [
                        'records' => $records,
                        'periode' => $periode,
                        'statusPembayaran' => $statusLabel,
                    ])->setPaper('a4', 'landscape');

                    return response()->streamDownload(
                        fn() => print($pdf->output()),
                        'laporan-penjualan-' . date('Y-m-d-His') . '.pdf'
                    );
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            CustomerOverview::class,
        ];
    }
}
