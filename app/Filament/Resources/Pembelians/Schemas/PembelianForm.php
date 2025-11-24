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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;

use function Symfony\Component\Clock\now;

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
                            ->live()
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
                            ->maxDate(today())
                            ->live(true)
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
                                        TableColumn::make('Tanggal Expired')->width(155),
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

                                        DatePicker::make('exp_date')
                                            ->required()
                                            ->minDate(today()),

                                        TextInput::make('jumlah')
                                            ->label('Jumlah')
                                            ->numeric()
                                            ->live(onBlur:true)
                                            ->required()
                                            ->minValue(1)
                                            ->afterStateUpdated(fn ($state, Set $set, Get $get) => 
                                                static::calculateSubtotal($set, $get)
                                            )                                           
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
                                            ->live(true)
                                            ->afterStateUpdated(fn ($state, Set $set, Get $get) => 
                                                static::calculateSubtotal($set, $get)
                                            )                                           
                                            ->validationMessages([
                                                'numeric' => 'Harga harus berupa angka',
                                                'required' => 'Harga wajib di isi',
                                                'min' => 'Harga tidak boleh dibawah 0 atau minus',
                                            ]),

                                        TextInput::make('subtotal_detail')
                                            ->label('Subtotal')
                                            ->prefix('Rp')
                                            ->mask(RawJs::make('$money($input)'))
                                            ->stripCharacters(',')
                                            ->dehydrated(false)
                                            ->readOnly(),
                                    ])
                                    ->reorderable(false)
                                    ->afterStateUpdated(function (Get $get, Set $set) {
                                        static::calculateTotalAkhir($set, $get);
                                    }),                                    
                            ])
                            ->columnSpan(3)
                            ->disabled(fn (Get $get): bool => empty($get('supplier_id')) || empty($get('tgl_pembelian'))),

                        Section::make('Detail Harga')
                            ->icon(Heroicon::OutlinedCurrencyDollar)
                            ->schema([
                                TextInput::make('subtotal')
                                    ->prefix('Rp')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric()
                                    ->default(0)
                                    ->readOnly(),

                                TextInput::make('diskon')
                                    ->prefix('Rp')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->default(0)
                                    ->live(onBlur:true)
                                    ->afterStateUpdated(fn ($state, Set $set, Get $get) => 
                                        static::calculateTotalAkhir($set, $get)
                                    ),

                                TextInput::make('ppn')
                                    ->suffix('%')
                                    ->default(0)
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->live(true)
                                    ->afterStateUpdated(fn ($state, Set $set, Get $get) => 
                                        static::calculateTotalAkhir($set, $get)
                                    ),

                                TextInput::make('total_akhir')
                                    ->prefix('Rp')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric()
                                    ->default(0)
                                    ->readOnly()
                                    ->extraInputAttributes(['style' => 'font-weight: bold;']),
                            ])
                            ->columnSpan(1)
                            ->disabled(fn (Get $get): bool => empty($get('supplier_id')) || empty($get('tgl_pembelian'))),
                    ]),
                    

                
            ]);
            
    }

    protected static function calculateSubtotal(Set $set, Get $get): void
    {
        $jumlah = (float) ($get('jumlah') ?? 0);
        
        $hargaString = $get('harga') ?? '0';
        $harga = (float) str_replace(',', '', $hargaString);
        
        $subtotal = $jumlah * $harga;
        
        $set('subtotal_detail', $subtotal);
        
        static::calculateTotalAkhir($set, $get);
    }

    protected static function calculateTotalAkhir(Set $set, Get $get): void
    {
        $details = $get('detail_barang') ?? [];
        $subtotalFromDetails = 0;

        foreach ($details as $detail) {
            $jumlah = (float) ($detail['jumlah'] ?? 0);
            $hargaString = $detail['harga'] ?? '0';
            $harga = (float) str_replace(',', '', $hargaString);
            $subtotalFromDetails += $jumlah * $harga;
        }

        $set('subtotal', $subtotalFromDetails);

        $diskonString = $get('diskon') ?? '0';
        $diskon = (float) str_replace(',', '', $diskonString);
        $ppnPercent = (float) ($get('ppn') ?? 0);

        $subtotalMinusDiskon = $subtotalFromDetails - $diskon;
        $ppnAmount = $subtotalMinusDiskon * ($ppnPercent / 100);
        $totalAkhir = $subtotalMinusDiskon + $ppnAmount;

        $totalAkhir = max(0, $totalAkhir);

        $set('total_akhir', $totalAkhir);
    }

}
