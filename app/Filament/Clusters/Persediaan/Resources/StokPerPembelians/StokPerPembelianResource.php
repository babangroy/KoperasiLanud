<?php

namespace App\Filament\Clusters\Persediaan\Resources\StokPerPembelians;

use App\Filament\Clusters\Persediaan\PersediaanCluster;
use App\Filament\Clusters\Persediaan\Resources\StokPerPembelians\Pages\ManageStokPerPembelians;
use App\Models\PembelianDetail;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StokPerPembelianResource extends Resource
{
    protected static ?string $model = PembelianDetail::class;

    protected static ?string $modelLabel = 'Stok Per Pembelian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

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
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->join('barangs', 'pembelian_details.barang_id', '=', 'barangs.id')
                                    ->orderBy('barangs.nama', $direction);
                    }),

                TextColumn::make('pembelian.kode')
                    ->label('Kode Pembelian')
                    ->searchable()
                    ->alignCenter(),

                TextColumn::make('tersedia')
                    ->label('Stok')
                    ->alignCenter(),

                TextColumn::make('exp_date')
                    ->label('Tanggal Kadaluarsa')
                    ->date('d M Y')
                    ->alignCenter()
                    ->sortable(),
            ])
            ->defaultKeySort(false)
            ->defaultSort('barang_id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStokPerPembelians::route('/'),
        ];
    }
}
