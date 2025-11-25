<?php

namespace App\Filament\Resources\LaporanPerNotas;

use App\Filament\Resources\LaporanPerNotas\Pages\ManageLaporanPerNotas;
use App\Models\Penjualan;
use BackedEnum;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Carbon\Carbon;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LaporanPerNotaResource extends Resource
{
    protected static ?string $model = Penjualan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $recordTitleAttribute = 'nomor_nota';

    protected static ?string $navigationLabel = 'Laporan Per Nota';

    protected static ?string $title = 'Laporan Per Nota';

    protected static ?string $slug = 'laporan-per-nota';

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Barang')
                    ->schema([
                        RepeatableEntry::make('details')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Nama Barang')
                                    ->alignCenter(),
                                TableColumn::make('Jumlah')
                                    ->alignCenter(),
                                TableColumn::make('Harga')
                                    ->alignCenter(),
                                TableColumn::make('Total')
                                    ->alignCenter(),
                            ])
                            ->schema([
                                TextEntry::make('barang.nama')
                                    ->getStateUsing(fn ($record) => "{$record->barang->nama} | {$record->barang->merek}"),
                                TextEntry::make('qty')
                                    ->alignCenter(),
                                TextEntry::make('harga')
                                    ->alignEnd()
                                    ->money('IDR'),
                                TextEntry::make('subtotal')
                                    ->alignEnd()
                                    ->money('IDR'),
                            ])
                ])
                ->columnSpanFull()
            ]);
    }
        
    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nomor_nota')            
            ->columns([
                TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex()
                    ->width(70)
                    ->grow(false)
                    ->alignCenter(),

                TextColumn::make('nomor_nota')
                    ->searchable(),

                TextColumn::make('anggota.nama')
                    ->searchable(),

                TextColumn::make('metode_pembayaran')
                    ->label('Pembayaran')
                    ->formatStateUsing(fn ($state) => match($state) {
                        'tunai' => 'Tunai',
                        'hutang' => 'Hutang'
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'tunai' => 'success',
                        'hutang' => 'warning',
                    })
                    ->alignCenter(),

                SelectColumn::make('status_pembayaran')
                    ->native(false)
                    ->options([
                        'lunas' => 'Lunas',
                        'hutang' => 'Hutang'
                    ])
                    ->rules(['required'])
                    ->validationMessages(['required' => 'Status pembayaran wajib dipilih'])
                    ->disabled(fn ($record) => $record->metode_pembayaran === 'tunai')
                    ->afterStateUpdated(function ($record, $state) {
                        Notification::make()
                            ->title('Berhasil')
                            ->body("Status pembayaran berhasil diubah menjadi {$state}")
                            ->success()
                            ->color('success')
                            ->send();
                    })
                    ->alignCenter(),

                TextColumn::make('total')
                    ->money('IDR')
                    ->summarize(Sum::make()->money('IDR')->label('Jumlah Total')),

                TextColumn::make('diskon')
                    ->money('IDR')
                    ->summarize(Sum::make()->money('IDR')->label('Jumlah Diskon')),

                TextColumn::make('grand_total')
                    ->money('IDR')
                    ->summarize(Sum::make()->money('IDR')->label('Jumlah Grand Total')),

                TextColumn::make('harga_beli')
                    ->label('Modal')
                    ->money('IDR')
                    ->getStateUsing(fn ($record) => $record->total_modal),

                TextColumn::make('tanggal')
                    ->date('j M Y'),
            ])
            ->defaultSort('tanggal', direction: 'desc')
            ->filters([
                SelectFilter::make('status_pembayaran')
                    ->label('Status Pembayaran')
                    ->native(false)
                    ->options([
                        'lunas' => 'Lunas',
                        'hutang' => 'Hutang'
                    ]),

                Filter::make('periode')
                    ->schema([
                        DatePicker::make('dari_tanggal')
                            ->label('Tangal Awal')
                            ->default(now()->toDateString()),
                        DatePicker::make('sampai_tanggal')
                            ->label('Tanggal Akhir')
                            ->default(now()->toDateString()),
                    ])

                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['dari_tanggal'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal', '>=', $date),
                            )
                            ->when(
                                $data['sampai_tanggal'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal', '<=', $date),
                            );
                    })
                    
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['dari_tanggal'] ?? null) {
                            $indicators[] = Indicator::make('Mulai tanggal ' . Carbon::parse($data['dari_tanggal'])->locale('id')->translatedFormat('d M Y'))
                                ->removeField('dari_tanggal');
                        }

                        if ($data['sampai_tanggal'] ?? null) {
                            $indicators[] = Indicator::make('Sampai tanggal ' . Carbon::parse($data['sampai_tanggal'])->locale('id')->translatedFormat('d M Y'))
                                ->removeField('sampai_tanggal');
                        }

                        return $indicators;
                    })  
            ])
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->tooltip('Lihat detail'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLaporanPerNotas::route('/'),
        ];
    }
}
