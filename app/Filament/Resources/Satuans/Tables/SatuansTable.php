<?php

namespace App\Filament\Resources\Satuans\Tables;

use App\Models\Satuan;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SatuansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex()
                    ->width(70)
                    ->grow(false)
                    ->alignCenter(),
                TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordUrl(null)
            ->recordActions([
                    EditAction::make()
                        ->modalWidth('md'),

                DeleteAction::make()
                    ->before(function (Satuan $record, DeleteAction $action) {
                        if ($record->barangs()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Gagal')
                                ->body('Masih ada barang yang menggunakan satuan ' . $record->nama)
                                ->color(Color::Red)
                                ->send();

                            $action->cancel();
                            return;
                        }
                    }),                 
            ]);
    }
}
