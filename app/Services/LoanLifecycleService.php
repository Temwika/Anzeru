<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanDisbursement;
use App\Models\LoanScheduleItem;
use App\Services\Finance\ScheduleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Moves an approved application onto the books: the loan, its repayment schedule and a
 * disbursement request that a second person must authorise on the Approvals page.
 */
class LoanLifecycleService
{
    /**
     * @param  array{channel: string, destination: string, value_date: string, note?: ?string}  $disbursement
     */
    public static function book(LoanApplication $app, array $disbursement, string $userId): Loan
    {
        if ($app->status !== 'approved') {
            throw new RuntimeException('Only approved applications can be booked.');
        }
        if ($app->loan()->exists()) {
            throw new RuntimeException('This application already has a loan.');
        }

        $product = $app->product;
        $schedule = ScheduleService::generate([
            'principal' => (string) $app->amount,
            'annualRatePct' => (string) $product->annual_rate_pct,
            'interestMethod' => $product->interest_method,
            'frequency' => $product->repayment_frequency,
            'term' => (int) $app->term,
            'startDate' => $disbursement['value_date'],
            'processingFeePct' => (string) $product->processing_fee_pct,
        ]);
        $installments = $schedule['installments'];
        $approver = $app->decisions()->where('decision', 'approved')->latest('decided_at')->value('decided_by');

        return DB::transaction(function () use ($app, $product, $schedule, $installments, $disbursement, $userId, $approver) {
            $loan = Loan::create([
                'id' => (string) Str::uuid(),
                'tenant_id' => $app->tenant_id,
                'branch_id' => $app->branch_id,
                'loan_number' => NumberingService::next('loan', $app->tenant_id),
                'application_id' => $app->id,
                'customer_id' => $app->customer_id,
                'product_id' => $product->id,
                'officer_id' => $app->submitted_by,
                'approved_by' => $approver ?? $userId,
                'principal' => $app->amount,
                'annual_rate_pct' => $product->annual_rate_pct,
                'interest_method' => $product->interest_method,
                'frequency' => $product->repayment_frequency,
                'term' => $app->term,
                'processing_fee' => $schedule['processingFee'],
                'penalty_pct' => $product->penalty_pct,
                'grace_days' => $product->grace_days,
                'status' => 'pending_disbursement',
                'maturity_date' => end($installments)['dueDate'],
                'created_at' => now(),
            ]);

            foreach ($installments as $inst) {
                LoanScheduleItem::create([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $app->tenant_id,
                    'loan_id' => $loan->id,
                    'installment_no' => $inst['no'],
                    'due_date' => $inst['dueDate'],
                    'principal_due' => $inst['principal'],
                    'interest_due' => $inst['interest'],
                ]);
            }

            $request = LoanDisbursement::create([
                'id' => (string) Str::uuid(),
                'tenant_id' => $app->tenant_id,
                'loan_id' => $loan->id,
                'amount' => $app->amount,
                'fee' => $schedule['processingFee'],
                'net_amount' => $schedule['netDisbursed'],
                'channel' => $disbursement['channel'],
                'destination' => $disbursement['destination'],
                'value_date' => $disbursement['value_date'],
                'status' => 'requested',
                'note' => $disbursement['note'] ?? null,
                'requested_by' => $userId,
                'requested_at' => now(),
            ]);

            AuditService::log('loan.booked', 'loan', $loan->id, ['application' => $app->application_number]);
            AuditService::log('disbursement.requested', 'loan_disbursement', $request->id);

            return $loan;
        });
    }
}
