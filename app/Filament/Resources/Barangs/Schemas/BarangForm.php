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
                            ->relationship(name:'kategori', titleAttribute:'nama')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->validationMessages([
                                'required' => 'Kategori wajib di pilih'
                            ])
                            ->createOptionForm([
                                TextInput::make('nama')
                                    ->label('Nama Kategori')
                                    ->required()
                                    ->unique()
                                    ->validationMessages([
                                        'required' => 'Nama kategori wajib di isi',
                                        'unique' => 'Nama kategori sudah ada',
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->createOptionAction(fn ($action) => $action->modalWidth('md')->modalHeading('Buat Kategori')),

                        TextInput::make('merek')
                            ->label('Merek')
                            ->required()
                            ->maxLength(255)
                            ->validationMessages([
                                'required' => 'Merek wajib di isi'
                            ]),

                        Select::make('id_satuan')
                            ->label('Satuan Terkecil')
                            ->relationship(name:'satuan', titleAttribute:'nama')
                            ->searchable()
                            ->required()
                            ->validationMessages([
                                'required' => 'Satuan wajib di pilih'
                            ])
                            ->createOptionForm([
                                TextInput::make('nama')
                                    ->label('Nama Satuan')
                                    ->required()
                                    ->unique()
                                    ->validationMessages([
                                        'required' => 'Nama satuan wajib di isi',
                                        'unique' => 'Nama satuan sudah ada',
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->createOptionAction(fn ($action) => $action->modalWidth('md')->modalHeading('Buat Satuan')),
                    ])


            ]);
    }
}
