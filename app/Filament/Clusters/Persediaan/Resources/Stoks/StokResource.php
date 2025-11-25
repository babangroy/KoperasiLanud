<?php

namespace App\Filament\Clusters\Persediaan\Resources\Stoks;

use App\Filament\Clusters\Persediaan\PersediaanCluster;
use App\Filament\Clusters\Persediaan\Resources\Stoks\Pages\ManageStoks;
use App\Models\Barang;
use App\Models\Stok;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StokResource extends Resource
{
    protected static ?string $model = Stok::class;

    protected static ?string $modelLabel = 'Stok Per Barang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Stok Barang';

    protected static ?string $cluster = PersediaanCluster::class;

    protected static ?string $recordTitleAttribute = 'barang_id';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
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
                    ->formatStateUsing(fn($record) => $record->barang->nama . ' | ' . $record->barang->merek)
                    ->sortable(),                    

                TextColumn::make('stok')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort(function (Builder $query): Builder {
                return $query->orderBy(
                    Barang::select('nama')
                        ->whereColumn('barangs.id', 'stoks.barang_id')
                );
            })
            ->filters([
                //
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStoks::route('/'),
        ];
    }
}
