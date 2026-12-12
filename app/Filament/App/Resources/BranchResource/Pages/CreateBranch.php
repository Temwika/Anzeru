<?php

namespace App\Filament\App\Resources\BranchResource\Pages;

use App\Filament\App\Resources\BranchResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\App\Concerns\UsesResourceCreateDefaults;

class CreateBranch extends CreateRecord
{
    use UsesResourceCreateDefaults;

    protected static string $resource = BranchResource::class;
}
