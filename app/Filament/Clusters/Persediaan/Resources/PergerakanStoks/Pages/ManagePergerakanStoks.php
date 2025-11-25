<?php

namespace App\Filament\Clusters\Persediaan\Resources\PergerakanStoks\Pages;

use App\Filament\Clusters\Persediaan\Resources\PergerakanStoks\PergerakanStokResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePergerakanStoks extends ManageRecords
{
    protected static string $resource = PergerakanStokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
