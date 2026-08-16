<?php

namespace App\Filament\Resources\UniversityBranches\Schemas;

use App\Filament\Forms\BranchLocationFields;
use Filament\Schemas\Schema;

class UniversityBranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(BranchLocationFields::components(includeUniversity: true))
            ->columns(2);
    }
}
