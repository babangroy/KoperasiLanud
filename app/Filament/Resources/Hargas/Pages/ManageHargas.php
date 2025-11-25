<?php

namespace App\Filament\Resources\Hargas\Pages;

use App\Filament\Resources\Hargas\HargaResource;
use App\Models\Harga;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageHargas extends ManageRecords
{
    protected static string $resource = HargaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),
            'belum' => Tab::make('Belum Ada Harga')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('harga', 0))
                ->badge(Harga::query()->where('harga', 0)->count())
                ->badgeColor('danger'),
        ];
    }
}
