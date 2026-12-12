<?php

namespace App\Filament\App\Concerns;

/**
 * Filament calls mutateFormDataBeforeCreate() on the Create page, not on the resource.
 * Our resources keep their create defaults (ids, numbering, created_by, tenant) as a static
 * method on the resource; this hands the form data to it.
 */
trait UsesResourceCreateDefaults
{
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $resource = static::getResource();

        return method_exists($resource, 'mutateFormDataBeforeCreate')
            ? $resource::mutateFormDataBeforeCreate($data)
            : $data;
    }
}
