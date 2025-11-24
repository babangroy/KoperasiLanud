<?php

namespace App\Filament\Resources\Barangs\Schemas;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class BarangForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                TextInput::make('barcode')
                    ->label('Barcode Barang')
                    ->unique(ignoreRecord:true)
                    ->maxLength(255)
                    ->validationMessages([
                        'unique' => 'Barcode sudah digunakan',
                        'max' => 'Maksimal 255 karakter'
                    ]),

                TextInput::make('nama')
                    ->label('Nama Barang')
                    ->required()
                    ->maxLength(255)
                    ->validationMessages([
                        'required' => 'Nama barang wajib di isi'
                    ]),

                Select::make('id_kategori')
                    ->label('Kategori')
                    ->options(Kategori::query()->pluck('nama', 'id'))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->validationMessages([
                        'required' => 'Kategori wajib di pilih'
                    ]),

                TextInput::make('merek')
                    ->label('Merek')
                    ->required()
                    ->maxLength(255)
                    ->validationMessages([
                        'required' => 'Merek wjib di isi'
                    ]),

                TextInput::make('harga_beli')
                    ->label('Harga Beli')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(',')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required()
                    ->minValue(100)
                    ->validationMessages([
                        'required' => 'Harga beli wajib di isi',
                        'min' => 'Harga beli minimal Rp. 100',
                    ]),

                TextInput::make('harga_jual')
                    ->label('Harga Jual')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(',')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),

                Select::make('id_satuan')
                    ->label('Satuan')
                    ->options(Satuan::query()->pluck('nama', 'id')->toArray())
                    ->searchable()
                    ->required(),

                TextInput::make('stok')
                    ->label('Stok')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]);
    }
}
