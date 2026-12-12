<?php

namespace App\Filament\App\Resources\LoanGroupResource\Pages;

use App\Filament\App\Resources\LoanGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\App\Concerns\UsesResourceCreateDefaults;

class CreateLoanGroup extends CreateRecord
{
    use UsesResourceCreateDefaults;

    protected static string $resource = LoanGroupResource::class;
}
