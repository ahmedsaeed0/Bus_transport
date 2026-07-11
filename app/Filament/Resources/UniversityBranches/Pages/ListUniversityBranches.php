<?php

namespace App\Filament\Resources\UniversityBranches\Pages;

use App\Filament\Resources\UniversityBranches\UniversityBranchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUniversityBranches extends ListRecords
{
    protected static string $resource = UniversityBranchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
