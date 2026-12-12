<?php

namespace App\Filament\App\Resources\UserResource\Pages;

use App\Filament\App\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\App\Concerns\UsesResourceCreateDefaults;

class CreateUser extends CreateRecord
{
    use UsesResourceCreateDefaults;

    protected static string $resource = UserResource::class;

    /** The role column says what they are; the Spatie role gives them the permissions that go with it. */
    protected function afterCreate(): void
    {
        $this->record->syncRoles([$this->record->role]);
    }
}
