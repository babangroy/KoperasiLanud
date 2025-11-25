<?php

namespace App\Filament\Clusters\Persediaan\Resources\StokPerPembelians;

use App\Filament\Clusters\Persediaan\PersediaanCluster;
use App\Filament\Clusters\Persediaan\Resources\StokPerPembelians\Pages\ManageStokPerPembelians;
use App\Models\Barang;
use App\Models\PembelianDetail;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

use function Laravel\Prompts\select;

class StokPerPembelianResource extends Resource
{
    protected static ?string $model = PembelianDetail::class;

    protected static ?string $modelLabel = 'Stok Per Pembelian';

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
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->join('barangs', 'pembelian_details.barang_id', '=', 'barangs.id')
                                    ->orderBy('barangs.nama', $direction);
                    }),

                TextColumn::make('pembelian.kode')
                    ->label('Kode Pembelian')
                    ->searchable()
                    ->alignCenter(),

                TextColumn::make('pembelian.tgl_pembelian')
                    ->label('Tanggal Pembelian')
                    ->date('d M Y')
                    ->alignCenter(),

                TextColumn::make('tersedia')
                    ->label('Stok')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('exp_date')
                    ->label('Tanggal Kadaluarsa')
                    ->date('d M Y')
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label('Status')
                    ->getStateUsing(function ($record) {
                        $today = now();
                        $exp = Carbon::parse($record->exp_date);
                        
                        if ($today->gt($exp)) {
                            return 'EXPIRED';
                        }
                        
                        if ($today->diffInDays($exp) <= 60) {
                            return 'HAMPIR EXPIRED';
                        }
                        
                        return 'BAIK';
                    })
                    ->badge()
                    ->color(function ($state) {
                        return match($state) {
                            'EXPIRED' => 'danger',
                            'HAMPIR EXPIRED' => 'warning',
                            'BAIK' => 'success',
                        };
                    })
                    ->alignCenter(),

            ])
            ->defaultKeySort(false)
            ->defaultSort('exp_date')
            ->filters([
                SelectFilter::make('status_expired')
                    ->label('Status')
                    ->options([
                        'expired' => 'Expired',
                        'hampir_expired' => 'Hampir Expired',
                        'baik' => 'Baik',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        $today = now()->format('Y-m-d');
                        
                        if ($data['value'] === 'expired') {
                            return $query->where('exp_date', '<', $today);
                        }
                        
                        if ($data['value'] === 'hampir_expired') {
                            return $query->where('exp_date', '>=', $today)
                                        ->where('exp_date', '<=', now()->addDays(60)->format('Y-m-d'));
                        }
                        
                        if ($data['value'] === 'baik') {
                            return $query->where('exp_date', '>', now()->addDays(60)->format('Y-m-d'));
                        }
                        
                        return $query;
                    })
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStokPerPembelians::route('/'),
        ];
    }
}
