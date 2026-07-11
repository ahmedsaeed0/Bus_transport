<?php

namespace App\Filament\Resources\UniversityBranches\Pages;

use App\Filament\Resources\UniversityBranches\UniversityBranchResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUniversityBranch extends EditRecord
{
    protected static string $resource = UniversityBranchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
