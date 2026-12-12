<?php

namespace App\Filament\App\Resources\LoanProductResource\Pages;

use App\Filament\App\Resources\LoanProductResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\App\Concerns\UsesResourceCreateDefaults;

class CreateLoanProduct extends CreateRecord
{
    use UsesResourceCreateDefaults;

    protected static string $resource = LoanProductResource::class;
}
