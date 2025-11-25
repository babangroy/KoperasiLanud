<?php

namespace App\Filament\Resources\Hargas;

use App\Filament\Resources\Hargas\Pages\ManageHargas;
use App\Models\Harga;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class HargaResource extends Resource
{
    protected static ?string $model = Harga::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $recordTitleAttribute = 'barang_id';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('barang_id')
                    ->label('Nama Barang')
                    ->relationship(name:'barang', titleAttribute:'nama')
                    ->disabled()
                    ->required()
                    ->columnSpanFull(),

                TextInput::make('modal')
                    ->label('Modal')
                    ->disabled()
                    ->prefix('Rp')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(',')
                    ->numeric()
                    ->columnSpanFull(),

                TextInput::make('harga')
                    ->label('Harga Jual')
                    ->required()
                    ->gte('modal')
                    ->validationMessages([
                        'gte' => 'Harga jual tidak boleh dibawah modal',
                        'required' => 'Harga jual wajib di isi'
                    ])
                    ->prefix('Rp')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(',')
                    ->numeric()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('barang_id')
            ->columns([
                TextColumn::make('#')
                    ->rowIndex()
                    ->width(70)
                    ->alignCenter(),

                TextColumn::make('barang.nama')
                    ->label('Nama Barang')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('barang', function ($q) use ($search) {
                            $q->where('nama', 'like', "%{$search}%")
                            ->orWhere('merek', 'like', "%{$search}%");
                        });
                    })
                    ->formatStateUsing(fn($record) => $record->barang->nama . ' | ' . $record->barang->merek),
                    
                TextColumn::make('detail.pembelian.kode')
                    ->label('Kode Pembelian'),

                TextColumn::make('modal')
                    ->label('Harga Modal')
                    ->money('IDR'),

                TextColumn::make('harga')
                    ->label('Harga Jual')
                    ->money('IDR'),
            ])
            ->defaultKeySort(false)
            ->defaultSort('barang_id')
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading('Ubah Harga')
                    ->modalWidth('md'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageHargas::route('/'),
        ];
    }
}
