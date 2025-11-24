<?php

namespace App\Filament\Resources\Pembelians\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PembeliansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('#')
                    ->rowIndex()
                    ->width(70),
                    
                TextColumn::make('kode')
                    ->label('Kode Pembelian')
                    ->searchable(),

                TextColumn::make('no_faktur')
                    ->label('No. Faktur'),

                TextColumn::make('supplier.nama')
                    ->label('Supplier')
                    ->sortable(),

                TextColumn::make('tgl_pembelian')
                    ->label('Tanggal Pembelian')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('diskon')
                    ->label('Diskon')
                    ->money('IDR'),

                TextColumn::make('ppn')
                    ->label('PPN')
                    ->numeric()
                    ->suffix('%'),

                TextColumn::make('total_akhir')
                    ->label('Total Akhir')
                    ->money('IDR'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->tooltip('Lihat detail'),
            ]);
    }
}
