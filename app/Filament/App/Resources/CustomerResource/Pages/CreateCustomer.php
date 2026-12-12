<?php

namespace App\Filament\App\Resources\CustomerResource\Pages;

use App\Filament\App\Resources\CustomerResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\App\Concerns\UsesResourceCreateDefaults;

class CreateCustomer extends CreateRecord
{
    use UsesResourceCreateDefaults;

    protected static string $resource = CustomerResource::class;
}
