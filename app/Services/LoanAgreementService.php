<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanAgreement;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The Chilimbitso individual loan agreement: its fixed terms, the figures it quotes,
 * and the rules for signing it. Both the signing page and the printed contract read from here.
 */
class LoanAgreementService
{
    public const TERMS_VERSION = '2025.1';

    public const DEFAULT_DAYS = 3;
    public const DEFAULT_FEE_PCT = 10;
    public const COLLATERAL_SALE_WORKING_DAYS = 5;

    /** What a borrower must bring, as printed on page 4 of the contract. */
    public const REQUIREMENTS = [
        'photo' => 'One passport-size photo',
        'guarantor' => 'Guarantor',
        'business' => 'Operating business',
        'statement' => 'Bank or mobile money (Airtel) statement',
        'account' => 'Zanaco account',
        'collateral' => 'Collateral (electrical appliances, title deeds or vehicle)',
    ];

    /** Largest signature image accepted, in bytes of data URL. */
    private const MAX_SIGNATURE_BYTES = 400_000;

    /** The agreement for a loan, created as a draft the first time anyone opens it. */
    public static function forLoan(Loan $loan): LoanAgreement
    {
        return $loan->agreement()->firstOrCreate([], [
            'id' => (string) Str::uuid(),
            'tenant_id' => $loan->tenant_id,
            'reference' => 'AGR-' . $loan->loan_number,
            'terms_version' => self::TERMS_VERSION,
            'particulars' => self::defaultParticulars($loan),
            'terms_explained' => false,
        ]);
    }

    public static function defaultParticulars(Loan $loan): array
    {
        return [
            'business_name' => '',
            'business_location' => '',
            'account_number' => '',
            'guarantor_business' => '',
            'requirements' => [],
        ];
    }

    /** Every figure and label the contract shows, worked out once. */
    public static function figures(Loan $loan): array
    {
        $loan->loadMissing(['customer', 'product', 'officer', 'tenant', 'branch', 'schedule', 'application']);
        $items = $loan->schedule;

        $totalRepayable = $items->isNotEmpty()
            ? $items->sum(fn ($i) => (float) $i->total_due)
            : (float) $loan->principal;

        $unit = [
            'daily' => ['day', 'days', 'Daily'],
            'weekly' => ['week', 'weeks', 'Weekly'],
            'fortnightly' => ['fortnight', 'fortnights', 'Fortnightly'],
            'monthly' => ['month', 'months', 'Monthly'],
        ][$loan->frequency] ?? ['period', 'periods', 'Regular'];

        $profile = $loan->tenant?->profile ?? [];

        return [
            'lender' => $profile['tradingName'] ?? $loan->tenant?->name ?? 'Chilimbitso Money Lending',
            'tagline' => $profile['tagline'] ?? 'Together, We Grow',
            'address' => $profile['agreementAddress'] ?? $profile['address'] ?? '',
            'phones' => $profile['phones'] ?? '',
            'email' => $profile['email'] ?? '',
            'applied' => (float) ($loan->application?->amount ?? $loan->principal),
            'principal' => (float) $loan->principal,
            'total' => $totalRepayable,
            'cost' => max(0, $totalRepayable - (float) $loan->principal),
            'instalment' => $items->isNotEmpty() ? (float) $items->first()->total_due : $totalRepayable,
            'instalments' => $items->count() ?: (int) $loan->term,
            'term' => (int) $loan->term,
            'unit' => $unit[0],
            'units' => $unit[1],
            'frequency' => $unit[2],
            'from' => $loan->disbursed_on ?? $items->first()?->due_date?->copy()->subDays(1),
            'to' => $loan->maturity_date ?? $items->last()?->due_date,
            'officer' => $loan->officer?->full_name,
        ];
    }

    /** How long a shared link to a signed contract keeps working. */
    public const SHARE_DAYS = 14;

    /** A link to the signed contract that opens without signing in, until it expires. */
    public static function shareUrl(Loan $loan): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'agreements.shared',
            now()->addDays(self::SHARE_DAYS),
            ['loan' => $loan->id],
        );
    }

    /** Zambian numbers in the international form WhatsApp expects: 0977… becomes 260977…. */
    public static function whatsappNumber(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (preg_match('/^0(\d{9})$/', $digits, $m)) {
            return '260' . $m[1];
        }
        if (preg_match('/^260\d{9}$/', $digits)) {
            return $digits;
        }
        return null;
    }

    /** A wa.me link that opens a chat with the message written, ready to send. */
    public static function whatsappUrl(Loan $loan, string $to = 'borrower'): ?string
    {
        $agreement = $loan->agreement;
        if (! $agreement?->isComplete()) {
            return null;
        }

        $person = $to === 'guarantor' ? $agreement->guarantor : $loan->customer;
        $number = self::whatsappNumber($person?->phone);
        if (! $number) {
            return null;
        }

        $f = self::figures($loan);
        $firstName = $to === 'guarantor'
            ? strtok((string) $person->full_name, ' ')
            : $loan->customer->first_name;
        $role = $to === 'guarantor' ? "the loan you guaranteed for {$loan->customer->full_name}" : 'your loan';

        $text = "Hello {$firstName},\n\n"
            . "Here is the signed agreement for {$role} with {$f['lender']} ({$agreement->reference}).\n\n"
            . "Total to repay: " . self::kwacha($f['total']) . "\n"
            . "Repayments: {$f['instalments']} × " . self::kwacha($f['instalment']) . ' (' . strtolower($f['frequency']) . ")\n"
            . ($f['to'] ? 'Last payment due: ' . $f['to']->format('j M Y') . "\n" : '')
            . "\nOpen or download your copy here (the link works for " . self::SHARE_DAYS . " days):\n"
            . self::shareUrl($loan)
            . ($f['phones'] ? "\n\nQuestions? Call us on {$f['phones']}." : '')
            . "\n\n{$f['tagline']}.";

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }

    public static function kwacha(float $value): string
    {
        return 'K ' . number_format($value, 2);
    }

    /** Money may only be released once everyone has signed. Reads the database, not a cached relation. */
    public static function isSigned(?Loan $loan): bool
    {
        return $loan !== null
            && LoanAgreement::where('loan_id', $loan->id)->whereNotNull('completed_at')->exists();
    }

    public static function canSign(?User $user): bool
    {
        return (bool) $user?->can('disbursements:request');
    }

    /** Accepts only a PNG data URL from the signature pad, within a sane size. */
    public static function cleanSignature(?string $dataUrl, string $field): string
    {
        $prefix = 'data:image/png;base64,';
        if (! is_string($dataUrl) || ! str_starts_with($dataUrl, $prefix) || strlen($dataUrl) > self::MAX_SIGNATURE_BYTES) {
            throw ValidationException::withMessages([$field => 'Draw the signature in the box, then try again.']);
        }

        $bytes = base64_decode(substr($dataUrl, strlen($prefix)), true);
        if ($bytes === false || ! str_starts_with($bytes, "\x89PNG")) {
            throw ValidationException::withMessages([$field => 'That signature could not be read. Clear the box and sign again.']);
        }

        return $dataUrl;
    }

    /** Marks the agreement complete once everyone who must sign has signed. */
    public static function completeIfReady(LoanAgreement $agreement): bool
    {
        if ($agreement->isComplete()) {
            return true;
        }

        $needsGuarantor = $agreement->guarantor_id !== null;
        $ready = $agreement->terms_explained
            && $agreement->borrower_signature
            && $agreement->official_signature
            && (! $needsGuarantor || $agreement->guarantor_signature);

        if ($ready) {
            $agreement->forceFill(['completed_at' => now()])->save();
            $agreement->loan->application?->forceFill([
                'borrower_signature' => $agreement->borrower_signature,
                'borrower_signed_at' => $agreement->borrower_signed_at,
            ])->save();
            if ($agreement->guarantor && $agreement->guarantor_signature) {
                $agreement->guarantor->forceFill([
                    'signature' => $agreement->guarantor_signature,
                    'signed_at' => $agreement->guarantor_signed_at,
                ])->save();
            }
            AuditService::log('loan_agreement.signed', 'loan', $agreement->loan_id, ['reference' => $agreement->reference]);
        }

        return (bool) $ready;
    }
}
