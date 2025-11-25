<?php

namespace App\Filament\Resources\Suppliers;

use App\Filament\Resources\Suppliers\Pages\ManageSuppliers;
use App\Models\Supplier;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->label('Nama Suppplier')
                    ->required()
                    ->validationMessages([
                        'required' => 'Nama supplier wajib di isi'
                    ])
                    ->columnSpanFull(),

                Textarea::make('alamat')
                    ->maxLength(255)
                    ->validationMessages([
                        'max' => 'Tidak boleh melebihi 255 karakter'
                    ])
                    ->columnSpanFull(),

                TextInput::make('no_telp')
                    ->tel()
                    ->telRegex('/^[+]*[(]{0,1}[0-9]{1,4}[)]{0,1}[-\s\.\/0-9]*$/')
                    ->validationMessages([
                        'regex' => 'Format nomor telepon tidak valid',
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->columns([
                TextColumn::make('#')
                    ->rowIndex()
                    ->width(70)
                    ->alignCenter(),

                TextColumn::make('nama')
                    ->label('Nama Supplier')
                    ->searchable(),

                TextColumn::make('alamat')
                    ->label('Alamat'),

                TextColumn::make('no_telp')
                    ->label('No Telepon'),
            ])
            ->defaultSort('nama', 'asc')
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth('md'),
                DeleteAction::make()
                    ->before(function (Supplier $record, DeleteAction $action) {
                        if ($record->pembelians()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Gagal')
                                ->body('Supplier '.$record->nama.' sudah digunakan di pembelian')
                                ->color(Color::Red)
                                ->send();

                            $action->cancel();
                            return;
                        }
                    }),                 
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSuppliers::route('/'),
        ];
    }
}
