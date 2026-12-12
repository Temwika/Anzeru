<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\LoanProduct;
use App\Models\Tenant;
use App\Services\Finance\ScheduleService;
use App\Services\LoanAgreementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The public home page: who Chilimbitso is, its loans with real repayment quotes, and how to apply. */
class LandingController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $this->tenant();
        $products = $tenant ? $this->products($tenant) : collect();
        $profile = $tenant?->profile ?? [];

        $phones = array_values(array_filter(array_map('trim', preg_split('/[\/,;]+/', $profile['phones'] ?? ''))));
        $whatsapp = collect($phones)->map(fn ($p) => LoanAgreementService::whatsappNumber($p))->filter()->first();

        $user = $request->user();
        $home = match (true) {
            ! $user => null,
            $user->isBorrower() => url('/borrower'),
            $user->isPlatformAdmin() => url('/platform'),
            default => url('/app'),
        };

        return view('landing', [
            'tenant' => $tenant,
            'name' => $profile['tradingName'] ?? $tenant?->name ?? config('app.name'),
            'tagline' => $profile['tagline'] ?? null,
            'address' => $profile['agreementAddress'] ?? $profile['address'] ?? null,
            'email' => $profile['email'] ?? null,
            'phones' => $phones,
            'whatsapp' => $whatsapp,
            'products' => $products->map(fn ($p) => $this->card($p))->values(),
            'branches' => $tenant ? Branch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->orderBy('name')->get() : collect(),
            'requirements' => LoanAgreementService::REQUIREMENTS,
            'home' => $home,
            'example' => $products->isNotEmpty() ? $this->example($products->first()) : null,
            'rules' => [
                'defaultDays' => LoanAgreementService::DEFAULT_DAYS,
                'defaultFee' => LoanAgreementService::DEFAULT_FEE_PCT,
                'saleDays' => LoanAgreementService::COLLATERAL_SALE_WORKING_DAYS,
            ],
            'maxAmount' => (float) $products->max('max_amount'),
            'anyGuarantor' => $products->contains('requires_guarantor', true),
        ]);
    }

    /** Repayment quote from the same engine that builds real loan schedules. */
    public function quote(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        abort_unless($tenant, 404);

        $product = $this->products($tenant)->firstWhere('id', $request->query('product'));
        abort_unless($product, 404);

        $amount = (float) $request->query('amount');
        $term = (int) $request->query('term');
        if ($amount < (float) $product->min_amount || $amount > (float) $product->max_amount
            || $term < $product->min_term || $term > $product->max_term) {
            return response()->json(['message' => 'Out of range for this loan.'], 422);
        }

        $s = ScheduleService::generate([
            'principal' => number_format($amount, 2, '.', ''),
            'annualRatePct' => (string) $product->annual_rate_pct,
            'interestMethod' => $product->interest_method,
            'frequency' => $product->repayment_frequency,
            'term' => $term,
            'startDate' => now()->toDateString(),
            'processingFeePct' => (string) $product->processing_fee_pct,
        ]);
        $rows = $s['installments'];

        return response()->json([
            'payments' => count($rows),
            'first' => (float) $rows[0]['total'],
            'last' => (float) end($rows)['total'],
            'total' => (float) $s['totals']['repayable'],
            'cost' => (float) $s['totals']['interest'],
            'fee' => (float) $s['processingFee'],
            'received' => (float) $s['netDisbursed'],
        ])->header('Cache-Control', 'public, max-age=300');
    }

    /** The institution this site belongs to: PUBLIC_TENANT_CODE, else the first one set up that has loans on offer. */
    private function tenant(): ?Tenant
    {
        if ($code = config('app.public_tenant')) {
            return Tenant::where('status', 'active')->where('code', strtoupper($code))->first();
        }

        $withLoans = LoanProduct::withoutGlobalScopes()->where('is_active', true)->select('tenant_id');

        return Tenant::where('status', 'active')->whereIn('id', $withLoans)->orderBy('created_at')->first()
            ?? Tenant::where('status', 'active')->orderBy('created_at')->first();
    }

    private function products(Tenant $tenant)
    {
        return LoanProduct::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('min_amount')
            ->get();
    }

    /** A worked example on the first loan, from the real schedule engine: the phone mock-up shows it. */
    private function example(LoanProduct $p): array
    {
        $c = $this->card($p);
        $s = ScheduleService::generate([
            'principal' => number_format($c['startAmount'], 2, '.', ''),
            'annualRatePct' => (string) $p->annual_rate_pct,
            'interestMethod' => $p->interest_method,
            'frequency' => $p->repayment_frequency,
            'term' => $c['startTerm'],
            'startDate' => now()->toDateString(),
            'processingFeePct' => (string) $p->processing_fee_pct,
        ]);
        $n = count($s['installments']);
        $paid = max(1, (int) round($n * .6));
        $each = (float) $s['installments'][0]['total'];
        $total = (float) $s['totals']['repayable'];

        return [
            'product' => $p->name, 'amount' => $c['startAmount'], 'each' => $each, 'payments' => $n,
            'paid' => $paid, 'left' => $total - $each * $paid, 'total' => $total, 'unit' => $c['unit'],
            'pct' => (int) round($paid / $n * 100),
        ];
    }

    private function card(LoanProduct $p): array
    {
        $units = ['daily' => ['day', 'days'], 'weekly' => ['week', 'weeks'], 'fortnightly' => ['fortnight', 'fortnights'], 'monthly' => ['month', 'months']][$p->repayment_frequency] ?? ['period', 'periods'];
        $rate = rtrim(rtrim(number_format((float) $p->annual_rate_pct, 2), '0'), '.');
        $pricing = match ($p->interest_method) {
            'flat_term' => "{$rate}% for the whole loan",
            'reducing_balance' => "{$rate}% a year on the reducing balance",
            'interest_only' => "{$rate}% a year; interest {$p->repayment_frequency}, loan repaid at the end",
            default => "{$rate}% a year",
        };
        $mid = fn ($a, $b, $step) => max($a, min($b, round((($a + $b) / 2) / $step) * $step));

        return [
            'id' => $p->id,
            'name' => $p->name,
            'description' => $p->description,
            'pricing' => $pricing,
            'fee' => (float) $p->processing_fee_pct,
            'min' => (float) $p->min_amount,
            'max' => (float) $p->max_amount,
            'step' => $p->max_amount <= 10000 ? 100 : ($p->max_amount <= 100000 ? 500 : 1000),
            'minTerm' => (int) $p->min_term,
            'maxTerm' => (int) $p->max_term,
            'unit' => $units[0],
            'units' => $units[1],
            'frequency' => ucfirst($p->repayment_frequency),
            'guarantor' => (bool) $p->requires_guarantor,
            'collateral' => (bool) $p->requires_collateral,
            'startAmount' => $mid((float) $p->min_amount, (float) $p->max_amount, $p->max_amount <= 10000 ? 100 : 500),
            'startTerm' => (int) $p->min_term,
        ];
    }
}
