<?php

namespace App\Filament\Resources\Pembelians\Schemas;

use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PembelianInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Barang')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('details')    
                            ->table([
                                TableColumn::make('Nama Barang')
                                    ->alignCenter(),
                                TableColumn::make('Tgl Kadaluarsa')
                                    ->alignCenter(),
                                TableColumn::make('Jumlah')
                                    ->alignCenter(),
                                TableColumn::make('Harga')
                                    ->alignCenter(),
                                TableColumn::make('Subtotal')
                                    ->alignCenter(),
                                TableColumn::make('Diskon')
                                    ->alignCenter(),
                                TableColumn::make('PPN')
                                    ->alignCenter(),
                                TableColumn::make('Total Akhir')
                                    ->alignCenter(),
                            ])
                            ->schema([
                                TextEntry::make('barang.nama'),
                                TextEntry::make('exp_date')
                                    ->date('d M Y')
                                    ->alignCenter(),
                                TextEntry::make('jumlah')
                                    ->alignCenter(),
                                TextEntry::make('harga')
                                    ->money('IDR')
                                    ->alignEnd(),
                                TextEntry::make('subtotal')
                                    ->money('IDR')
                                    ->alignEnd(),
                                TextEntry::make('diskon')
                                    ->money('IDR')
                                    ->alignEnd(),
                                TextEntry::make('ppn')
                                    ->money('IDR')
                                    ->alignEnd(),
                                TextEntry::make('total_akhir')
                                    ->money('IDR')
                                    ->alignEnd(),
                            ])
                            ->hiddenLabel()
                            ])
                
            ]);
    }
}
