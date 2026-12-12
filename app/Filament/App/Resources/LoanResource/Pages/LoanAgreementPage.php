<?php

namespace App\Filament\App\Resources\LoanResource\Pages;

use App\Filament\App\Resources\LoanResource;
use App\Models\Collateral;
use App\Models\Guarantor;
use App\Models\LoanAgreement;
use App\Services\AuditService;
use App\Services\LoanAgreementService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Str;

/**
 * Guided signing of the loan agreement, in three steps:
 * confirm the particulars, walk the borrower through the terms, then collect the signatures.
 * Every step saves as it goes, so an officer can stop and come back.
 */
class LoanAgreementPage extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LoanResource::class;
    protected static string $view = 'filament.app.pages.loan-agreement';

    public int $step = 1;

    /** Particulars the loan record doesn't hold, captured for the contract. */
    public array $particulars = [];
    public ?string $guarantorId = null;
    public bool $termsExplained = false;

    /** Inline "add" forms. */
    public array $newGuarantor = ['full_name' => '', 'nrc' => '', 'phone' => '', 'relationship' => '', 'address' => ''];
    public array $newItem = ['pledged_by' => 'borrower', 'description' => '', 'estimated_value' => ''];
    public bool $addingGuarantor = false;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(auth()->user()->can('loans:read'), 403);

        $agreement = $this->agreement();
        $this->particulars = array_merge(LoanAgreementService::defaultParticulars($this->record), $agreement->particulars ?? []);
        $this->guarantorId = $agreement->guarantor_id ?? $this->guarantors()->first()?->id;
        $this->termsExplained = $agreement->terms_explained;
        $this->addingGuarantor = $this->guarantors()->isEmpty() && $this->requiresGuarantor();

        // Pick up where the last visit stopped.
        $this->step = $agreement->isComplete() ? 4 : ($agreement->terms_explained ? 3 : 1);
    }

    public function getTitle(): string
    {
        return 'Loan agreement';
    }

    public function getSubheading(): ?string
    {
        return $this->record->loan_number . ' · ' . $this->record->customer?->full_name;
    }

    public function getBreadcrumbs(): array
    {
        return [
            LoanResource::getUrl() => 'Loans',
            LoanResource::getUrl('view', ['record' => $this->record]) => $this->record->loan_number,
            'Agreement',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label(fn () => $this->agreement()->isComplete() ? 'Print or save PDF' : 'Preview contract')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn () => route('agreements.show', $this->record), shouldOpenInNewTab: true),
            Action::make('whatsapp')
                ->label('Send on WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('success')
                ->visible(fn () => $this->agreement()->isComplete()
                    && LoanAgreementService::whatsappNumber($this->record->customer?->phone))
                ->url(fn () => route('agreements.whatsapp', ['loan' => $this->record, 'to' => 'borrower']), shouldOpenInNewTab: true),
        ];
    }

    public function agreement(): LoanAgreement
    {
        return LoanAgreementService::forLoan($this->record);
    }

    public function guarantors()
    {
        return $this->record->application?->guarantors()->get() ?? collect();
    }

    public function collateral()
    {
        return $this->record->application?->collaterals()->orderBy('created_at')->get() ?? collect();
    }

    public function canSign(): bool
    {
        return LoanAgreementService::canSign(auth()->user()) && ! $this->agreement()->isComplete();
    }

    public function requiresGuarantor(): bool
    {
        return (bool) $this->record->product?->requires_guarantor;
    }

    /* ---------- Step 1: particulars ---------- */

    public function saveParticulars(): void
    {
        $this->guard();
        $this->validate([
            'particulars.business_name' => ['required', 'string', 'max:120'],
            'particulars.business_location' => ['required', 'string', 'max:160'],
            'particulars.account_number' => ['nullable', 'string', 'max:40'],
            'particulars.guarantor_business' => ['nullable', 'string', 'max:120'],
            'guarantorId' => [$this->requiresGuarantor() ? 'required' : 'nullable', 'in:' . $this->guarantors()->pluck('id')->implode(',')],
        ], [
            'particulars.business_name.required' => 'Enter the name of the borrower\'s business.',
            'particulars.business_location.required' => 'Say where the business operates.',
            'guarantorId.required' => 'This product needs a guarantor. Add one below.',
        ]);

        $this->agreement()->update([
            'particulars' => $this->particulars,
            'guarantor_id' => $this->guarantorId,
        ]);
        $this->moveTo(2);
    }

    public function addGuarantor(): void
    {
        $this->guard();
        $data = $this->validate([
            'newGuarantor.full_name' => ['required', 'string', 'max:120'],
            'newGuarantor.nrc' => ['required', 'regex:/^\d{6}\/\d{2}\/\d$/'],
            'newGuarantor.phone' => ['required', 'regex:/^(\+?260|0)\d{9}$/'],
            'newGuarantor.relationship' => ['required', 'string', 'max:60'],
            'newGuarantor.address' => ['nullable', 'string', 'max:200'],
        ], [
            'newGuarantor.nrc.regex' => 'NRC looks like 123456/78/1.',
            'newGuarantor.phone.regex' => 'Use a Zambian number, like 0977 700 630.',
        ])['newGuarantor'];

        $guarantor = Guarantor::create($data + [
            'id' => (string) Str::uuid(),
            'tenant_id' => $this->record->tenant_id,
            'application_id' => $this->record->application_id,
        ]);
        AuditService::log('guarantor.added', 'loan_application', $this->record->application_id, ['via' => 'agreement']);

        $this->guarantorId = $guarantor->id;
        $this->newGuarantor = array_map(fn () => '', $this->newGuarantor);
        $this->addingGuarantor = false;
        Notification::make()->title("{$guarantor->full_name} added as guarantor")->success()->send();
    }

    public function addItem(): void
    {
        $this->guard();
        $data = $this->validate([
            'newItem.pledged_by' => ['required', 'in:borrower,guarantor'],
            'newItem.description' => ['required', 'string', 'max:160'],
            'newItem.estimated_value' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ], ['newItem.description.required' => 'Describe the item, like "Hisense 43-inch TV".'])['newItem'];

        Collateral::create($data + [
            'id' => (string) Str::uuid(),
            'tenant_id' => $this->record->tenant_id,
            'application_id' => $this->record->application_id,
            'type' => 'pledged_item',
        ]);
        $this->newItem = ['pledged_by' => $data['pledged_by'], 'description' => '', 'estimated_value' => ''];
    }

    public function removeItem(string $id): void
    {
        $this->guard();
        $this->record->application?->collaterals()->whereKey($id)->whereDoesntHave('documents')->delete();
    }

    /* ---------- Step 2: terms ---------- */

    public function confirmTerms(): void
    {
        $this->guard();
        if (! $this->termsExplained) {
            $this->addError('termsExplained', 'Tick the box once you have taken the borrower through every term.');
            return;
        }
        $this->agreement()->update(['terms_explained' => true]);
        $this->moveTo(3);
    }

    /* ---------- Step 3: signatures ---------- */

    public function sign(string $party, string $dataUrl): void
    {
        $this->guard();
        abort_unless(in_array($party, ['borrower', 'guarantor', 'official'], true), 422);

        $agreement = $this->agreement();
        if ($party === 'guarantor' && ! $agreement->guarantor_id) {
            return;
        }

        $clean = LoanAgreementService::cleanSignature($dataUrl, "signature.{$party}");
        $agreement->forceFill(array_filter([
            "{$party}_signature" => $clean,
            "{$party}_signed_at" => now(),
            'official_id' => $party === 'official' ? auth()->id() : null,
        ]))->save();

        if (LoanAgreementService::completeIfReady($agreement->fresh())) {
            $this->moveTo(4);
            Notification::make()
                ->title('Agreement signed')
                ->body('Everyone has signed. Print a copy for the borrower.')
                ->success()
                ->send();
        }
    }

    public function clearSignature(string $party): void
    {
        $this->guard();
        abort_unless(in_array($party, ['borrower', 'guarantor', 'official'], true), 422);
        $this->agreement()->forceFill(["{$party}_signature" => null, "{$party}_signed_at" => null])->save();
    }

    public function goTo(int $step): void
    {
        $agreement = $this->agreement();
        if ($agreement->isComplete()) {
            $this->moveTo(4);
            return;
        }
        $furthest = match (true) {
            $agreement->terms_explained => 3,
            filled($agreement->particulars['business_location'] ?? null) => 2,
            default => 1,
        };
        if ($step >= 1 && $step <= max($furthest, $this->step)) {
            $this->moveTo($step);
        }
    }

    /** Changes step and brings the top of the new step into view. */
    private function moveTo(int $step): void
    {
        $this->step = $step;
        $this->js("window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })");
    }

    private function guard(): void
    {
        abort_unless($this->canSign(), 403, 'This agreement is signed and can no longer be changed.');
    }

    protected function getViewData(): array
    {
        $agreement = $this->agreement()->load('official');

        return [
            'loan' => $this->record,
            'agreement' => $agreement,
            'f' => LoanAgreementService::figures($this->record),
            'guarantorList' => $this->guarantors(),
            'items' => $this->collateral(),
            'requirements' => LoanAgreementService::REQUIREMENTS,
            'canSign' => $this->canSign(),
            'svc' => LoanAgreementService::class,
        ];
    }
}
