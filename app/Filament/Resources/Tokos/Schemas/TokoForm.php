<?php

namespace App\Filament\Resources\Tokos\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TokoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->required()
                    ->maxLength(255)
                    ->validationMessages([
                        'required' => 'Nama wajib di isi',
                        'max' => 'Nama tidak boleh lebih dari 255 karakter'
                    ])
                    ->columnSpanFull(),

                Textarea::make('alamat')
                    ->label('Alamat')
                    ->required()
                    ->maxLength(255)
                    ->validationMessages([
                        'required' => 'Alamat wajib di isi',
                        'max' => 'Alamat tidak boleh lebih dari 255 karakter'
                    ])
                    ->columnSpanFull(),

                TextInput::make('telepon')
                    ->tel()
                    ->rule('regex:/^[0-9]+$/')
                    ->maxLength(13)
                    ->required()
                    ->validationMessages([
                        'regex' => 'Telepon hanya boleh berisi angka (tanpa huruf atau simbol).',
                        'required' => 'No telepon wajib di isi',
                        'max' => 'No telepon maksimal 13 digit'
                    ])
                    ->columnSpanFull(),

                TextInput::make('pemilik')
                    ->required()
                    ->maxLength(255)
                    ->validationMessages([
                        'required' => 'Pemilih wajib di isi',
                        'max ' => 'Pemilik tidak boleh lebih dari 255 karakter'
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
