<?php

namespace App\Filament\Clusters\Persediaan\Resources\PergerakanStoks;

use App\Filament\Clusters\Persediaan\PersediaanCluster;
use App\Filament\Clusters\Persediaan\Resources\PergerakanStoks\Pages\ManagePergerakanStoks;
use App\Models\PergerakanStok;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PergerakanStokResource extends Resource
{
    protected static ?string $model = PergerakanStok::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'History';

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
                    ->formatStateUsing(fn($record) => $record->barang->nama . ' | ' . $record->barang->merek),

                TextColumn::make('proses')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Pembelian' => 'success',
                        'Penjualan' => 'danger',
                    }),

                TextColumn::make('sebelum')
                    ->numeric()
                    ->alignCenter(),

                TextColumn::make('perubahan')
                    ->numeric()
                    ->alignCenter(),

                TextColumn::make('sesudah')
                    ->numeric()
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->alignCenter()
            ])
            ->filters([
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('mulai')
                            ->label('Mulai')
                            ->default(now()->toDateString()),
                        DatePicker::make('sampai')
                            ->label('Sampai')
                            ->default(now()->toDateString()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['mulai'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['sampai'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['mulai'] ?? null) {
                            $indicators[] = Indicator::make('Mulai dari ' . Carbon::parse($data['mulai'])->locale('id')->translatedFormat('d M Y'))
                                ->removeField('mulai');
                        }

                        if ($data['sampai'] ?? null) {
                            $indicators[] = Indicator::make('Sampai ' . Carbon::parse($data['sampai'])->locale('id')->translatedFormat('d M Y'))
                                ->removeField('sampai');
                        }

                        return $indicators;
                    })                    
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePergerakanStoks::route('/'),
        ];
    }
}
