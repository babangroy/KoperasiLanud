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

                    $query = method_exists($livewire, 'getFilteredTableQuery')
                        ? $livewire->getFilteredTableQuery()
                        : $this->getResource()::getEloquentQuery();

                    $filters = $livewire->tableFilters ?? [];

                    $periode = 'Semua Periode';
                    $dari = $filters['periode']['dari_tanggal'] ?? null;
                    $sampai = $filters['periode']['sampai_tanggal'] ?? null;

                    if ($dari && $sampai) {
                        $periode = Carbon::parse($dari)->locale('id')->translatedFormat('j M Y')
                            .' - '.
                            Carbon::parse($sampai)->locale('id')->translatedFormat('j M Y');
                    } elseif ($dari) {
                        $periode = 'Mulai '.Carbon::parse($dari)->locale('id')->translatedFormat('j M Y');
                    } elseif ($sampai) {
                        $periode = 'Sampai '.Carbon::parse($sampai)->locale('id')->translatedFormat('j M Y');
                    }

                    $statusPembayaran = $filters['status_pembayaran']['value'] ?? null;

                    $statusLabel = match ($statusPembayaran) {
                        'lunas' => 'Lunas',
                        'hutang' => 'Hutang',
                        default => 'Semua',
                    };

                    if ($statusPembayaran) {
                        $query->where('status_pembayaran', $statusPembayaran);
                    }

                    $records = $query->get();

                    $pdf = Pdf::loadView('exports.nota-penjualan-pdf', [
                        'records' => $records,
                        'periode' => $periode,
                        'statusPembayaran' => $statusLabel,
                    ])->setPaper('a4', 'landscape');

                    return response()->streamDownload(
                        fn () => print($pdf->output()),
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
