<?php

namespace App\Http\Controllers;

use App\Filament\App\Resources\LoanResource;
use App\Models\Loan;
use App\Services\AuditService;
use App\Services\LoanAgreementService;
use Illuminate\Http\Request;

/** The printable A4 loan agreement, for staff and for the borrower it belongs to. */
class LoanAgreementController extends Controller
{
    public function show(Request $request, string $loan)
    {
        $user = $request->user();
        $loan = Loan::withoutGlobalScopes()->with(['customer', 'product', 'tenant', 'officer', 'application.collaterals'])->findOrFail($loan);

        $isOwnBorrower = $user->isBorrower() && $user->customer_id && $user->customer_id === $loan->customer_id;
        $isStaff = ! $user->isBorrower() && $user->tenant_id === $loan->tenant_id && $user->can('loans:read');
        abort_unless($isOwnBorrower || $isStaff, 404);

        // Borrowers see only a signed contract; staff may preview a draft.
        $agreement = $isStaff
            ? LoanAgreementService::forLoan($loan)
            : $loan->agreement()->withoutGlobalScopes()->whereNotNull('completed_at')->firstOrFail();

        return view('agreements.show', [
            'loan' => $loan,
            'agreement' => $agreement->load(['guarantor' => fn ($q) => $q->withoutGlobalScopes(), 'official']),
            'f' => LoanAgreementService::figures($loan),
            'items' => $loan->application?->collaterals()->withoutGlobalScopes()->orderBy('created_at')->get() ?? collect(),
            'requirements' => LoanAgreementService::REQUIREMENTS,
            'svc' => LoanAgreementService::class,
            'backUrl' => $isStaff ? LoanResource::getUrl('agreement', ['record' => $loan], panel: 'app') : url('/borrower'),
            'canShare' => $isStaff && $agreement->isComplete(),
        ]);
    }

    /** Staff: records the send, then opens WhatsApp with the message ready. */
    public function whatsapp(Request $request, string $loan)
    {
        $user = $request->user();
        $loan = Loan::with(['customer', 'agreement.guarantor'])->findOrFail($loan);
        abort_unless(! $user->isBorrower() && $user->tenant_id === $loan->tenant_id && $user->can('loans:read'), 404);

        $to = $request->query('to') === 'guarantor' ? 'guarantor' : 'borrower';
        $url = LoanAgreementService::whatsappUrl($loan, $to);
        if (! $url) {
            return back()->with('error', 'This agreement is not signed yet, or the phone number is not a Zambian mobile number.');
        }

        AuditService::log('loan_agreement.shared', 'loan', $loan->id, ['channel' => 'whatsapp', 'to' => $to]);

        return redirect()->away($url);
    }

    /** Public, read-only copy of a signed contract, reached through an expiring signed link. */
    public function shared(string $loan)
    {
        $loan = Loan::withoutGlobalScopes()->with(['customer', 'product', 'tenant', 'officer'])->findOrFail($loan);
        app()->instance('tenant', $loan->tenant);
        $agreement = $loan->agreement()->whereNotNull('completed_at')->firstOrFail();

        return response()
            ->view('agreements.show', [
                'loan' => $loan,
                'agreement' => $agreement->load(['guarantor', 'official']),
                'f' => LoanAgreementService::figures($loan),
                'items' => $loan->application?->collaterals()->orderBy('created_at')->get() ?? collect(),
                'requirements' => LoanAgreementService::REQUIREMENTS,
                'svc' => LoanAgreementService::class,
                'backUrl' => null,
                'canShare' => false,
            ])
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
