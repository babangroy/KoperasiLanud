<?php

namespace App\Filament\Resources\Barangs\Schemas;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class BarangForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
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
                            ->options(Kategori::query()->orderBy('nama')->pluck('nama', 'id'))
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
                                'required' => 'Merek wajib di isi'
                            ]),

                        Select::make('id_satuan')
                            ->label('Satuan Terkecil')
                            ->options(Satuan::query()->orderBy('nama')->pluck('nama', 'id'))
                            ->searchable()
                            ->required()
                            ->validationMessages([
                                'required' => 'Satuan wajib di pilih'
                            ]),
                    ])


            ]);
    }
}
