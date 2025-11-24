<?php

namespace App\Filament\Resources\Pembelians\Schemas;

use App\Models\Barang;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Table;

class PembelianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Faktur & Supplier')
                    ->columns(3)
                    ->columnSpanFull()
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->schema([
                        TextInput::make('no_faktur')
                            ->label('No Faktur')
                            ->maxLength(255),

                        Select::make('supplier_id')
                            ->relationship(name:'supplier', titleAttribute:'nama')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->validationMessages([
                                'required' => 'Supplier wajib dipilih'
                            ])
                            ->createOptionForm([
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
                            ])
                            ->createOptionAction(fn ($action) => $action->modalWidth('md')->modalHeading('Buat Supplier')),

                        DatePicker::make('tgl_pembelian')
                            ->label('Tanggal Pembelian')
                            ->required()
                            ->date()
                            ->locale('id')
                            ->maxDate(now())
                            ->validationMessages([
                                'required' => 'Tanggal pembelian wajib di isi',
                                'date' => 'Format tanggal tidak sesuai'
                            ])
                ]),

                Grid::make()
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Detail Barang')
                            ->icon(Heroicon::OutlinedCube)
                            ->schema([
                                Repeater::make('detail_barang')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Nama Barang'),
                                        TableColumn::make('Jumlah')->width(100),
                                        TableColumn::make('Harga')->width(180),
                                        TableColumn::make('Subtotal')->width(180),
                                    ])
                                    ->schema([
                                        Select::make('barang_id')
                                            ->options(
                                                Barang::orderBy('nama', 'asc')
                                                    ->get(['id','barcode', 'nama', 'merek'])
                                                    ->mapWithKeys(fn($barang) => [
                                                        $barang->id => "{$barang->barcode} | {$barang->nama} | {$barang->merek}"
                                                    ])
                                            )
                                            ->required()
                                            ->searchable()
                                            ->validationMessages([
                                                'required' => 'Nama barang wajib di pilih'
                                            ]),

                                        TextInput::make('jumlah')
                                            ->label('Jumlah')
                                            ->numeric()
                                            ->required()
                                            ->minValue(1)
                                            ->validationMessages([
                                                'numeric' => 'Jumlah harus berupa angka',
                                                'required' => 'Jumlah wajib di isi',
                                                'min' => 'Jumlah minimal 1',
                                            ]),

                                        TextInput::make('harga')
                                            ->label('Harga')
                                            ->prefix('Rp')
                                            ->required()
                                            ->minValue(1)
                                            ->mask(RawJs::make('$money($input)'))
                                            ->stripCharacters(',')
                                            ->numeric()
                                            ->validationMessages([
                                                'numeric' => 'Harga harus berupa angka',
                                                'required' => 'Harga wajib di isi',
                                                'min' => 'Harga tidak boleh dibawah 0 atau minus',
                                            ]),

                                        TextInput::make('subtotal_detail')
                                            ->label('Subtotal')
                                            ->prefix('Rp')
                                            ->dehydrated(false)
                                            ->mask(RawJs::make('$money($input)'))
                                            ->stripCharacters(',')
                                            ->numeric(),
                                    ])
                                    ->reorderable(false),
                            ])
                            ->columnSpan(3),

                        Section::make('Detail Harga')
                            ->icon(Heroicon::OutlinedCurrencyDollar)
                            ->schema([
                                TextInput::make('subtotal')
                                    ->prefix('Rp')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric(),
                                TextInput::make('diskon')
                                    ->prefix('Rp')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric(),
                                TextInput::make('ppn')
                                    ->suffix('%'),
                                TextInput::make('total_akhir')
                                    ->prefix('Rp')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric(),
                            ])
                            ->columnSpan(1),
                    ]),
                    

                
            ]);
    }
}
