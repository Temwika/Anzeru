<?php

namespace App\Filament\App\Resources\LoanApplicationResource\Pages;

use App\Filament\App\Resources\LoanApplicationResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\App\Concerns\UsesResourceCreateDefaults;

class CreateLoanApplication extends CreateRecord
{
    use UsesResourceCreateDefaults;

    protected static string $resource = LoanApplicationResource::class;
}
