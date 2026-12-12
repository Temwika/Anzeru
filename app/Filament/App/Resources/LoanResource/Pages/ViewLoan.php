<?php

namespace App\Filament\App\Resources\LoanResource\Pages;

use App\Filament\App\Resources\LoanResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewLoan extends ViewRecord
{
    protected static string $resource = LoanResource::class;

    public function getTitle(): string
    {
        return 'Loan ' . $this->getRecord()->loan_number;
    }

    protected function getHeaderActions(): array
    {
        $agreement = $this->getRecord()->agreement;
        $signed = $agreement?->isComplete();

        return [
            Actions\Action::make('agreement')
                ->label($signed ? 'Agreement' : ($agreement ? 'Continue agreement' : 'Sign agreement'))
                ->icon($signed ? 'heroicon-o-document-check' : 'heroicon-o-pencil-square')
                ->color($signed ? 'gray' : 'primary')
                ->badge($signed ? 'Signed' : null)
                ->badgeColor('success')
                ->visible(auth()->user()->can('loans:read'))
                ->url(LoanResource::getUrl('agreement', ['record' => $this->getRecord()])),
        ];
    }
}
