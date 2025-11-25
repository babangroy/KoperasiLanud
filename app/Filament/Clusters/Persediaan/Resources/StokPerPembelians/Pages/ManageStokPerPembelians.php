<?php

namespace App\Filament\Clusters\Persediaan\Resources\StokPerPembelians\Pages;

use App\Filament\Clusters\Persediaan\Resources\StokPerPembelians\StokPerPembelianResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageStokPerPembelians extends ManageRecords
{
    protected static string $resource = StokPerPembelianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            
        ];
    }
}
